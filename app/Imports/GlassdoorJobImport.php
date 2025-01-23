<?php

namespace App\Imports;

use App\Enums\JobOrigin;
use App\Models\Job;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GlassdoorJobImport implements ToModel, WithHeadingRow
{
    public function model(array $row): Model|Job|null
    {
        return new Job([
            'title' => $row['job_title'],
            'location' => $row['location'],
            'publish_date' => null,
            'description' => $row['job_description'],
            'job_level' => null,
            'origin' => JobOrigin::GLASSDOOR
        ]);
    }
}
