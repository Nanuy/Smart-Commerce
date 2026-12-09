<?php

namespace App\Providers;

use App\Services\Chatbot\AnthropicParser;
use App\Services\Chatbot\GeminiParser;
use App\Services\Chatbot\IntentParser;
use App\Services\Chatbot\RuleBasedParser;
use App\Services\Embeddings\EmbeddingProvider;
use App\Services\Embeddings\LocalEmbeddingProvider;
use App\Services\Embeddings\VoyageEmbeddingProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IntentParser::class, fn ($app) => match (true) {
            config('services.nlp.driver') === 'gemini' && config('services.nlp.gemini_key') => $app->make(GeminiParser::class),
            config('services.nlp.driver') === 'anthropic' && config('services.nlp.anthropic_key') => $app->make(AnthropicParser::class),
            default => $app->make(RuleBasedParser::class),
        });

        $this->app->bind(EmbeddingProvider::class, fn ($app) => match (config('services.embeddings.driver')) {
            'voyage' => $app->make(VoyageEmbeddingProvider::class),
            default => $app->make(LocalEmbeddingProvider::class),
        });
    }

    public function boot(): void
    {
        // Header badges on every page.
        View::composer('layouts.*', function ($view) {
            $user = auth()->user();
            $view->with('navCartCount', $user?->cart?->items()->sum('quantity') ?? 0);
            $view->with('navUnread', $user?->userNotifications()->whereNull('read_at')->count() ?? 0);
        });

        // Reload the current chat conversation on every page.
        View::composer('chat._widget', function ($view) {
            $token = session('chat_token');
            $messages = $token
                ? \App\Models\ChatMessage::whereHas('session', fn ($q) => $q->where('token', $token))->latest('id')->limit(16)->get()->reverse()
                : collect();
            $ids = $messages->pluck('product_ids')->filter()->flatten()->unique();
            $products = \App\Models\Product::with('store', 'category', 'verifiedCertifications')->whereIn('id', $ids)->get()->keyBy('id');
            $messages->each(fn ($m) => $m->historyProducts = collect($m->product_ids ?? [])->map(fn ($id) => $products[$id] ?? null)->filter()->values());
            $view->with('chatHistory', $messages);
        });
    }
}
