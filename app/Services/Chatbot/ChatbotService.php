<?php

namespace App\Services\Chatbot;

use App\Models\Category;
use App\Models\ChatSession;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCertification;
use App\Models\User;
use App\Services\Embeddings\EmbeddingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Chatbot pipeline (DFD 3.0):
 *   3.1 Receive query -> 3.2 Detect intent and extract filters -> 3.3 Route to a handler
 *   -> 3.4 Search / look up -> 3.5 Compose grounded reply and log it.
 *
 * Grounding rule: every product name, price, stock figure and certificate in a reply comes from the database.
 */
class ChatbotService
{
    public const MAX_RESULTS = 6;

    /** Suggestion chips that chat/_bot.blade.php renders as buttons instead of plain chips. */
    public const ADD_ALL = 'Add all to cart';

    public const VIEW_CART = 'View my cart';

    /** Gift bundle size and how many products per store are considered (keeps the combinations small). */
    private const BUNDLE_MIN = 2;

    private const BUNDLE_MAX = 4;

    private const BUNDLE_POOL = 10;

    public function __construct(
        private IntentParser $parser,
        private RuleBasedParser $rules,
        private SpellCorrector $speller,
        private EmbeddingService $embeddings,
    ) {}

    /**
     * @return array{reply: string, products: Collection, suggestions: array, intent: string, confirm: ?Product, message_id: int, login_required: bool}
     */
    public function handle(ChatSession $session, string $message, ?Product $viewing, ?User $user): array
    {
        $context = $session->context ?? [];
        if ($viewing) {
            $context['product_id'] = $viewing->id;
            $context['product_name'] = $viewing->name;
        }

        $buyerMessage = $session->messages()->create(['sender' => 'buyer', 'message' => $message]);

        // Typo tolerance: the original message is logged, the corrected one is understood.
        $understood = $this->speller->correct($message);

        $query = $this->parser->parse($understood, $context);

        $result = match ($query->intent) {
            'greeting' => $this->greeting(),
            'product_search' => $this->search($query),
            'product_question' => $this->productQuestion($query, $viewing, $understood),
            'faq' => $this->faq($understood),
            'order_status' => $this->orderStatus($user),
            'cart_action' => $this->cartAction($query, $context, $user),
            'gift_bundle' => $this->giftBundle($query),
            default => $this->outOfScope(),
        };

        $result += ['products' => collect(), 'suggestions' => [], 'confirm' => null, 'relaxed' => false, 'login_required' => false];

        if (mb_strtolower($understood) !== mb_strtolower($message) && in_array($query->intent, ['product_search', 'product_question', 'faq', 'gift_bundle'], true)) {
            $result['reply'] = 'Showing results for "'.$understood.'". '.$result['reply'];
        }

        // Remember filters for follow-ups.
        if ($query->intent === 'product_search' && $result['products']->isNotEmpty()) {
            $context['filters'] = $result['applied_filters'] ?? $query->filters();
            $context['shown_ids'] = $result['products']->pluck('id')->all();
            $context['shown_min_price'] = $result['products']->min('price');
            $context['shown_max_price'] = $result['products']->max('price');
        }
        // A bundle can be added as a whole ("Add all to cart") or item by item ("add the 2nd one").
        if ($query->intent === 'gift_bundle' && $result['products']->isNotEmpty()) {
            $context['bundle_ids'] = $result['products']->pluck('id')->all();
            $context['shown_ids'] = $context['bundle_ids'];
        }
        if (! empty($result['bundle_added'])) {
            unset($context['bundle_ids']);
        }
        unset($context['product_id'], $context['product_name']);
        $session->update(['context' => $context, 'user_id' => $session->user_id ?? $user?->id]);

        $counted = in_array($query->intent, ['product_search', 'gift_bundle'], true);

        // The buyer row also records what was understood, for analytics (unmet demand, intent mix).
        $buyerMessage->update([
            'intent' => $query->intent,
            'filters' => $query->filters() ?: null,
            'result_count' => $counted ? $result['products']->count() : null,
            'relaxed' => $result['relaxed'],
            'parser' => $query->parser,
        ]);

        $bot = $session->messages()->create([
            'sender' => 'bot',
            'message' => $result['reply'],
            'intent' => $query->intent,
            'filters' => $query->filters() ?: null,
            'product_ids' => $result['products']->pluck('id')->all() ?: null,
            'result_count' => $counted ? $result['products']->count() : null,
            'relaxed' => $result['relaxed'],
            'parser' => $query->parser,
        ]);

        return $result + ['intent' => $query->intent, 'message_id' => $bot->id];
    }

    private function greeting(): array
    {
        return [
            'reply' => 'Hi! I can help you find local products by region, type or budget, put together a gift set, answer questions about delivery and payment, or check your orders. What are you looking for?',
            'suggestions' => ['Snacks from West Java', 'Gift set from West Sumatra under 200k', 'How long is delivery?'],
        ];
    }

    private function search(ParsedQuery $q): array
    {
        $filters = $q->filters();

        // Step 1: exact filter search.
        $products = $this->runSearch($filters);

        if ($products->isNotEmpty()) {
            return [
                'reply' => $this->describe($products->count(), $filters),
                'products' => $products,
                'applied_filters' => $filters,
                'suggestions' => $this->followUpSuggestions($filters),
            ];
        }

        // "Cheaper ones?" when nothing is cheaper.
        if ($q->followUp && ($filters['sort'] ?? null) === 'price_asc') {
            return [
                'reply' => 'Those are already the most affordable matches I have. Want to try another region or category?',
                'suggestions' => ['Snacks from West Java', 'Crafts from Bali'],
            ];
        }

        // Step 2: semantic search on what the buyer described, within their region and budget.
        if ($semantic = $this->semanticSearch($q)) {
            return $semantic;
        }

        // Only free-text words and nothing matched: probably not a product request.
        if (array_keys(array_diff_key($filters, ['sort' => 1])) === ['keywords']) {
            return [
                'reply' => "I couldn't find products matching \"".implode(' ', $filters['keywords'])."\". I can search by region, type of product or budget, or answer questions about orders and delivery.",
                'suggestions' => ['Snacks from West Java', 'Handicrafts from Bali', 'How long is delivery?'],
            ];
        }

        // Step 3: never a dead end. Try looser filter sets in order and say what changed.
        // Region is the platform's core promise, so it is dropped last.
        $without = fn (array ...$keys) => array_diff_key($filters, array_flip(array_merge(...$keys)));
        $candidates = [
            [$without(['keywords']), 'without the extra keywords'],
            [$without(['keywords', 'city']), 'from elsewhere in the same province'],
            [$without(['keywords', 'city', 'category']), 'from the same region in other categories'],
            [$without(['keywords', 'city', 'category', 'max_price']), 'from the same region, slightly above your budget'],
            [$without(['keywords', 'city', 'province']), 'of the same type from other regions'],
            [$without(['keywords', 'city', 'province', 'max_price']), 'of the same type from other regions'],
        ];
        $tried = [json_encode($filters)];
        foreach ($candidates as [$relaxed, $explain]) {
            $sig = json_encode($relaxed);
            if (in_array($sig, $tried, true) || array_diff_key($relaxed, ['sort' => 1]) === []) {
                continue;
            }
            $tried[] = $sig;
            $products = $this->runSearch($relaxed);
            if ($products->isNotEmpty()) {
                return [
                    'reply' => "I couldn't find an exact match. Here ".($products->count() === 1 ? 'is 1 close option' : "are {$products->count()} close options")." {$explain}:",
                    'products' => $products,
                    'applied_filters' => $relaxed,
                    'relaxed' => true,
                    'suggestions' => ['Show popular products', 'Snacks from West Java'],
                ];
            }
        }

        return [
            'reply' => "I couldn't find anything matching that yet. Try a region (like Bali or West Sumatra), a type (snacks, batik, coffee) or a budget.",
            'suggestions' => ['Snacks from West Java', 'Coffee', 'Batik under 200k'],
        ];
    }

    /**
     * Fallback when the filter search finds nothing: rank products by meaning instead of exact words.
     * Region and budget stay hard limits; the category and free-text words become the semantic query.
     */
    private function semanticSearch(ParsedQuery $q): ?array
    {
        $category = $q->category ? Category::where('slug', $q->category)->first() : null;
        $text = trim(implode(' ', $q->keywords).' '.($category ? $category->name.' '.str_replace(',', ' ', (string) $category->keywords) : ''));
        if ($text === '') {
            return null;
        }

        $candidates = Product::available()->with('store', 'category', 'verifiedCertifications')
            ->when($q->province, fn ($w) => $w->where('origin_province', $q->province))
            ->when($q->maxPrice, fn ($w) => $w->where('price', '<=', $q->maxPrice));

        try {
            $products = $this->embeddings->search($text, $candidates, self::MAX_RESULTS);
        } catch (Throwable $e) {
            report($e); // Provider down: carry on with the normal relaxation steps.

            return null;
        }
        if ($products->isEmpty()) {
            return null;
        }

        $applied = array_diff_key($q->filters(), ['keywords' => 1, 'category' => 1, 'city' => 1]);

        return [
            'reply' => "I couldn't find an exact match, but ".($products->count() === 1 ? 'this looks closest' : 'these look closest').' to what you described'
                .($q->province ? " from {$q->province}" : '').($q->maxPrice ? ' under '.rupiah($q->maxPrice) : '').':',
            'products' => $products,
            'applied_filters' => $applied,
            'relaxed' => true,
            'suggestions' => ['Show popular products', 'Best rated snacks'],
        ];
    }

    public function runSearch(array $f): Collection
    {
        $q = Product::available()->with('store', 'category', 'verifiedCertifications');

        if (isset($f['category'])) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $f['category']));
        }
        if (isset($f['province'])) {
            $q->where('origin_province', $f['province']);
        }
        if (isset($f['city'])) {
            $q->where('origin_city', $f['city']);
        }
        if (isset($f['max_price'])) {
            $q->where('price', '<=', $f['max_price']);
        }
        if (! empty($f['keywords'])) {
            $q->where(function ($w) use ($f) {
                foreach ($f['keywords'] as $k) {
                    $w->orWhere('name', 'like', "%{$k}%")
                        ->orWhere('description', 'like', "%{$k}%")
                        ->orWhere('local_story', 'like', "%{$k}%");
                }
            });
        }

        match ($f['sort'] ?? null) {
            'price_asc' => $q->orderBy('price'),
            'rating' => $q->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderByDesc('sold_count'),
            default => $q->orderByDesc('sold_count'),
        };

        return $q->limit(self::MAX_RESULTS)->get();
    }

    private function describe(int $count, array $f): string
    {
        $parts = [];
        if (isset($f['category'])) {
            $parts[] = strtolower(Category::where('slug', $f['category'])->value('name'));
        }
        $where = $f['city'] ?? ($f['province'] ?? null);
        $text = $count === 1 ? 'Here is 1 product' : "Here are {$count} products";
        if ($parts) {
            $text .= ' in '.$parts[0];
        }
        if ($where) {
            $text .= " from {$where}";
        }
        if (isset($f['max_price'])) {
            $limit = $f['max_price'] % 1000 === 999 ? $f['max_price'] + 1 : $f['max_price'];
            $text .= ' under '.rupiah($limit);
        }
        $text .= match ($f['sort'] ?? null) {
            'price_asc' => ', cheapest first',
            'rating' => ', best rated first',
            default => '',
        };

        return $text.'. Want me to narrow it down?';
    }

    private function followUpSuggestions(array $f): array
    {
        $s = ['Cheaper ones?'];
        if (! isset($f['category'])) {
            $s[] = 'Only snacks';
        }
        $s[] = 'Add the first one';

        return $s;
    }

    /**
     * Pick 2-4 available products from ONE store (one shipping fee) with a total within the budget.
     * Preference order: more different categories, then more items, then using more of the budget,
     * then better rated / more popular products.
     */
    private function giftBundle(ParsedQuery $q): array
    {
        $budget = $q->maxPrice;
        $where = $q->city ?? $q->province;

        $pool = Product::available()->with('store', 'category', 'verifiedCertifications')
            ->when($q->city, fn ($w) => $w->where('origin_city', $q->city))
            ->when(! $q->city && $q->province, fn ($w) => $w->where('origin_province', $q->province))
            ->when($budget, fn ($w) => $w->where('price', '<=', $budget))
            ->orderByDesc('rating_avg')->orderByDesc('sold_count')
            ->get()
            ->groupBy('store_id');

        $best = null;
        $bestScore = null;
        foreach ($pool as $products) {
            $products = $products->take(self::BUNDLE_POOL)->values();
            foreach ($this->combinations($products->all(), self::BUNDLE_MIN, $budget ? self::BUNDLE_MAX : 3) as $combo) {
                $total = array_sum(array_map(fn ($p) => $p->price, $combo));
                if ($budget && $total > $budget) {
                    continue;
                }
                $score = [
                    count(array_unique(array_map(fn ($p) => $p->category_id, $combo))),
                    count($combo),
                    $budget ? $total : 0,
                    array_sum(array_map(fn ($p) => $p->rating_avg * 20 + min($p->sold_count, 100), $combo)),
                ];
                if ($bestScore === null || $score > $bestScore) {
                    [$best, $bestScore] = [$combo, $score];
                }
            }
        }

        if (! $best) {
            $from = $where ? " from {$where}" : '';
            $reply = $budget
                ? "I couldn't put together a gift set of 2 or more products from one store{$from} within ".rupiah($budget).'. Try a higher budget or another region.'
                : "No single store{$from} has 2 or more products available right now. Try another region.";

            return ['reply' => $reply, 'suggestions' => array_values(array_filter([
                $budget && $where ? "Gift set from {$where} under ".short_rupiah($budget * 1.5) : null,
                'Gift set from Bali under 300k',
                'Gift set from West Sumatra under 200k',
            ]))];
        }

        $products = collect($best)->sortBy('price')->values();
        $store = $products->first()->store;
        $total = $products->sum('price');
        $categories = strtolower($products->pluck('category.name')->unique()->join(', ', ' and '));

        return [
            'reply' => "Here's a gift set of {$products->count()} products from {$store->name} in {$store->city}: {$categories}. "
                .'Total '.rupiah($total).($budget ? ', within your '.rupiah($budget).' budget' : '')
                .'. Everything ships from one store, so you pay one shipping fee.',
            'products' => $products,
            'suggestions' => [self::ADD_ALL],
        ];
    }

    /** All combinations of $min..$max items, preserving order. Pools are small (<= BUNDLE_POOL). */
    private function combinations(array $items, int $min, int $max): \Generator
    {
        $n = count($items);
        $walk = function (int $start, array $chosen) use (&$walk, $items, $n, $min, $max) {
            if (count($chosen) >= $min) {
                yield $chosen;
            }
            if (count($chosen) === $max) {
                return;
            }
            for ($i = $start; $i < $n; $i++) {
                yield from $walk($i + 1, [...$chosen, $items[$i]]);
            }
        };

        yield from $walk(0, []);
    }

    private function productQuestion(ParsedQuery $q, ?Product $p, string $message): array
    {
        if (! $p) {
            return $this->outOfScope();
        }
        $text = mb_strtolower($message);

        if (preg_match('/\b(stock|stok|available|tersedia|ready|left|sisa)\b/u', $text)) {
            return ['reply' => $p->isPurchasable()
                ? "Yes, {$p->name} is in stock: {$p->stock} left, sold by {$p->store->name}."
                : "Sorry, {$p->name} is out of stock right now.",
                'suggestions' => ['Similar products'],
            ];
        }

        // Certification questions: verified data first, then the seller's own FAQ answers.
        if ($cert = $this->certificationAnswer($q, $p, $text)) {
            return $cert;
        }

        if ($best = $this->bestProductFaq($q, $p)) {
            return ['reply' => $best->answer.' (answer from the seller)'];
        }

        return [
            'reply' => "The seller hasn't answered that yet. Here's what they say about {$p->name}: {$p->description}",
            'suggestions' => ['Is it in stock?'],
        ];
    }

    private function certificationAnswer(ParsedQuery $q, Product $p, string $text): ?array
    {
        $asked = array_keys(array_filter([
            'halal_mui' => preg_match('/\b(halal|mui|bpjph)\b/u', $text),
            'bpom' => preg_match('/\b(bpom|badan pom)\b/u', $text),
            'pirt' => preg_match('/\b(pirt|p-irt|home industry|industri rumah)\b/u', $text),
        ]));
        $general = preg_match('/\b(certified|certificate|certificates|certification|certifications|sertifikat|bersertifikat|izin|legal)\b/u', $text);
        if (! $asked && ! $general) {
            return null;
        }

        $verified = $p->relationLoaded('verifiedCertifications') ? $p->verifiedCertifications : $p->verifiedCertifications()->get();

        // "Is it certified?" with no specific type: list what is verified.
        if (! $asked) {
            if ($verified->isEmpty()) {
                return ['reply' => "{$p->name} has no verified certifications on file yet.", 'suggestions' => ['Is it halal?']];
            }

            return ['reply' => "{$p->name} has these certifications, verified by Smart Commerce: "
                .$verified->map(fn ($c) => "{$c->fullName()} No. {$c->number}")->implode('; ').'.'];
        }

        $lines = [];
        $missing = [];
        foreach ($asked as $type) {
            $cert = $verified->firstWhere('type', $type);
            $cert
                ? $lines[] = "{$p->name} has a verified ".ProductCertification::TYPES[$type][1]." (No. {$cert->number}), checked by Smart Commerce."
                : $missing[] = $type;
        }
        if (! $missing) {
            return ['reply' => ($asked === ['halal_mui'] ? 'Yes. ' : '').implode(' ', $lines)];
        }

        // Not verified: fall back to what the seller says in their FAQ, clearly labelled.
        $names = collect($missing)->map(fn ($t) => ProductCertification::TYPES[$t][0])->implode(' or ');
        $faq = $this->bestProductFaq($q, $p);
        $lines[] = $faq
            ? "The seller says: \"{$faq->answer}\" Note: there is no verified {$names} certificate on file for this product yet."
            : "There is no verified {$names} certificate on file for {$p->name}, and the seller hasn't answered this yet. You can ask the seller before buying.";

        return ['reply' => implode(' ', $lines)];
    }

    /** Best-matching seller FAQ by word overlap. */
    private function bestProductFaq(ParsedQuery $q, Product $p): ?object
    {
        $best = null;
        $bestScore = 0;
        foreach ($p->faqs as $faq) {
            $score = count(array_intersect($q->keywords, preg_split('/\W+/u', mb_strtolower($faq->question))));
            if ($score > $bestScore) {
                [$best, $bestScore] = [$faq, $score];
            }
        }

        return $best;
    }

    private function faq(string $message): array
    {
        $text = ' '.mb_strtolower($message).' ';
        $best = Faq::all()->sortByDesc(function ($faq) use ($text) {
            return collect(explode(',', $faq->keywords))
                ->filter(fn ($k) => trim($k) !== '' && str_contains($text, trim($k)))
                ->sum(fn ($k) => str_contains(trim($k), ' ') ? 2 : 1);
        })->first();

        return ['reply' => $best?->answer ?? 'I am not sure about that one.', 'suggestions' => ['Can I cancel my order?', 'Snacks from West Java']];
    }

    private function orderStatus(?User $user): array
    {
        if (! $user) {
            return ['reply' => 'Please log in so I can look up your orders.', 'login_required' => true];
        }
        $orders = $user->orders()->with('store')->whereNotIn('status', ['completed', 'cancelled'])->latest()->limit(3)->get();
        if ($orders->isEmpty()) {
            return ['reply' => 'You have no orders in progress right now.', 'suggestions' => ['Snacks from West Java']];
        }
        $lines = $orders->map(fn (Order $o) => "• {$o->code} from {$o->store->name}: {$o->label()}".($o->tracking_number ? " (tracking {$o->tracking_number})" : ''));

        return ['reply' => "Here are your orders in progress:\n".$lines->implode("\n"), 'orders' => $orders];
    }

    private function cartAction(ParsedQuery $q, array $context, ?User $user): array
    {
        if ($q->all) {
            return $this->addBundle($context, $user);
        }

        $ids = $context['shown_ids'] ?? [];
        if (! $ids) {
            return ['reply' => "I haven't shown you any products yet. Tell me what you're looking for first."];
        }
        $index = $q->itemNumber === -1 ? count($ids) - 1 : ($q->itemNumber ?? 1) - 1;
        $product = isset($ids[$index]) ? Product::available()->find($ids[$index]) : null;
        if (! $product) {
            return ['reply' => "I couldn't find item number {$q->itemNumber} in the last results, or it just sold out."];
        }

        // Confirm before acting: the reply carries a button, nothing is added yet.
        return [
            'reply' => "Add {$product->name} (".rupiah($product->price).') to your cart? You can choose the quantity next.',
            'confirm' => $product,
            'login_required' => ! $user,
        ];
    }

    /** "Add all to cart" on a gift bundle: the buyer pressed the button, so this acts directly (1 of each). */
    private function addBundle(array $context, ?User $user): array
    {
        $ids = $context['bundle_ids'] ?? [];
        if (! $ids) {
            return ['reply' => 'There is no gift set to add yet. Ask me for one, for example "gift set from West Sumatra under 200k".',
                'suggestions' => ['Gift set from West Sumatra under 200k']];
        }
        if (! $user) {
            return ['reply' => 'Please log in to add the gift set to your cart.', 'login_required' => true];
        }

        $products = Product::with('store')->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values();
        $added = collect();
        $skipped = [];

        DB::transaction(function () use ($products, $user, $added, &$skipped) {
            $cart = $user->cartOrCreate();
            foreach ($products as $p) {
                if (! $p->isPurchasable()) {
                    $skipped[] = "{$p->name} (sold out)";

                    continue;
                }
                if ($p->store->user_id === $user->id) {
                    $skipped[] = "{$p->name} (your own store)";

                    continue;
                }
                $item = $cart->items()->firstOrNew(['product_id' => $p->id]);
                $item->fill(['quantity' => min(($item->exists ? $item->quantity : 0) + 1, $p->stock), 'price_when_added' => $p->price])->save();
                $added->push($p);
            }
        });

        if ($added->isEmpty()) {
            return ['reply' => "I couldn't add the gift set: ".implode(', ', $skipped).'.', 'suggestions' => ['Gift set from Bali under 300k']];
        }

        return [
            'reply' => 'Added '.$added->count().' '.str('product')->plural($added->count()).' to your cart ('.rupiah($added->sum('price')).'): '
                .$added->pluck('name')->implode(', ').'.'.($skipped ? ' Not added: '.implode(', ', $skipped).'.' : ''),
            'suggestions' => [self::VIEW_CART],
            'bundle_added' => true,
        ];
    }

    private function outOfScope(): array
    {
        return [
            'reply' => "I'm the shopping assistant for local products, so I can't help with that. I can find products by region, type or budget, or answer questions about orders and delivery.",
            'suggestions' => ['Snacks from West Java', 'How long is delivery?', 'Where is my order?'],
        ];
    }
}
