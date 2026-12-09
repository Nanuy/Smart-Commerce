{{-- One assistant reply. Product data is rendered from the database, never from AI text. --}}
<div class="bot-block">
    <div class="msg msg-bot">{{ $reply }}</div>

    @if ($products->isNotEmpty())
        <div class="chat-cards">
            @foreach ($products as $i => $p)
                <div class="chat-card">
                    <a href="{{ route('products.show', $p) }}" tabindex="-1">@include('partials.tile', ['product' => $p])</a>
                    <div class="info">
                        <a href="{{ route('products.show', $p) }}">{{ $i + 1 }}. {{ $p->name }}</a>
                        <span class="p">{{ rupiah($p->price) }}</span>
                        <span class="o">{{ $p->origin_city }} · {{ $p->stock }} left</span>
                        @if ($p->rating_count)
                            <span class="o">★ {{ number_format($p->rating_avg, 1) }} ({{ $p->rating_count }})</span>
                        @endif
                        <form method="POST" action="{{ route('cart.add', $p) }}" data-ajax-cart
                              data-qty-prompt data-name="{{ $p->name }}" data-price="{{ rupiah($p->price) }}" data-max="{{ min($p->stock, 99) }}">
                            @csrf
                            <button class="btn btn-outline btn-sm btn-block" type="submit">Add to cart</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($confirm)
        @if ($loginRequired)
            <div class="confirm-card"><a class="btn btn-sm" href="{{ route('login') }}">Log in to add it</a></div>
        @else
            <div class="confirm-card">
                <form method="POST" action="{{ route('cart.add', $confirm) }}" data-ajax-cart
                      data-qty-prompt data-name="{{ $confirm->name }}" data-price="{{ rupiah($confirm->price) }}" data-max="{{ min($confirm->stock, 99) }}">
                    @csrf
                    <button class="btn btn-sm" type="submit"><x-icon name="check" size="sm" /> Yes, add it</button>
                </form>
                <button class="btn btn-outline btn-sm" type="button" data-confirm-no>No</button>
            </div>
        @endif
    @elseif ($loginRequired)
        <div><a class="btn btn-sm" href="{{ route('login') }}">Log in</a></div>
    @endif

    @if (! empty($suggestions))
        <div class="chips">
            @foreach ($suggestions as $s)
                @if ($s === \App\Services\Chatbot\ChatbotService::ADD_ALL)
                    {{-- Gift bundle: sends "Add all to cart" back to the assistant, which adds every product in the set. --}}
                    @if ($products->isNotEmpty())
                        <span class="bundle-total">Set total {{ rupiah($products->sum('price')) }}</span>
                    @endif
                    <button class="btn btn-sm" type="button" data-chat-suggest="{{ $s }}"><x-icon name="cart" size="sm" /> {{ $s }}</button>
                @elseif ($s === \App\Services\Chatbot\ChatbotService::VIEW_CART)
                    <a class="btn btn-outline btn-sm" href="{{ route('cart.index') }}"><x-icon name="cart" size="sm" /> {{ $s }}</a>
                @else
                    <button class="chip" data-chat-suggest>{{ $s }}</button>
                @endif
            @endforeach
        </div>
    @endif

    @if ($messageId)
        <div class="rate" data-url="{{ route('chat.rate', $messageId) }}">
            <span>Was this helpful?</span>
            <button type="button" data-rate="1">Yes</button>
            <button type="button" data-rate="-1">No</button>
            <span data-rate-thanks hidden>Thanks for the feedback.</span>
        </div>
    @endif
</div>
