<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini driver. Enable with NLP_DRIVER=gemini and GEMINI_API_KEY in .env.
 */
class GeminiParser extends LlmParser
{
    protected function name(): string
    {
        return 'gemini';
    }

    protected function complete(string $system, string $user): string
    {
        $model = config('services.nlp.gemini_model');

        $response = Http::timeout((int) config('services.nlp.timeout', 8))
            // Gemini often answers 503 "high demand" or 429 for a moment: retry once before falling back to rules.
            ->retry(2, 300, fn ($e) => $e instanceof RequestException && in_array($e->response->status(), [429, 500, 503], true))
            ->withHeaders(['x-goog-api-key' => config('services.nlp.gemini_key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig' => [
                    'temperature' => 0,
                    'maxOutputTokens' => 300,
                    'responseMimeType' => 'application/json',
                ],
            ])
            ->throw()
            ->json();

        return collect($response['candidates'][0]['content']['parts'] ?? [])->pluck('text')->implode('');
    }
}
