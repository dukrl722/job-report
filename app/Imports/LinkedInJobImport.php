<?php

namespace App\Imports;

use App\Enums\JobOrigin;
use App\Models\Job;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LinkedInJobImport implements ToModel, WithHeadingRow
{
    public function model(array $row): Model|Job|null
    {
        return new Job([
            'title' => $row['title'],
            'location' => $row['location'],
            'publish_date' => Carbon::parse($row['published_date'])->format('Y-m-d'),
            'description' => $row['job_intro'],
            'job_level' => $row['experience_level'],
            'origin' => JobOrigin::LINKEDIN
        ]);
    }
}
