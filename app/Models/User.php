<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'phone',
        'city',
        'bio',
        'avatar_path',
        'default_cv_path',
        'default_cv_original_name',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'default_cv_path',
    ];

    /**
     * Additional computed attributes included in JSON responses.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar_url',
        'has_default_cv',
        'profile_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function savedJobs(): HasMany
    {
        return $this->hasMany(SavedJob::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function getHasDefaultCvAttribute(): bool
    {
        return ! empty($this->default_cv_path);
    }

    public function getProfileStatusAttribute(): array
    {
        if ($this->role === 'pelamar') {
            $missing = [];
            if (trim((string) $this->phone) === '') {
                $missing[] = 'Nomor telepon';
            }
            if (trim((string) $this->city) === '') {
                $missing[] = 'Domisili';
            }
            if (trim((string) $this->bio) === '') {
                $missing[] = 'Bio singkat';
            }

            return [
                'is_complete' => empty($missing),
                'missing_fields' => $missing,
                'can_apply_jobs' => empty($missing),
            ];
        }

        if ($this->role === 'perusahaan') {
            $company = $this->relationLoaded('company') ? $this->getRelation('company') : $this->company()->first();
            $isVerified = (bool) ($company?->is_verified ?? false);

            $missing = [];
            if (trim((string) $this->phone) === '') {
                $missing[] = 'Nomor telepon penanggung jawab';
            }
            if (! $company || trim((string) $company->name) === '') {
                $missing[] = 'Nama perusahaan';
            }
            if (! $company || trim((string) $company->industry) === '') {
                $missing[] = 'Bidang industri perusahaan';
            }
            if (! $company || trim((string) $company->location) === '') {
                $missing[] = 'Lokasi kantor perusahaan';
            }
            if (! $company || trim((string) $company->description) === '') {
                $missing[] = 'Deskripsi perusahaan';
            }

            if (! $isVerified) {
                if (! $company || trim((string) $company->verification_document_type) === '') {
                    $missing[] = 'Jenis dokumen legalitas';
                }
                if (! $company || trim((string) $company->verification_document_number) === '') {
                    $missing[] = 'Nomor dokumen legalitas';
                }
                if (! $company || ! $company->has_verification_document) {
                    $missing[] = 'File dokumen legalitas perusahaan';
                }
            }

            $isComplete = empty($missing);

            return [
                'is_complete' => $isComplete,
                'missing_fields' => $missing,
                'is_verified' => $isVerified,
                'has_verification_document' => (bool) ($company?->has_verification_document ?? false),
                'can_post_jobs' => $isComplete && $isVerified,
            ];
        }

        return [
            'is_complete' => true,
            'missing_fields' => [],
        ];
    }
}
