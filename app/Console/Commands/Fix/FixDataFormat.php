<?php

namespace App\Console\Commands\Fix;

use App\Models\Job;
use Illuminate\Console\Command;

class FixDataFormat extends Command
{
    protected $signature = 'app:fix-data-format';

    protected $description = 'Command description';

    private array $skills = [
        'Verbal communication',
        'Problem solving',
        'Punctuality',
        'Adaptability/Flexibility',
        'Responsibility',
        'Sociability',
        'Critical thinking',
        'Multi task',
        'Ability to apply knowledge',
        'Confidence',
        'Ability to work under pressure',
        'Attention to details',
        'Stress management',
        'Proactivity',
        'Face challenges',
        'Non-verbal communication',
        'Learn from mistakes',
        'Persuasion',
        'Ability to give and receive feedbacks',
        'Know how to listen',
        'Presentation abilities',
        'Conflict management',
        'Ability to motivate',
        'Empathy',
        'Discipline',
        'Respect',
        'Etiquette',
        'Knowing when to ask for help',
        'Innovation',
        'Work independently',
        'Creativity',
        'Knowing how to find information',
    ];

    public function handle(): void
    {
        $jobs = Job::all();

        /** @var Job $job */
        foreach ($jobs as $job) {
            $job->hard_skills = $this->normalize($job->hard_skills);
            $job->soft_skills = $this->normalizeAndFilter($job->soft_skills);

            $job->save();
        }
    }

    private function normalize(?string $value): string
    {
        if ($value === 'a') {
            return 'a';
        }

        return collect(explode(';', $value))
            ->map(function ($item) {
                $item = str_replace(',', ';', $item);

                $item = trim($item);

                $item = preg_replace('/[.;,]$/', '', $item);

                return strtolower($item);
            })
            ->filter()
            ->implode(';');
    }

    private function normalizeAndFilter(?string $value): string
    {
        if ($value === 'a') {
            return 'a';
        }

        return collect(explode(';', $value))
            ->map(function ($item) {
                $item = str_replace(',', ';', $item);

                $item = trim($item);

                return preg_replace('/[.;,]$/', '', $item);
            })
            ->filter()
            ->filter(function ($item) {
                return in_array($item, $this->skills);
            })
            ->implode(';');
    }
}
