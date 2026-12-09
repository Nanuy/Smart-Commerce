<?php

namespace App\Services\Embeddings;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Semantic product search. Each product stores one vector built from
 * name + description + local_story in products.embedding as {"model": id, "vector": [...]}.
 * Similarity is plain cosine in PHP: the catalogue is small, so no vector database is needed.
 */
class EmbeddingService
{
    public function __construct(private EmbeddingProvider $provider) {}

    public function provider(): EmbeddingProvider
    {
        return $this->provider;
    }

    public static function textFor(Product $p): string
    {
        return trim(implode("\n", array_filter([$p->name, $p->description, $p->local_story])));
    }

    public function isCurrent(Product $p): bool
    {
        return ($p->embedding['model'] ?? null) === $this->provider->id() && ! empty($p->embedding['vector']);
    }

    /** Embed and save the given products (one API call per batch). */
    public function embedProducts(Collection $products): void
    {
        if ($products->isEmpty()) {
            return;
        }
        $vectors = $this->provider->embed($products->map(fn ($p) => self::textFor($p))->all(), 'document');
        foreach ($products->values() as $i => $p) {
            $p->forceFill(['embedding' => ['model' => $this->provider->id(), 'vector' => $vectors[$i]]])->saveQuietly();
        }
    }

    /**
     * Fill missing or stale embeddings. Returns how many products were embedded.
     *
     * @param  callable(int $done, int $total): void|null  $progress
     */
    public function embedMissing(bool $force = false, int $batch = 32, ?callable $progress = null): int
    {
        $todo = Product::query()->get()->filter(fn ($p) => $force || ! $this->isCurrent($p))->values();
        foreach ($todo->chunk($batch) as $chunk) {
            $this->embedProducts($chunk);
            $progress && $progress($chunk->count(), $todo->count());
        }

        return $todo->count();
    }

    /**
     * Rank candidate products by cosine similarity to the query.
     * Products without a current embedding are embedded on the fly (cheap with the local driver).
     *
     * Results must clear the provider's minimum score and be at least $relative x the best score,
     * which drops weak tail matches that only share a word or two.
     *
     * @return Collection<int, Product> best first, each with a ->similarity attribute
     */
    public function search(string $query, Builder $candidates, int $limit = 6, ?float $minScore = null, float $relative = 0.5): Collection
    {
        $products = $candidates->get();
        if ($products->isEmpty() || trim($query) === '') {
            return collect();
        }

        $stale = $products->reject(fn ($p) => $this->isCurrent($p));
        if ($stale->isNotEmpty()) {
            $this->embedProducts($stale);
        }

        $q = $this->provider->embed([$query], 'query')[0] ?? [];
        $min = $minScore ?? $this->provider->minSimilarity();

        $products->each(fn ($p) => $p->similarity = self::cosine($q, $p->embedding['vector'] ?? []));
        $min = max($min, $products->max('similarity') * $relative);

        return $products
            ->filter(fn ($p) => $p->similarity >= $min)
            ->sortByDesc('similarity')
            ->take($limit)
            ->values();
    }

    public static function cosine(array $a, array $b): float
    {
        $n = count($a);
        if ($n === 0 || $n !== count($b)) {
            return 0.0;
        }
        $dot = $na = $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        return $na > 0 && $nb > 0 ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }
}
