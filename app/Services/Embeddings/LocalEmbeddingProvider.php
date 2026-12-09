<?php

namespace App\Services\Embeddings;

/**
 * Offline embeddings, no API key needed (the default driver).
 *
 * A hashed bag of features per text:
 *  - each word (lightly stemmed),
 *  - a shared "concept" for words that mean the same thing in English and Bahasa Indonesia
 *    (manis = sweet = dessert, pedas = spicy = chili ...), which gives cross-language matches,
 *  - character trigrams with a small weight, so word variants and typos still overlap.
 * It is lexical rather than truly semantic; use the voyage driver for real semantic search.
 */
class LocalEmbeddingProvider implements EmbeddingProvider
{
    private const DIM = 512;

    /** Each group is one concept. Multi-word phrases are matched before single words. */
    public const CONCEPTS = [
        'sweet' => ['sweet', 'sweets', 'manis', 'dessert', 'candy', 'permen', 'cake', 'kue', 'dodol', 'galamai', 'jenang', 'palm sugar', 'gula aren', 'gula merah', 'sugar', 'gula', 'chewy', 'kenyal'],
        'spicy' => ['spicy', 'pedas', 'hot', 'chili', 'chilli', 'cabai', 'cabe', 'sambal', 'balado', 'lado'],
        'savory' => ['savory', 'savoury', 'gurih', 'salty', 'asin', 'salted', 'umami'],
        'crunchy' => ['crunchy', 'crispy', 'renyah', 'garing', 'chips', 'keripik', 'kripik', 'crackers', 'cracker', 'kerupuk', 'krupuk', 'opak', 'rempeyek'],
        'snack' => ['snack', 'snacks', 'camilan', 'cemilan', 'nyemil', 'munch'],
        'meal' => ['meal', 'dish', 'lauk', 'side dish', 'rendang', 'meat', 'daging', 'beef', 'sapi', 'chicken', 'ayam', 'dinner', 'lunch', 'makan'],
        'coffee' => ['coffee', 'kopi', 'arabica', 'arabika', 'robusta', 'espresso', 'brew', 'seduh', 'beans', 'biji', 'roast', 'sangrai'],
        'tea' => ['tea', 'teh', 'herbal', 'jamu', 'wedang'],
        'drink' => ['drink', 'minuman', 'beverage', 'minum'],
        'cloth' => ['cloth', 'kain', 'fabric', 'textile', 'tekstil', 'batik', 'ikat', 'endek', 'tenun', 'woven cloth', 'songket', 'scarf', 'syal', 'selendang', 'runner', 'sarong', 'sarung', 'wear', 'fashion', 'shirt', 'kemeja'],
        'weave' => ['woven', 'weave', 'weaving', 'anyaman', 'anyam', 'tenun', 'basket', 'keranjang', 'rattan', 'rotan', 'bamboo', 'bambu', 'ata', 'grass'],
        'wood' => ['wood', 'wooden', 'kayu', 'carved', 'carving', 'ukir', 'ukiran', 'pahat', 'suar', 'teak', 'jati'],
        'decor' => ['decor', 'decoration', 'dekorasi', 'hiasan', 'wall', 'dinding', 'home', 'rumah', 'interior', 'pajangan', 'ornament'],
        'craft' => ['craft', 'crafts', 'handmade', 'handcrafted', 'kerajinan', 'buatan tangan', 'artisan', 'hand-woven', 'hand-carved', 'handwoven'],
        'gift' => ['gift', 'gifts', 'present', 'hadiah', 'kado', 'souvenir', 'oleh', 'oleh-oleh', 'cenderamata', 'hampers', 'parcel', 'bingkisan'],
        'heritage' => ['heritage', 'tradition', 'traditional', 'tradisional', 'warisan', 'ancestral', 'leluhur', 'grandmother', 'nenek', 'village', 'desa', 'kampung', 'ceremony', 'upacara', 'adat', 'signature', 'famous', 'terkenal', 'khas'],
        'rice' => ['rice', 'beras', 'nasi', 'ketan', 'sticky rice', 'pulut'],
        'cassava' => ['cassava', 'singkong', 'ubi', 'tapioca', 'tapioka'],
        'coconut' => ['coconut', 'kelapa', 'santan'],
        'spice' => ['spice', 'spices', 'rempah', 'bumbu', 'seasoning', 'herb'],
        'halal' => ['halal', 'muslim', 'mui'],
        'durable' => ['keeps', 'shelf', 'tahan lama', 'awet', 'long-lasting', 'dry', 'kering', 'preserved'],
        'fresh' => ['fresh', 'segar', 'baru'],
        'gold' => ['gold', 'emas', 'golden', 'luxury', 'mewah', 'premium', 'elegant'],
    ];

    private ?array $phraseMap = null;

    public function id(): string
    {
        return 'local-v1';
    }

    public function minSimilarity(): float
    {
        // Measured on the seed catalogue: good matches score 0.4-0.8, unrelated queries stay below 0.05,
        // and loosely related noise sits around 0.15-0.3.
        return 0.25;
    }

    public function embed(array $texts, string $purpose = 'document'): array
    {
        return array_map(fn ($t) => $this->vector((string) $t), array_values($texts));
    }

    private function vector(string $text): array
    {
        $v = array_fill(0, self::DIM, 0.0);
        $text = ' '.mb_strtolower($text).' ';

        // Concepts first, phrases before single words.
        foreach ($this->phrases() as $phrase => $concept) {
            if (preg_match('/(?<![\p{L}])'.preg_quote($phrase, '/').'(?![\p{L}])/u', $text)) {
                $this->add($v, 'c:'.$concept, 1.5);
            }
        }

        preg_match_all('/\p{L}[\p{L}\-]*/u', $text, $m);
        foreach ($m[0] as $word) {
            if (mb_strlen($word) < 3) {
                continue;
            }
            $stem = $this->stem($word);
            $this->add($v, 'w:'.$stem, 1.0);
            $padded = '#'.$stem.'#';
            for ($i = 0, $n = mb_strlen($padded) - 2; $i < $n; $i++) {
                $this->add($v, 't:'.mb_substr($padded, $i, 3), 0.25);
            }
        }

        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

        return $norm > 0 ? array_map(fn ($x) => round($x / $norm, 5), $v) : $v;
    }

    private function add(array &$v, string $feature, float $weight): void
    {
        $h = crc32($feature);
        // The sign bit spreads collisions so they cancel out instead of piling up.
        $v[$h % self::DIM] += ($h & 0x80000000 ? -1 : 1) * $weight;
    }

    private function stem(string $w): string
    {
        foreach (['ies' => 'y', 'es' => '', 's' => ''] as $suffix => $repl) {
            if (mb_strlen($w) > 4 && str_ends_with($w, $suffix) && ! str_ends_with($w, 'ss')) {
                return mb_substr($w, 0, -mb_strlen($suffix)).$repl;
            }
        }

        return $w;
    }

    /** @return array<string,string> phrase => concept, longest first */
    private function phrases(): array
    {
        if ($this->phraseMap === null) {
            $this->phraseMap = [];
            foreach (self::CONCEPTS as $concept => $words) {
                foreach ($words as $w) {
                    $this->phraseMap[$w] = $concept;
                }
            }
            uksort($this->phraseMap, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        }

        return $this->phraseMap;
    }
}
