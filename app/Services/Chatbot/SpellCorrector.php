<?php

namespace App\Services\Chatbot;

use App\Models\Faq;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * Typo tolerance for the chatbot. Each word the buyer types is compared with the words
 * the assistant understands (categories, regions, product names, FAQ keywords and command
 * words). An unknown word is replaced by the closest known word when it is only a letter
 * or two away, so "snaks from garutt" is read as "snacks from garut".
 */
class SpellCorrector
{
    public const CACHE_KEY = 'chat.lexicon.vocab';

    /** Command and question words the parsers react to, plus common words that must never be "corrected". */
    private const COMMON_WORDS = [
        'hello', 'halo', 'hey', 'selamat', 'pagi', 'siang', 'sore', 'malam', 'assalamualaikum', 'thanks', 'thank', 'terima', 'kasih',
        'add', 'tambah', 'tambahkan', 'masukkan', 'beli', 'cart', 'keranjang', 'order', 'orders', 'status', 'where', 'track', 'tracking',
        'lacak', 'pesanan', 'paket', 'resi', 'this', 'that', 'these', 'those', 'halal', 'stock', 'stok', 'available', 'tersedia', 'ready',
        'expire', 'expired', 'tahan', 'keep', 'ingredients', 'bahan', 'size', 'ukuran', 'weight', 'berat', 'long', 'lama', 'berapa',
        'cheaper', 'cheapest', 'cheap', 'murah', 'lebih', 'termurah', 'more', 'lainnya', 'lagi', 'other', 'others', 'another', 'lain',
        'popular', 'best', 'seller', 'bestseller', 'terlaris', 'laris', 'first', 'pertama', 'second', 'kedua', 'third', 'ketiga',
        'fourth', 'keempat', 'fifth', 'kelima', 'sixth', 'keenam', 'last', 'terakhir', 'number', 'nomor', 'budget', 'under', 'below',
        'less', 'than', 'maximum', 'maks', 'maksimal', 'bawah', 'dibawah', 'kurang', 'paling', 'mahal', 'ribu', 'juta',
        'what', 'when', 'which', 'with', 'without', 'have', 'does', 'will', 'would', 'could', 'should', 'your', 'yours', 'they',
        'them', 'there', 'their', 'here', 'just', 'only', 'also', 'very', 'much', 'many', 'about', 'like', 'love', 'help', 'tell',
        'know', 'give', 'send', 'make', 'made', 'need', 'want', 'show', 'find', 'look', 'looking', 'please', 'some', 'free',
        'apakah', 'bisa', 'boleh', 'kapan', 'mana', 'bagaimana', 'gimana', 'kenapa', 'sudah', 'belum', 'tidak', 'nggak', 'enggak',
        'juga', 'saja', 'aja', 'sama', 'semua', 'banyak', 'sedikit', 'harga', 'price', 'prices', 'cost', 'from', 'dari',
        'region', 'daerah', 'province', 'provinsi', 'city', 'kota', 'food', 'makanan', 'minuman', 'drink', 'gift', 'hadiah',
        'home', 'house', 'room', 'kitchen', 'dapur', 'family', 'keluarga', 'mother', 'father', 'friend', 'teman', 'ibu', 'bapak',
        'grandma', 'grandpa', 'kids', 'children', 'anak', 'wedding', 'nikah', 'birthday', 'lebaran', 'christmas', 'natal', 'office', 'kantor',
        'small', 'large', 'big', 'kecil', 'besar', 'treat', 'things', 'thing', 'nice', 'enak', 'lezat', 'delicious', 'tasty', 'healthy', 'sehat',
        'rated', 'rating', 'review', 'reviews', 'terbaik', 'tertinggi', 'bagus', 'highest',
        'bundle', 'hampers', 'hamper', 'parcel', 'bingkisan', 'semua', 'semuanya', 'everything', 'sets',
        'bpom', 'pirt', 'certified', 'certificate', 'certification', 'sertifikat', 'bersertifikat', 'izin', 'legal',
    ];

    public function __construct(private Lexicon $lexicon) {}

    /** Returns the message with misspelt words replaced. Unknown words with no close match are left as typed. */
    public function correct(string $message): string
    {
        [$vocab, $domain] = $this->vocabulary();

        return preg_replace_callback('/\p{L}+/u', function ($m) use ($vocab, $domain) {
            $word = mb_strtolower($m[0]);
            $len = mb_strlen($word);
            if ($len < 4 || isset($vocab[$word])) {
                return $m[0];
            }

            $limit = $len <= 5 ? 1 : 2;
            $best = null;
            $bestScore = PHP_INT_MAX;
            foreach ($vocab as $candidate => $_) {
                if (abs(mb_strlen($candidate) - $len) > $limit) {
                    continue;
                }
                $d = self::distance($word, $candidate);
                if ($d > $limit) {
                    continue;
                }
                // Prefer fewer edits, then catalogue words, then a matching first letter.
                $score = $d * 4 + (isset($domain[$candidate]) ? 0 : 2) + (mb_substr($candidate, 0, 1) === mb_substr($word, 0, 1) ? 0 : 1);
                if ($score < $bestScore) {
                    [$best, $bestScore] = [$candidate, $score];
                }
            }

            return $best ?? $m[0];
        }, $message);
    }

    /** @return array{0: array<string,true>, 1: array<string,true>} all known words, and the catalogue (domain) subset */
    private function vocabulary(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $domainText = implode(' ', array_merge(
                array_keys($this->lexicon->categoryKeywords()),
                array_keys($this->lexicon->cities()),
                array_keys(Lexicon::PROVINCE_ALIASES),
                Product::visible()->pluck('name')->all(),
                Faq::pluck('keywords')->all(),
            ));
            $domain = array_fill_keys($this->tokens($domainText), true);

            $otherText = implode(' ', array_merge(
                self::COMMON_WORDS,
                RuleBasedParser::STOPWORDS,
                // English / Indonesian words semantic search understands (renyah, adat, wooden ...).
                array_merge(...array_values(\App\Services\Embeddings\LocalEmbeddingProvider::CONCEPTS)),
                Product::visible()->pluck('description')->all(),
            ));
            $vocab = $domain + array_fill_keys($this->tokens($otherText), true);

            return [$vocab, $domain];
        });
    }

    /** @return string[] */
    private function tokens(string $text): array
    {
        preg_match_all('/\p{L}{3,}/u', mb_strtolower($text), $m);

        return array_values(array_unique($m[0]));
    }

    /** Optimal string alignment distance: insertions, deletions, substitutions and swapped neighbours each cost 1. */
    public static function distance(string $a, string $b): int
    {
        $a = mb_str_split($a);
        $b = mb_str_split($b);
        $n = count($a);
        $m = count($b);
        $d = [];
        for ($i = 0; $i <= $n; $i++) {
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= $m; $j++) {
            $d[0][$j] = $j;
        }
        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $d[$n][$m];
    }
}
