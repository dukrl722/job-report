<?php

namespace App\Jobs\Job;

use App\Models\Job;
use App\Services\OpenAI\Facades\OpenAI;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class FillJobSkills implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Collection $jobs, public array $prompt) {}

    public function handle(): void
    {
        /** @var Job $job */
        foreach ($this->jobs as $job) {
            $text = $this->prompt['description'] . $job->description;

            $response = OpenAI::prompt()->search($this->prompt['context'], $text)->json();

            if (!$content = data_get($response, 'choices.0.message.content')) {
                continue;
            }

            $lines = explode("\n", $content);

            $hardSkills = trim($lines[0]);
            $softSkills = trim($lines[2]);

            $job->update([
                'soft_skills' => $softSkills,
                'hard_skills' => $hardSkills,
            ]);
        }
    }
}
