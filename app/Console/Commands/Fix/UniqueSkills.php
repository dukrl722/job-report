<?php

namespace App\Console\Commands\Fix;

use App\Models\Job;
use Illuminate\Console\Command;

class UniqueSkills extends Command
{
    protected $signature = 'app:unique-skills';

    protected $description = 'Command description';

    public function handle(): void
    {
        $jobs = Job::all();

        foreach ($jobs as $job) {
            $skills = explode(';', $job->hard_skills);
            $unique = implode(';', array_unique($skills));

            if ($unique !== $job->hard_skills) {
                $job->hard_skills = $unique;

                $job->save();
            }
        }
    }
}
