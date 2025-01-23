<?php

namespace App\Services\OpenAI\Facades;

use App\Services\OpenAI\Endpoints\Prompt;
use App\Services\OpenAI\OpenAIService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Prompt prompt()
 */
class OpenAI extends Facade
{
    protected static function getFacadeAccessor(): string {
        return OpenAIService::class;
    }
}