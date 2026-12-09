<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Http;

/**
 * Claude driver. Enable with NLP_DRIVER=anthropic and ANTHROPIC_API_KEY in .env.
 */
class AnthropicParser extends LlmParser
{
    protected function name(): string
    {
        return 'anthropic';
    }

    protected function complete(string $system, string $user): string
    {
        $response = Http::timeout((int) config('services.nlp.timeout', 8))
            ->withHeaders([
                'x-api-key' => config('services.nlp.anthropic_key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.nlp.model'),
                'max_tokens' => 300,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
            ])
            ->throw()
            ->json();

        return collect($response['content'] ?? [])->firstWhere('type', 'text')['text'] ?? '';
    }
}
