<?php

namespace App\Services\Chatbot;

use App\Models\Faq;

/**
 * Offline parser using keyword rules (English and Bahasa Indonesia).
 * It is the default driver and the fallback whenever the AI API is unavailable.
 */
class RuleBasedParser implements IntentParser
{
    public const STOPWORDS = [
        'show', 'me', 'find', 'i', 'want', 'need', 'looking', 'for', 'some', 'any', 'the', 'a', 'an', 'from', 'of', 'in', 'with', 'and', 'or', 'please', 'pls',
        'products', 'product', 'items', 'item', 'something', 'buy', 'recommend', 'recommendation', 'suggest', 'local', 'traditional', 'authentic', 'typical', 'good', 'best',
        'cari', 'carikan', 'tolong', 'saya', 'aku', 'mau', 'ingin', 'butuh', 'yang', 'dari', 'di', 'untuk', 'dan', 'atau', 'ada', 'apa', 'khas', 'produk', 'barang', 'rekomendasi', 'dong', 'ya', 'kak',
        'under', 'below', 'less', 'than', 'max', 'bawah', 'dibawah', 'kurang', 'maks', 'rp', 'k', 'rb', 'ribu', 'cheap', 'murah', 'gift', 'hadiah', 'is', 'are', 'there', 'oleh-oleh', 'oleh', 'souvenir', 'souvenirs', 'cheaper', 'ones', 'one',
        'rated', 'rating', 'top', 'highest', 'terbaik', 'tertinggi', 'paling', 'bagus',
    ];

    /** "gift set from West Sumatra under 200k" / "paket hadiah dari Bali" */
    private const BUNDLE = '/\b(gift ?sets?|gift ?bundles?|gift ?box(es)?|gift ?packs?|hampers?|parcels?|bundles?|paket (hadiah|oleh-oleh|oleh)|bingkisan|set hadiah)\b/u';

    /** "add all" for the gift bundle the assistant just showed. */
    private const ADD_ALL = '/\b(add|tambah|tambahkan|masukkan|beli)\b.*\b(all|everything|semua(nya)?|the (set|bundle)|bundle|set)\b/u';

    public function __construct(private Lexicon $lexicon) {}

    public function parse(string $message, array $context): ParsedQuery
    {
        $text = ' '.mb_strtolower(trim($message)).' ';

        if (preg_match('/^\s*(hi|hello|hey|halo|hai|selamat (pagi|siang|sore|malam)|assalamualaikum)\b[\s!.]*$/u', $text)) {
            return new ParsedQuery('greeting');
        }

        // "add all to cart" / "tambah semua" (the gift bundle)
        if (preg_match(self::ADD_ALL, $text)) {
            return new ParsedQuery('cart_action', all: true);
        }

        // "add the second one" / "tambah yang ke-2"
        if (preg_match('/\b(add|tambah|tambahkan|masukkan|beli)\b/u', $text) && ($n = $this->ordinal($text))) {
            return new ParsedQuery('cart_action', itemNumber: $n);
        }

        if (preg_match('/\b(my order|my orders|order status|where is my|track|tracking|lacak|pesanan saya|status pesanan|paket saya|resi)\b/u', $text)) {
            return new ParsedQuery('order_status');
        }

        // Questions about the product page the buyer is looking at.
        if (! empty($context['product_id']) && preg_match('/\b(this|it|ini|halal|bpom|pirt|certified|certificate|certification|sertifikat|bersertifikat|izin|stock|stok|available|tersedia|ready|expire|tahan|keep|ingredients|bahan|size|ukuran|weight|berat|how long)\b/u', $text)
            && ! preg_match(self::BUNDLE, $text)
            && ! $this->hasSearchSignal($text)) {
            return new ParsedQuery('product_question', keywords: $this->words($text));
        }

        $isBundle = (bool) preg_match(self::BUNDLE, $text);
        $query = new ParsedQuery('product_search');

        // Follow-ups reuse the last search.
        if (preg_match('/\b(cheaper|lebih murah|yang murah|more|lainnya|lagi|other ones|others|another)\b/u', $text) && ! empty($context['filters'])) {
            $prev = $context['filters'];
            $query->followUp = true;
            $query->category = $prev['category'] ?? null;
            $query->province = $prev['province'] ?? null;
            $query->city = $prev['city'] ?? null;
            $query->keywords = $prev['keywords'] ?? [];
            $query->maxPrice = $prev['max_price'] ?? null;
            if (preg_match('/\b(cheaper|murah)\b/u', $text)) {
                $query->sort = 'price_asc';
                if (! empty($context['shown_max_price'])) {
                    $query->maxPrice = max(0, $context['shown_max_price'] - 1);
                }
            }
        }

        foreach ($this->lexicon->categoryKeywords() as $kw => $slug) {
            if (preg_match('/\b'.preg_quote($kw, '/').'\b/u', $text)) {
                $query->category = $slug;
                $text = str_replace($kw, ' ', $text);
                break;
            }
        }

        foreach ($this->lexicon->cities() as $lc => [$city, $province]) {
            if (preg_match('/\b'.preg_quote($lc, '/').'\b/u', $text)) {
                $query->city = $city;
                $query->province = $province;
                $text = str_replace($lc, ' ', $text);
                break;
            }
        }

        if (! $query->city) {
            $aliases = Lexicon::PROVINCE_ALIASES;
            uksort($aliases, fn ($a, $b) => strlen($b) <=> strlen($a));
            foreach ($aliases as $alias => $province) {
                if (preg_match('/\b'.preg_quote($alias, '/').'\b/u', $text)) {
                    $query->province = $province;
                    $text = str_replace($alias, ' ', $text);
                    break;
                }
            }
        }

        if ($price = $this->maxPrice($text)) {
            $query->maxPrice = $price;
        }
        if (preg_match('/\b(cheap|murah|termurah|cheapest)\b/u', $text)) {
            $query->sort = 'price_asc';
        }
        if (preg_match('/\b(popular|best ?seller|terlaris|laris)\b/u', $text)) {
            $query->sort = 'popular';
        }
        if (preg_match('/\b(best[ -]?rated|top[ -]?rated|highest[ -]?rated|best reviewed|terbaik|rating tertinggi|paling bagus)\b/u', $text)) {
            $query->sort = 'rating';
        }

        // Gift bundle: region and budget matter, category does not (the set mixes categories).
        if ($isBundle) {
            return new ParsedQuery('gift_bundle', province: $query->province, city: $query->city, maxPrice: $query->maxPrice);
        }

        if (! $query->followUp) {
            $query->keywords = $this->words($text);
        }

        $hasProductSignal = $query->category || $query->province || $query->maxPrice || $query->followUp;

        // FAQ wins when there is no product signal and an FAQ matches.
        if (! $hasProductSignal && $this->bestFaqScore($message) > 0) {
            return new ParsedQuery('faq', keywords: $this->words(' '.mb_strtolower($message).' '));
        }

        if (! $hasProductSignal && empty($query->keywords)) {
            return new ParsedQuery('out_of_scope');
        }

        return $query;
    }

    private function hasSearchSignal(string $text): bool
    {
        foreach (array_keys($this->lexicon->categoryKeywords()) as $kw) {
            if (str_contains($text, " $kw ")) {
                return true;
            }
        }

        return (bool) preg_match('/\b(from|dari|show|cari|other|lain)\b/u', $text);
    }

    private function ordinal(string $text): ?int
    {
        $words = ['first' => 1, 'pertama' => 1, 'second' => 2, 'kedua' => 2, 'third' => 3, 'ketiga' => 3,
            'fourth' => 4, 'keempat' => 4, 'fifth' => 5, 'kelima' => 5, 'sixth' => 6, 'keenam' => 6, 'last' => -1, 'terakhir' => -1];
        foreach ($words as $w => $n) {
            if (str_contains($text, " $w ")) {
                return $n;
            }
        }
        if (preg_match('/\b(?:number|no\.?|nomor|ke-?|#)\s*(\d)\b/u', $text, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function maxPrice(string $text): ?int
    {
        if (! preg_match('/(?:under|below|less than|max(?:imum)?|budget|<|di ?bawah|kurang dari|maks(?:imal)?|paling mahal)\s*(?:rp\.?\s*)?(\d+(?:[.,]\d{3})*(?:[.,]\d+)?)\s*(k|rb|ribu|jt|juta|m)?\b/u', $text, $m)) {
            return null;
        }
        $suffix = $m[2] ?? '';
        $number = in_array($suffix, ['k', 'rb', 'ribu', 'jt', 'juta', 'm'], true)
            ? (float) str_replace(',', '.', $m[1])
            : (float) str_replace(['.', ','], '', $m[1]);

        return (int) round(match ($suffix) {
            'k', 'rb', 'ribu' => $number * 1000,
            'jt', 'juta', 'm' => $number * 1000000,
            default => $number,
        });
    }

    /** @return string[] */
    private function words(string $text): array
    {
        $text = preg_replace('/\d+(k|rb|ribu|jt|juta)?/u', ' ', $text);
        $tokens = preg_split('/[^\p{L}\-]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($tokens, fn ($t) => mb_strlen($t) > 2 && ! in_array($t, self::STOPWORDS, true))));
    }

    public function bestFaqScore(string $message): int
    {
        $text = ' '.mb_strtolower($message).' ';
        $best = 0;
        foreach (Faq::all() as $faq) {
            $score = 0;
            foreach (explode(',', $faq->keywords) as $k) {
                $k = trim($k);
                if ($k !== '' && str_contains($text, $k)) {
                    $score += str_contains($k, ' ') ? 2 : 1;
                }
            }
            $best = max($best, $score);
        }

        return $best;
    }
}
