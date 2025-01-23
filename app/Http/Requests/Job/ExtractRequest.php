<?php

namespace App\Http\Requests\Job;

use Illuminate\Foundation\Http\FormRequest;

class ExtractRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'context' => ['required', 'string'],
            'prompt' => ['required', 'string'],
        ];
    }
}
