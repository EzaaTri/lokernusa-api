<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobVacancy extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'company_id',
        'category_id',
        'title',
        'slug',
        'location',
        'employment_type',
        'work_mode',
        'salary_min',
        'salary_max',
        'is_salary_visible',
        'deadline',
        'description',
        'requirements',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'is_salary_visible' => 'boolean',
            'deadline' => 'date:Y-m-d',
            'published_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_vacancy_id');
    }

    public function savedByUsers(): HasMany
    {
        return $this->hasMany(SavedJob::class, 'job_vacancy_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where(function (Builder $subQuery) {
                $subQuery->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', now()->toDateString());
            });
    }
}
