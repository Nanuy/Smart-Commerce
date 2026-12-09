<?php

namespace App\Services\Chatbot;

/**
 * Structured result of understanding one buyer message.
 * Both parsers (rules and AI API) must produce this shape, so search logic never depends on the parser.
 */
class ParsedQuery
{
    public const INTENTS = ['greeting', 'product_search', 'product_question', 'faq', 'order_status', 'cart_action', 'gift_bundle', 'out_of_scope'];

    public const SORTS = ['price_asc', 'popular', 'rating'];

    public function __construct(
        public string $intent,
        public ?string $category = null,      // category slug
        public ?string $province = null,
        public ?string $city = null,
        public ?int $maxPrice = null,         // also the budget of a gift_bundle
        public ?string $sort = null,          // one of SORTS
        public array $keywords = [],
        public ?int $itemNumber = null,       // "add the 2nd one" -> 2
        public bool $followUp = false,        // "cheaper ones?" reuses the previous filters
        public string $parser = 'rules',
        public bool $all = false,             // cart_action: "add all" adds the whole gift bundle
    ) {}

    public function filters(): array
    {
        return array_filter([
            'category' => $this->category,
            'province' => $this->province,
            'city' => $this->city,
            'max_price' => $this->maxPrice,
            'sort' => $this->sort,
            'keywords' => $this->keywords ?: null,
        ], fn ($v) => $v !== null);
    }
}
