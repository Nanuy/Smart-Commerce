<?php

namespace App\Services\Chatbot;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/** Vocabulary the parsers match against, built from the live catalogue. */
class Lexicon
{
    /** English and informal names mapped to the province names stored on products. */
    public const PROVINCE_ALIASES = [
        'west java' => 'Jawa Barat', 'jawa barat' => 'Jawa Barat', 'jabar' => 'Jawa Barat', 'sunda' => 'Jawa Barat', 'sundanese' => 'Jawa Barat', 'bandung' => 'Jawa Barat',
        'central java' => 'Jawa Tengah', 'jawa tengah' => 'Jawa Tengah', 'jateng' => 'Jawa Tengah',
        'east java' => 'Jawa Timur', 'jawa timur' => 'Jawa Timur', 'jatim' => 'Jawa Timur',
        'yogyakarta' => 'DI Yogyakarta', 'jogja' => 'DI Yogyakarta', 'jogjakarta' => 'DI Yogyakarta', 'yogya' => 'DI Yogyakarta',
        'bali' => 'Bali', 'balinese' => 'Bali',
        'west sumatra' => 'Sumatera Barat', 'sumatera barat' => 'Sumatera Barat', 'sumbar' => 'Sumatera Barat', 'padang' => 'Sumatera Barat', 'minang' => 'Sumatera Barat', 'minangkabau' => 'Sumatera Barat',
        'south sulawesi' => 'Sulawesi Selatan', 'sulawesi selatan' => 'Sulawesi Selatan', 'sulsel' => 'Sulawesi Selatan', 'makassar' => 'Sulawesi Selatan', 'toraja' => 'Sulawesi Selatan',
    ];

    /** @return array<string,string> keyword => category slug */
    public function categoryKeywords(): array
    {
        return Cache::remember('chat.lexicon.categories', 300, function () {
            $map = [];
            foreach (Category::all() as $c) {
                foreach (array_filter(array_map('trim', explode(',', strtolower($c->name.','.$c->keywords)))) as $k) {
                    $map[$k] = $c->slug;
                }
            }
            uksort($map, fn ($a, $b) => strlen($b) <=> strlen($a)); // Longest phrase first

            return $map;
        });
    }

    /** @return array<string,array{0:string,1:string}> lowercase city => [City, Province] */
    public function cities(): array
    {
        return Cache::remember('chat.lexicon.cities', 300, fn () => Product::query()
            ->select('origin_city', 'origin_province')->distinct()->get()
            ->mapWithKeys(fn ($p) => [strtolower($p->origin_city) => [$p->origin_city, $p->origin_province]])
            ->all());
    }

    public function provinces(): array
    {
        return array_values(array_unique(self::PROVINCE_ALIASES));
    }
}
