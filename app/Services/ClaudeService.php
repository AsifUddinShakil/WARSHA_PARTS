<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeService
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';

    private const API_VERSION = '2023-06-01';

    public function ask(string $prompt, string $system = '', ?int $maxTokens = null): string
    {
        $apiKey = config('services.anthropic.key');

        if (empty($apiKey)) {
            throw new RuntimeException('Anthropic API key is not configured.');
        }

        $payload = [
            'model' => config('services.anthropic.model', 'claude-sonnet-5-6'),
            'max_tokens' => $maxTokens ?? 1024,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        if ($system !== '') {
            $payload['system'] = $system;
        }

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => self::API_VERSION,
            'content-type' => 'application/json',
        ])
            ->timeout(60)
            ->post(self::API_URL, $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                sprintf('Claude API error (HTTP %d): %s', $response->status(), $response->body())
            );
        }

        // Responses can contain multiple content blocks, so join all text blocks.
        return collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');
    }
}
