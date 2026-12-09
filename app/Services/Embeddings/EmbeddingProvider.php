<?php

namespace App\Services\Embeddings;

/**
 * Turns text into vectors. Swap the implementation with EMBEDDING_DRIVER in .env
 * (bound in AppServiceProvider); nothing else in the app knows which one is used.
 */
interface EmbeddingProvider
{
    /** Stable id stored with each vector, e.g. "local-v1" or "voyage:voyage-3.5". Vectors from another id are stale. */
    public function id(): string;

    /**
     * @param  string[]  $texts
     * @param  string  $purpose  "document" when indexing products, "query" for a buyer's message
     * @return array<int, float[]> one vector per text, same order
     */
    public function embed(array $texts, string $purpose = 'document'): array;

    /** Cosine score below which a match is treated as unrelated. Depends on the model. */
    public function minSimilarity(): float;
}
