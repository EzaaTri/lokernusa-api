<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusMail;
use App\Mail\InterviewScheduledMail;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\JobApplication;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyApplicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $company = $request->user()->company;

        if (! $company) {
            return response()->json([
                'data' => [],
                'company_jobs' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ]);
        }

        $query = $this->buildFilteredQuery($request, $company);

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 50));

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $companyJobs = $company->jobVacancies()
            ->select('id', 'title', 'status')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $paginator->items(),
            'company_jobs' => $companyJobs,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse|JsonResponse
    {
        $company = $request->user()->company;

        if (! $company) {
            return response()->json([
                'message' => 'Data perusahaan belum tersedia.',
            ], 404);
        }

        $applications = $this->buildFilteredQuery($request, $company)
            ->orderByDesc('created_at')
            ->get();

        $filename = 'pelamar-'.$company->slug.'-'.now()->format('Ymd-His').'.csv';

        $statusLabels = [
            'submitted' => 'Dikirim',
            'reviewed' => 'Ditinjau',
            'interview' => 'Wawancara',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];

        return response()->streamDownload(function () use ($applications, $statusLabels) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan rapi
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nama Pelamar',
                'Email',
                'Nomor Telepon',
                'Domisili',
                'Lowongan',
                'Kategori',
                'Status',
                'Tanggal Melamar',
                'Jadwal Wawancara',
                'Tipe Wawancara',
                'Tautan atau Lokasi Wawancara',
                'Tautan Portofolio',
                'Catatan Perusahaan',
            ]);

            foreach ($applications as $app) {
                $links = [];
                if (is_array($app->portfolio_links) && count($app->portfolio_links) > 0) {
                    foreach ($app->portfolio_links as $item) {
                        $label = trim((string) ($item['label'] ?? 'Tautan'));
                        $url = trim((string) ($item['url'] ?? ''));
                        if ($url !== '') {
                            $links[] = "{$label}: {$url}";
                        }
                    }
                } elseif (! empty($app->portfolio_url)) {
                    $links[] = $app->portfolio_url;
                }

                $interviewType = $app->interview_type === 'onsite'
                    ? 'Tatap Muka'
                    : ($app->interview_type === 'online' ? 'Online' : '');

                $scheduleText = $app->interview_scheduled_at
                    ? $app->interview_scheduled_at->timezone('Asia/Jakarta')->format('Y-m-d H:i').' WIB'
                    : '';

                fputcsv($handle, [
                    $this->sanitizeCsvCell($app->applicant?->name ?? ''),
                    $this->sanitizeCsvCell($app->applicant?->email ?? ''),
                    $this->sanitizeCsvCell($app->applicant?->phone ?? ''),
                    $this->sanitizeCsvCell($app->applicant?->city ?? ''),
                    $this->sanitizeCsvCell($app->jobVacancy?->title ?? ''),
                    $this->sanitizeCsvCell($app->jobVacancy?->category?->name ?? ''),
                    $statusLabels[$app->status] ?? $app->status,
                    $app->created_at ? $app->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') : '',
                    $scheduleText,
                    $interviewType,
                    $this->sanitizeCsvCell($app->interview_location ?? ''),
                    $this->sanitizeCsvCell(implode(' | ', $links)),
                    $this->sanitizeCsvCell($app->company_notes ?? ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function updateStatus(Request $request, JobApplication $application): JsonResponse
    {
        $company = $request->user()->company;
        $application->loadMissing(['jobVacancy.company', 'applicant']);

        if (! $company || ! $application->jobVacancy || $application->jobVacancy->company_id !== $company->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengubah status lamaran ini.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'reviewed', 'interview', 'accepted', 'rejected'])],
            'company_notes' => ['nullable', 'string', 'max:2000'],
            'interview_scheduled_at' => ['nullable', 'date'],
            'interview_type' => ['nullable', Rule::in(['online', 'onsite'])],
            'interview_location' => ['nullable', 'string', 'max:255'],
        ], [
            'status.required' => 'Status lamaran wajib dipilih.',
            'status.in' => 'Status lamaran tidak valid.',
            'interview_scheduled_at.date' => 'Format tanggal dan jam wawancara tidak valid.',
            'interview_type.in' => 'Tipe wawancara harus Online atau Tatap Muka.',
            'interview_location.max' => 'Tautan atau lokasi wawancara maksimal 255 karakter.',
        ]);

        $previousStatus = $application->status;
        $previousSchedule = $application->interview_scheduled_at?->toIso8601String();
        $previousType = $application->interview_type;
        $previousLocation = $application->interview_location;

        $updateData = [
            'status' => $validated['status'],
            'company_notes' => $validated['company_notes'] ?? null,
            'reviewed_at' => $validated['status'] === 'submitted' ? null : now(),
        ];

        $newSchedule = null;
        if ($validated['status'] === 'interview') {
            $newSchedule = ! empty($validated['interview_scheduled_at'])
                ? Carbon::parse($validated['interview_scheduled_at'])
                : null;
            $updateData['interview_scheduled_at'] = $newSchedule;
            $updateData['interview_type'] = $newSchedule
                ? ($validated['interview_type'] ?? 'online')
                : ($validated['interview_type'] ?? null);
            $updateData['interview_location'] = isset($validated['interview_location'])
                ? trim((string) $validated['interview_location']) ?: null
                : null;
        }

        $application->update($updateData);
        $application->refresh()->load([
            'applicant:id,name,email,phone,city,bio,avatar_path',
            'jobVacancy:id,company_id,category_id,title,slug,location,employment_type,work_mode,status',
            'jobVacancy.company:id,name,slug',
            'jobVacancy.category:id,name,slug',
        ]);

        $shouldSendInterviewEmail = $validated['status'] === 'interview'
            && $application->interview_scheduled_at !== null
            && $application->applicant?->email
            && (
                $previousStatus !== 'interview'
                || $previousSchedule !== $application->interview_scheduled_at->toIso8601String()
                || $previousType !== $application->interview_type
                || $previousLocation !== $application->interview_location
            );

        $shouldSendDecisionEmail = in_array($validated['status'], ['accepted', 'rejected'], true)
            && $previousStatus !== $validated['status']
            && $application->applicant?->email;

        $emailSent = false;
        if ($shouldSendInterviewEmail) {
            try {
                Mail::to($application->applicant->email)->queue(
                    new InterviewScheduledMail($application)
                );
                $emailSent = true;
            } catch (\Throwable $e) {
                $emailSent = false;
            }
        } elseif ($shouldSendDecisionEmail) {
            try {
                Mail::to($application->applicant->email)->queue(
                    new ApplicationStatusMail(
                        applicantName: $application->applicant->name ?: 'Pelamar',
                        jobTitle: $application->jobVacancy?->title ?? 'Lowongan',
                        companyName: $application->jobVacancy?->company?->name ?? 'Perusahaan',
                        status: $validated['status'],
                        companyNotes: $application->company_notes,
                        updatedAt: now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i').' WIB',
                    )
                );
                $emailSent = true;
            } catch (\Throwable $e) {
                $emailSent = false;
            }
        }

        $statusLabels = [
            'submitted' => 'Dikirim',
            'reviewed' => 'Ditinjau',
            'interview' => 'Wawancara',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];
        $statusText = $statusLabels[$application->status] ?? $application->status;
        $jobTitle = $application->jobVacancy?->title ?? 'Lowongan';
        $companyName = $application->jobVacancy?->company?->name ?? 'Perusahaan';

        if ($application->status === 'interview' && $application->interview_scheduled_at) {
            $when = $application->interview_scheduled_at
                ->timezone('Asia/Jakarta')
                ->translatedFormat('d F Y H:i').' WIB';
            AppNotification::notifyUser(
                $application->user_id,
                'interview_scheduled',
                'Jadwal Wawancara Ditetapkan',
                "{$companyName} menjadwalkan wawancara untuk posisi {$jobTitle} pada {$when}.",
                '/lamaran-saya'
            );
        } else {
            AppNotification::notifyUser(
                $application->user_id,
                'application_status',
                'Pembaruan Status Lamaran',
                "Status lamaran Anda untuk posisi {$jobTitle} di {$companyName} diperbarui menjadi {$statusText}.",
                '/lamaran-saya'
            );
        }

        $message = 'Status lamaran berhasil diperbarui.';
        if ($shouldSendInterviewEmail) {
            $message = $emailSent
                ? 'Status wawancara disimpan dan email undangan telah dikirim ke pelamar.'
                : 'Status wawancara disimpan, tetapi pengiriman email undangan gagal. Periksa pengaturan SMTP.';
        } elseif ($shouldSendDecisionEmail) {
            $message = $emailSent
                ? "Status lamaran diperbarui menjadi {$statusText} dan pemberitahuan email telah dijadwalkan."
                : "Status lamaran diperbarui menjadi {$statusText}, tetapi pengiriman email gagal.";
        }

        return response()->json([
            'message' => $message,
            'email_sent' => $emailSent,
            'application' => $application,
        ]);
    }

    private function buildFilteredQuery(Request $request, Company $company): Builder
    {
        $query = JobApplication::query()
            ->whereHas('jobVacancy', function (Builder $jobQuery) use ($company) {
                $jobQuery->where('company_id', $company->id);
            })
            ->with([
                'applicant:id,name,email,phone,city,bio,avatar_path',
                'jobVacancy:id,company_id,category_id,title,slug,location,employment_type,work_mode,status',
                'jobVacancy.category:id,name,slug',
            ]);

        $jobId = trim((string) $request->query('job_vacancy_id', ''));
        if ($jobId !== '') {
            $query->where('job_vacancy_id', $jobId);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $subQuery) use ($term) {
                $subQuery
                    ->whereHas('applicant', function (Builder $userQuery) use ($term) {
                        $userQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    })
                    ->orWhereHas('jobVacancy', function (Builder $jobQuery) use ($term) {
                        $jobQuery->whereRaw('LOWER(title) LIKE ?', [$term]);
                    });
            });
        }

        return $query;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
