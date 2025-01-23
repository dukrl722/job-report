<?php

namespace App\Models;

use App\Enums\JobOrigin;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Job
 *
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $soft_skills
 * @property string $hard_skills
 * @property string $location
 * @property Carbon|null $publish_date
 * @property string|null $job_level
 * @property JobOrigin $origin
 */
class Job extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'soft_skills',
        'hard_skills',
        'location',
        'publish_date',
        'job_level',
    ];

    public function setDescriptionAttribute($value): void
    {
        $this->attributes['description'] = preg_replace('/\s+/', ' ', trim($value));
    }
}
