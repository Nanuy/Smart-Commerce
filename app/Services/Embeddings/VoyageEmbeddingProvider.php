<?php

namespace App\Services\Embeddings;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Voyage AI embeddings (the provider Anthropic recommends for use with Claude).
 * Enable with EMBEDDING_DRIVER=voyage and VOYAGE_API_KEY in .env, then run `php artisan products:embed --force`.
 */
class VoyageEmbeddingProvider implements EmbeddingProvider
{
    public function id(): string
    {
        return 'voyage:'.config('services.embeddings.voyage_model');
    }

    public function minSimilarity(): float
    {
        return (float) config('services.embeddings.voyage_min_similarity', 0.35);
    }

    public function embed(array $texts, string $purpose = 'document'): array
    {
        if ($texts === []) {
            return [];
        }
        if (! config('services.embeddings.voyage_key')) {
            throw new RuntimeException('VOYAGE_API_KEY is not set.');
        }

        $response = Http::timeout((int) config('services.embeddings.timeout', 10))
            ->withToken(config('services.embeddings.voyage_key'))
            ->post('https://api.voyageai.com/v1/embeddings', [
                'model' => config('services.embeddings.voyage_model'),
                'input' => array_values($texts),
                'input_type' => $purpose === 'query' ? 'query' : 'document',
            ])
            ->throw()
            ->json('data');

        return collect($response)->sortBy('index')->pluck('embedding')->values()->all();
    }
}
