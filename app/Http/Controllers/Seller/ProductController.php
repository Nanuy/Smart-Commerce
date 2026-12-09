<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCertification;
use App\Models\User;
use App\Services\Chatbot\SpellCorrector;
use App\Services\Embeddings\EmbeddingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['active', 'hidden', 'archived', 'removed']) ? $request->query('status') : 'active';
        $store = $request->user()->store;

        return view('seller.products.index', [
            'products' => $store->products()->with('category')->where('status', $status)->latest()->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => $store->products()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        $store = $request->user()->store;
        $product = new Product(['origin_province' => $store->province, 'origin_city' => $store->city, 'weight_grams' => 250]);

        return view('seller.products.form', $this->formData($product));
    }

    public function store(Request $request, EmbeddingService $embeddings)
    {
        $data = $this->validated($request);
        $store = $request->user()->store;
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $product = $store->products()->create($data);
        $this->syncFaqs($product, $request);
        $submitted = $this->syncCertifications($product, $request);
        $this->afterSave($product, $embeddings);

        return redirect()->route('seller.products.index')->with('status', "{$product->name} is now listed.".$this->certNote($submitted));
    }

    public function edit(Request $request, Product $product)
    {
        $this->own($request, $product);
        abort_if($product->status === 'removed', 403, 'This product was removed by an administrator.');

        return view('seller.products.form', $this->formData($product->load('faqs')));
    }

    public function update(Request $request, Product $product, EmbeddingService $embeddings)
    {
        $this->own($request, $product);
        abort_if($product->status === 'removed', 403);
        $product->update($this->validated($request, $product));
        $this->syncFaqs($product, $request);
        $submitted = $this->syncCertifications($product, $request);
        $this->afterSave($product, $embeddings);

        return redirect()->route('seller.products.index', ['status' => $product->status])->with('status', 'Changes saved.'.$this->certNote($submitted));
    }

    /** Replaces hard delete: products are hidden or archived so order history stays intact. */
    public function setStatus(Request $request, Product $product)
    {
        $this->own($request, $product);
        abort_if($product->status === 'removed', 403);
        $status = $request->validate(['status' => 'required|in:active,hidden,archived'])['status'];
        $product->update(['status' => $status]);

        $msg = ['active' => 'is visible to buyers again.', 'hidden' => 'is hidden from buyers.', 'archived' => 'was archived.'][$status];

        return back()->with('status', "{$product->name} {$msg}");
    }

    /** The seller can view the documents they uploaded. They are stored privately. */
    public function certificationDocument(Request $request, ProductCertification $certification)
    {
        $this->own($request, $certification->product);
        abort_unless($certification->document_path && Storage::disk('local')->exists($certification->document_path), 404);

        return Storage::disk('local')->response($certification->document_path);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string|min:20|max:2000',
            'local_story' => 'nullable|string|max:600',
            'origin_province' => 'required|string|max:80',
            'origin_city' => 'required|string|max:80',
            'price' => 'required|integer|min:1000|max:100000000',
            'stock' => 'required|integer|min:0|max:100000',
            'weight_grams' => 'required|integer|min:1|max:50000',
            'image' => 'nullable|image|max:2048',
            'status' => 'nullable|in:active,hidden',
            'faqs' => 'nullable|array|max:5',
            'faqs.*.question' => 'nullable|string|max:150',
            'faqs.*.answer' => 'nullable|required_with:faqs.*.question|string|max:500',
            'certs' => 'nullable|array',
            'certs.*.number' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9 .\/\-]+$/'],
            'certs.*.document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ], [
            'faqs.*.answer.required_with' => 'Each question needs an answer.',
            'image.uploaded' => 'The photo could not be uploaded. It must be a JPG, PNG or WebP of 2 MB or smaller.',
            'image.max' => 'The photo must be 2 MB or smaller.',
            'image.image' => 'The photo must be a JPG, PNG, WebP or GIF image.',
            'certs.*.number.regex' => 'Certificate numbers may contain letters, numbers, spaces, dots, slashes and dashes.',
            'certs.*.document.mimes' => 'Certificate documents must be PDF, JPG or PNG.',
            'certs.*.document.max' => 'Certificate documents must be 2 MB or smaller.',
            'certs.*.document.uploaded' => 'The certificate document could not be uploaded. It must be 2 MB or smaller.',
        ]);

        foreach ((array) $request->input('certs', []) as $type => $cert) {
            if (! array_key_exists($type, ProductCertification::TYPES)) {
                abort(422, 'Unknown certification type.');
            }
            if ($request->hasFile("certs.$type.document") && blank($cert['number'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "certs.$type.number" => 'Enter the certificate number for the document you uploaded.',
                ]);
            }
        }

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
            if ($product?->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
        }
        unset($data['image'], $data['faqs'], $data['certs']);
        $data['status'] ??= $product?->status ?? 'active';

        return $data;
    }

    private function syncFaqs(Product $product, Request $request): void
    {
        $product->faqs()->delete();
        foreach ((array) $request->input('faqs', []) as $faq) {
            if (! empty($faq['question']) && ! empty($faq['answer'])) {
                $product->faqs()->create(['question' => $faq['question'], 'answer' => $faq['answer']]);
            }
        }
    }

    /**
     * Create, update or remove each certification. Any change to the number or document
     * sends it back to "pending" so an admin verifies it again.
     *
     * @return int how many certifications were (re)submitted for verification
     */
    private function syncCertifications(Product $product, Request $request): int
    {
        $submitted = 0;
        $existing = $product->certifications()->get()->keyBy('type');

        foreach (array_keys(ProductCertification::TYPES) as $type) {
            // Only touch types the form actually sent; a missing field must never delete a verified certificate.
            if (! $request->exists("certs.$type.number")) {
                continue;
            }
            $number = trim((string) $request->input("certs.$type.number", ''));
            $file = $request->file("certs.$type.document");
            $cert = $existing[$type] ?? null;

            if ($number === '') {
                if ($cert) {
                    $cert->document_path && Storage::disk('local')->delete($cert->document_path);
                    $cert->delete();
                }

                continue;
            }

            $changed = ! $cert || $cert->number !== $number || $file;
            if (! $changed) {
                continue;
            }

            $attrs = ['number' => $number, 'status' => 'pending', 'rejection_reason' => null, 'verified_by' => null, 'verified_at' => null];
            if ($file) {
                $attrs['document_path'] = $file->store('certifications', 'local');
                if ($cert?->document_path) {
                    Storage::disk('local')->delete($cert->document_path);
                }
            }
            $cert ? $cert->update($attrs) : $product->certifications()->create($attrs + ['type' => $type]);
            $submitted++;
        }

        if ($submitted) {
            User::where('role', 'admin')->each(fn (User $admin) => $admin->sendNotice(
                'Certification to verify',
                "{$product->store->name} submitted certification details for {$product->name}.",
                route('admin.certifications.index'),
            ));
        }

        return $submitted;
    }

    private function certNote(int $submitted): string
    {
        return $submitted ? ' Certifications were sent to the admin for verification and show to buyers once approved.' : '';
    }

    private function afterSave(Product $product, EmbeddingService $embeddings): void
    {
        Cache::forget('chat.lexicon.cities');
        Cache::forget(SpellCorrector::CACHE_KEY);

        // Keep semantic search current. If the provider is down, products:embed fills it later.
        try {
            if (! $embeddings->isCurrent($product->fresh())) {
                $embeddings->embedProducts(collect([$product->fresh()]));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function formData(Product $product): array
    {
        $product->loadMissing('certifications');

        return ['product' => $product, 'categories' => Category::orderBy('name')->get(), 'provinces' => provinces()];
    }

    private function own(Request $request, Product $product): void
    {
        abort_unless($product->store_id === $request->user()->store->id, 404);
    }
}
