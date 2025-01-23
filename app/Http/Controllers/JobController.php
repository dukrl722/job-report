<?php

namespace App\Http\Controllers;

use App\Http\Requests\Job\ExtractRequest;
use App\Http\Requests\Job\ImportRequest;
use App\Imports\GlassdoorJobImport;
use App\Imports\LinkedInJobImport;
use App\Jobs\Job\FillJobSkills;
use App\Models\Job;
use App\Models\Skill;
use App\Services\OpenAI\Facades\OpenAI;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as Extension;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class JobController extends Controller
{
    public function store(ImportRequest $request): Response
    {
        Excel::import(new GlassdoorJobImport(), $request->file('dataset'), null, Extension::XLSX);

        return response()->noContent();
    }

    public function extract(ExtractRequest $request): Response
    {
        $skills = Skill::all()->pluck('name')->toArray();
        /** @var Job $job */
        $jobs = Job::query()->whereNull('hard_skills')->orWhereNull('soft_skills')->limit(40)->get();

        $prompt = [
            'context' => $request->context . implode(',', $skills),
            'description' => $request->prompt
        ];

        /** @var Job $job */
        foreach ($jobs as $job) {
            $text = $prompt['description'] . $job->description;

            $response = OpenAI::prompt()->search($prompt['context'], $text)->json();

            if (!$content = data_get($response, 'choices.0.message.content')) {
                continue;
            }

            $lines = explode("\n", $content);

            $hardSkills = !isset($lines[0]) ? 'a' : trim($lines[0]);
            $softSkills = !isset($lines[2]) ? 'a' : trim($lines[2]);

            $job->update([
                'soft_skills' => $softSkills,
                'hard_skills' => $hardSkills,
            ]);
        }

        return response()->noContent();
    }

    public function report(): void
    {
        $jobs = Job::all()->pluck('soft_skills');

        $toolCounts = [];

        foreach ($jobs as $job) {
            $tools = explode(';', $job);

            foreach ($tools as $tool) {
                $tool = trim($tool);
                if (!empty($tool)) {
                    if (isset($toolCounts[$tool])) {
                        $toolCounts[$tool]++;
                    } else {
                        $toolCounts[$tool] = 1;
                    }
                }
            }
           }

        arsort($toolCounts);

        ds($toolCounts);
    }
}
