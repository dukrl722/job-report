<?php

namespace App\Services\OpenAI;

use App\Services\OpenAI\Endpoints\Prompt;

class OpenAIService
{
    public function prompt(): Prompt
    {
        return app(Prompt::class);
    }
}