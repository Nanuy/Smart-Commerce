@extends('layouts.panel', ['area' => 'seller'])
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('content')
<form method="POST" enctype="multipart/form-data" novalidate
      action="{{ $product->exists ? route('seller.products.update', $product) : route('seller.products.store') }}" class="card" style="max-width:820px">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <h3>Basics</h3>
    <div class="field"><label for="name">Product name</label>
        <input id="name" class="input @error('name') is-invalid @enderror" name="name" value="{{ old('name', $product->name) }}" placeholder="e.g. Dodol Garut Original 500g" required>
        @error('name') <span class="error-text">{{ $message }}</span> @enderror</div>
    <div class="grid-2">
        <div class="field"><label for="category_id">Category</label>
            <select id="category_id" class="select @error('category_id') is-invalid @enderror" name="category_id" required>
                <option value="">Choose…</option>
                @foreach ($categories as $c) <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option> @endforeach
            </select>
            @error('category_id') <span class="error-text">{{ $message }}</span> @enderror</div>
        <div class="field"><label for="image">Photo</label>
            <img data-image-preview src="{{ $product->imageUrl() }}" alt="Product photo preview" @if (! $product->image_path) hidden @endif
                 style="width:96px;height:96px;object-fit:cover;border-radius:10px;border:1px solid var(--line);margin-bottom:8px;display:block">
            <input id="image" class="input @error('image') is-invalid @enderror" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
            <span class="hint">Square JPG, PNG or WebP, max 2 MB. {{ $product->image_path ? 'Leave empty to keep the current photo.' : '' }}</span>
            @error('image') <span class="error-text">{{ $message }}</span> @enderror</div>
    </div>
    <div class="field"><label for="description">Description</label>
        <textarea id="description" class="textarea @error('description') is-invalid @enderror" name="description" required>{{ old('description', $product->description) }}</textarea>
        <span class="hint">Ingredients or materials, size, how it's made. The assistant uses this to answer buyer questions.</span>
        @error('description') <span class="error-text">{{ $message }}</span> @enderror</div>

    <div class="form-section">
        <h3>Where it comes from</h3>
        <p>This is how buyers find you. Searches like "snacks from Garut" match on these fields.</p>
        <div class="grid-2">
            <div class="field"><label for="origin_province">Province of origin</label>
                <select id="origin_province" class="select @error('origin_province') is-invalid @enderror" name="origin_province" required>
                    @foreach ($provinces as $p) <option @selected(old('origin_province', $product->origin_province) === $p)>{{ $p }}</option> @endforeach
                </select>
                @error('origin_province') <span class="error-text">{{ $message }}</span> @enderror</div>
            <div class="field"><label for="origin_city">City / regency of origin</label>
                <input id="origin_city" class="input @error('origin_city') is-invalid @enderror" name="origin_city" value="{{ old('origin_city', $product->origin_city) }}" required>
                @error('origin_city') <span class="error-text">{{ $message }}</span> @enderror</div>
        </div>
        <div class="field"><label for="local_story">Local story <span class="muted">(optional)</span></label>
            <textarea id="local_story" class="textarea" name="local_story" placeholder="The heritage behind this product, in a sentence or two.">{{ old('local_story', $product->local_story) }}</textarea></div>
    </div>

    <div class="form-section">
        <h3>Price and stock</h3>
        <div class="grid-2">
            <div class="field"><label for="price">Price</label>
                <div class="input-prefix"><span>Rp</span><input id="price" class="input @error('price') is-invalid @enderror" type="number" name="price" min="1000" step="500" value="{{ old('price', $product->price) }}" required></div>
                @error('price') <span class="error-text">{{ $message }}</span> @enderror</div>
            <div class="field"><label for="stock">Stock</label>
                <input id="stock" class="input @error('stock') is-invalid @enderror" type="number" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
                <span class="hint">Set 0 to show it as sold out.</span>
                @error('stock') <span class="error-text">{{ $message }}</span> @enderror</div>
        </div>
        <div class="grid-2">
            <div class="field"><label for="weight_grams">Weight (grams, packed)</label>
                <input id="weight_grams" class="input @error('weight_grams') is-invalid @enderror" type="number" name="weight_grams" min="1" value="{{ old('weight_grams', $product->weight_grams) }}" required>
                @error('weight_grams') <span class="error-text">{{ $message }}</span> @enderror</div>
            <div class="field"><label for="status">Visibility</label>
                <select id="status" class="select" name="status">
                    <option value="active" @selected(old('status', $product->status ?? 'active') === 'active')>Visible to buyers</option>
                    <option value="hidden" @selected(old('status', $product->status) === 'hidden')>Hidden (draft)</option>
                </select></div>
        </div>
    </div>

    <div class="form-section">
        <h3>Certifications <span class="muted">(optional)</span></h3>
        <p>Add the number and a scan of the certificate. An admin checks it, and only verified certifications show as badges to buyers. The assistant answers "Is it halal?" from verified data first.</p>
        @php($certs = $product->exists ? $product->certifications->keyBy('type') : collect())
        @foreach (\App\Models\ProductCertification::TYPES as $type => [$label, $fullName, $placeholder])
            @php($cert = $certs[$type] ?? null)
            <div class="cert-row">
                <div class="cert-head">
                    <strong>{{ $fullName }}</strong>
                    @if ($cert)
                        @include('partials.status', [
                            'status' => ['pending' => 'pending', 'verified' => 'approved', 'rejected' => 'rejected'][$cert->status],
                            'label' => ['pending' => 'Waiting for verification', 'verified' => 'Verified', 'rejected' => 'Rejected'][$cert->status],
                        ])
                    @endif
                </div>
                @if ($cert?->status === 'rejected' && $cert->rejection_reason)
                    <span class="error-text">Rejected: {{ $cert->rejection_reason }}. Correct the details and save to resubmit.</span>
                @endif
                <div class="grid-2">
                    <div class="field" style="margin:0"><label for="cert-{{ $type }}-number">{{ $label }} number</label>
                        <input id="cert-{{ $type }}-number" class="input @error("certs.$type.number") is-invalid @enderror" name="certs[{{ $type }}][number]"
                               value="{{ old("certs.$type.number", $cert?->number) }}" placeholder="{{ $placeholder }}" maxlength="60">
                        <span class="hint">Leave empty to remove. Changing it sends it for verification again.</span>
                        @error("certs.$type.number") <span class="error-text">{{ $message }}</span> @enderror</div>
                    <div class="field" style="margin:0"><label for="cert-{{ $type }}-doc">Document <span class="muted">(PDF, JPG or PNG, max 2 MB)</span></label>
                        <input id="cert-{{ $type }}-doc" class="input @error("certs.$type.document") is-invalid @enderror" type="file" name="certs[{{ $type }}][document]" accept=".pdf,image/jpeg,image/png">
                        @if ($cert?->document_path)
                            <span class="hint"><a href="{{ route('seller.certifications.document', $cert) }}" target="_blank" rel="noopener">View current document</a>. Upload a new one to replace it.</span>
                        @endif
                        @error("certs.$type.document") <span class="error-text">{{ $message }}</span> @enderror</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="form-section">
        <h3>Buyer questions</h3>
        <p>Answer common questions once. They show on the product page and the assistant replies with them.</p>
        @php($faqs = old('faqs', $product->exists ? $product->faqs->map->only('question', 'answer')->all() : []))
        @php($faqs = array_pad($faqs, max(3, count($faqs)), ['question' => '', 'answer' => '']))
        @foreach ($faqs as $i => $faq)
            <div class="faq-row">
                <input class="input" name="faqs[{{ $i }}][question]" value="{{ $faq['question'] }}" placeholder="{{ ['Is it halal?', 'How long does it keep?', 'Can I order in bulk?'][$i] ?? 'Question' }}" aria-label="Question {{ $i + 1 }}">
                <div><input class="input @error("faqs.$i.answer") is-invalid @enderror" name="faqs[{{ $i }}][answer]" value="{{ $faq['answer'] }}" placeholder="Answer" aria-label="Answer {{ $i + 1 }}">
                    @error("faqs.$i.answer") <span class="error-text">{{ $message }}</span> @enderror</div>
            </div>
        @endforeach
    </div>

    <div class="row" style="margin-top:20px">
        <button class="btn" type="submit">{{ $product->exists ? 'Save changes' : 'List product' }}</button>
        <a class="btn btn-ghost" href="{{ route('seller.products.index') }}">Cancel</a>
    </div>
</form>
@endsection
