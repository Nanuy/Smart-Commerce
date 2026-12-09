<?php

namespace App\Console\Commands;

use App\Services\Embeddings\EmbeddingService;
use Illuminate\Console\Command;
use Throwable;

class EmbedProducts extends Command
{
    protected $signature = 'products:embed
                            {--force : Re-embed every product, e.g. after switching EMBEDDING_DRIVER}
                            {--batch=32 : Products per provider call}';

    protected $description = 'Fill missing or stale product embeddings used by the chatbot\'s semantic search';

    public function handle(EmbeddingService $embeddings): int
    {
        $this->info('Provider: '.$embeddings->provider()->id());
        $bar = null;

        try {
            $count = $embeddings->embedMissing(
                (bool) $this->option('force'),
                max(1, (int) $this->option('batch')),
                function (int $done, int $total) use (&$bar) {
                    $bar ??= $this->output->createProgressBar($total);
                    $bar->advance($done);
                },
            );
        } catch (Throwable $e) {
            $this->newLine();
            $this->error('Embedding failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $bar?->finish();
        $this->newLine();
        $this->info($count ? "Embedded {$count} product(s)." : 'All products already have current embeddings.');

        return self::SUCCESS;
    }
}
