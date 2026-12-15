<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Company extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'industry',
        'location',
        'website',
        'description',
        'logo_path',
        'verification_document_type',
        'verification_document_number',
        'verification_document_path',
        'verification_document_original_name',
        'verification_submitted_at',
        'is_verified',
    ];

    protected $hidden = [
        'verification_document_path',
    ];

    protected $appends = [
        'logo_url',
        'has_verification_document',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verification_submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobVacancies(): HasMany
    {
        return $this->hasMany(JobVacancy::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public function getHasVerificationDocumentAttribute(): bool
    {
        return ! empty($this->verification_document_path);
    }
}
