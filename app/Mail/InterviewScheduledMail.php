<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InterviewScheduledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 15];

    public int $timeout = 30;

    public string $applicantName;

    public string $jobTitle;

    public string $companyName;

    public string $formattedSchedule;

    public string $interviewTypeLabel;

    public string $interviewLocation;

    public ?string $companyNotes;

    public function __construct(JobApplication $application)
    {
        $this->afterCommit();
        $application->loadMissing(['applicant', 'jobVacancy.company']);

        $this->applicantName = $application->applicant?->name ?? 'Pelamar';
        $this->jobTitle = $application->jobVacancy?->title ?? 'Lowongan Pekerjaan';
        $this->companyName = $application->jobVacancy?->company?->name ?? 'Perusahaan';
        $this->formattedSchedule = $application->interview_scheduled_at
            ? $application->interview_scheduled_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y H:i').' WIB'
            : '-';
        $this->interviewTypeLabel = $application->interview_type === 'onsite'
            ? 'Tatap Muka di Kantor'
            : 'Wawancara Online';
        $this->interviewLocation = $application->interview_location ?: '-';
        $this->companyNotes = $application->company_notes;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Undangan Wawancara: {$this->jobTitle} - {$this->companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.interview_scheduled',
        );
    }
}
