<?php

namespace App\Services\OpenAI\Endpoints;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Prompt
{
    protected string $url = '/chat/completions';

    protected Response $response;

    protected PendingRequest $api;

    public function __construct()
    {
        $this->api = Http::baseUrl(config('services.openai.base_url'))
            ->withToken(config('services.openai.api_key'));
    }

    public function search(string $context, string $prompt, string $model = 'gpt-3.5-turbo', int $maxTokens = 4095): static {
        $this->response = $this->api
            ->post($this->url, [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $context],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        return $this;
    }

    public function json(): null | array
    {
        return $this->response->json();
    }

    public function collect(): Collection
    {
        return $this->response->collect();
    }

    public function response(): Response
    {
        return $this->response;
    }
}