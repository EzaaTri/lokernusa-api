<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'job_vacancy_id',
        'user_id',
        'cv_path',
        'cv_original_name',
        'cover_letter',
        'portfolio_url',
        'portfolio_links',
        'status',
        'company_notes',
        'interview_scheduled_at',
        'interview_type',
        'interview_location',
        'reviewed_at',
    ];

    protected $hidden = [
        'cv_path',
    ];

    protected function casts(): array
    {
        return [
            'portfolio_links' => 'array',
            'interview_scheduled_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
