<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCertification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Admins verify the halal / PIRT / BPOM details sellers submit. Only verified ones reach buyers. */
class CertificationController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'verified', 'rejected']) ? $request->query('status') : 'pending';

        return view('admin.certifications', [
            'certifications' => ProductCertification::with('product.store', 'verifier')
                ->where('status', $status)
                ->when($status === 'pending', fn ($q) => $q->oldest('updated_at'), fn ($q) => $q->latest('updated_at'))
                ->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => ProductCertification::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function decide(Request $request, ProductCertification $certification)
    {
        $data = $request->validate([
            'decision' => 'required|in:verified,rejected',
            'reason' => 'required_if:decision,rejected|nullable|string|max:200',
        ], ['reason.required_if' => 'Tell the seller why, so they can correct it.']);

        $certification->update([
            'status' => $data['decision'],
            'rejection_reason' => $data['decision'] === 'rejected' ? $data['reason'] : null,
            'verified_by' => $request->user()->id,
            'verified_at' => $data['decision'] === 'verified' ? now() : null,
        ]);

        $product = $certification->product()->with('store.owner')->first();
        $product->store->owner->sendNotice(
            $data['decision'] === 'verified' ? 'Certification verified' : 'Certification not accepted',
            $data['decision'] === 'verified'
                ? "{$certification->label()} for {$product->name} is verified and now shows to buyers."
                : "{$certification->label()} for {$product->name} was not accepted: {$data['reason']}",
            route('seller.products.edit', $product),
        );

        return back()->with('status', "{$certification->label()} for {$product->name} ".($data['decision'] === 'verified' ? 'verified.' : 'rejected.'));
    }

    public function document(ProductCertification $certification)
    {
        abort_unless($certification->document_path && Storage::disk('local')->exists($certification->document_path), 404);

        return Storage::disk('local')->response($certification->document_path);
    }
}
