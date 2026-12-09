{{-- Floating AI shopping assistant. History is reloaded from the server on every page. --}}
<button class="chat-launcher" data-chat-open aria-controls="chat-panel">
    <x-icon name="spark" /> <span class="label">Ask the assistant</span>
</button>

<section id="chat-panel" class="chat-panel" role="dialog" aria-label="Shopping assistant"
         data-url="{{ route('chat.message') }}" data-reset-url="{{ route('chat.reset') }}" data-product="{{ $productSlug }}">
    <div class="chat-head">
        <span class="avatar"><x-icon name="spark" /></span>
        <div>
            <strong>Smart Commerce assistant</strong>
            <small>Local products, orders, delivery</small>
        </div>
        <button type="button" data-chat-reset title="New conversation" aria-label="Start a new conversation"><x-icon name="refresh" /></button>
        <button type="button" data-chat-close aria-label="Close assistant"><x-icon name="x" /></button>
    </div>
    @if ($productSlug)
        <div class="chat-context">Ask me anything about this product, e.g. "Is it halal?" or "Is it in stock?"</div>
    @endif

    <div class="chat-log" aria-live="polite">
        <div class="bot-block chat-welcome">
            <div class="msg msg-bot">Hi{{ auth()->check() ? ' '.\Illuminate\Support\Str::before(auth()->user()->name, ' ') : '' }}! Tell me what you're looking for in your own words, like a region, a type of product or a budget.</div>
            <div class="chips">
                <button class="chip" data-chat-suggest>Snacks from West Java</button>
                <button class="chip" data-chat-suggest>Handmade crafts from Bali under 200k</button>
                <button class="chip" data-chat-suggest>How long is delivery?</button>
            </div>
        </div>

        @foreach ($chatHistory ?? [] as $m)
            @if ($m->sender === 'buyer')
                <div class="msg msg-buyer">{{ $m->message }}</div>
            @else
                @include('chat._bot', [
                    'reply' => $m->message,
                    'products' => $m->historyProducts,
                    'suggestions' => [],
                    'confirm' => null,
                    'messageId' => $m->rating === null ? $m->id : null,
                    'loginRequired' => false,
                ])
            @endif
        @endforeach
    </div>

    <form class="chat-form" autocomplete="off">
        <label class="sr-only" for="chat-input">Message</label>
        <input id="chat-input" class="input" name="message" maxlength="300" placeholder="e.g. rendang from Padang under 150k" required>
        <button class="btn" type="submit" aria-label="Send"><x-icon name="send" /></button>
    </form>
    <div class="chat-foot">Prices and stock come straight from the catalogue. The assistant can make mistakes.</div>
</section>
