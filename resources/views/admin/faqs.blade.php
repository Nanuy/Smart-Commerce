@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Chatbot FAQs')
@section('content')
<p class="muted" style="max-width:640px">The assistant answers platform questions from this list. Keywords decide when an answer is used: add the words buyers actually type, in English and Bahasa Indonesia.</p>
<div class="split">
    <div class="stack">
        @foreach ($faqs as $faq)
            <article class="card">
                <div class="row-between"><strong>{{ $faq->question }}</strong>
                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="Delete this FAQ?">@csrf @method('DELETE')
                        <button class="btn btn-ghost btn-sm">Delete</button></form></div>
                <p style="margin:6px 0">{{ $faq->answer }}</p>
                <div class="chips">@foreach (explode(',', $faq->keywords) as $k) <span class="badge">{{ trim($k) }}</span> @endforeach</div>
            </article>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.faqs.store') }}" class="card summary" novalidate>
        @csrf
        <h3>Add an FAQ</h3>
        <div class="field"><label for="question">Question</label>
            <input id="question" class="input @error('question') is-invalid @enderror" name="question" value="{{ old('question') }}" required>
            @error('question') <span class="error-text">{{ $message }}</span> @enderror</div>
        <div class="field"><label for="answer">Answer</label>
            <textarea id="answer" class="textarea @error('answer') is-invalid @enderror" name="answer" required>{{ old('answer') }}</textarea>
            @error('answer') <span class="error-text">{{ $message }}</span> @enderror</div>
        <div class="field"><label for="keywords">Keywords</label>
            <input id="keywords" class="input @error('keywords') is-invalid @enderror" name="keywords" value="{{ old('keywords') }}" placeholder="refund, return, kembalikan" required>
            <span class="hint">Comma separated</span>
            @error('keywords') <span class="error-text">{{ $message }}</span> @enderror</div>
        <button class="btn btn-block" type="submit">Add FAQ</button>
    </form>
</div>
@endsection
