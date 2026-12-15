<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 15];

    public int $timeout = 30;

    public bool $isAccepted;

    public function __construct(
        public string $applicantName,
        public string $jobTitle,
        public string $companyName,
        public string $status,
        public ?string $companyNotes = null,
        public string $updatedAt = '',
    ) {
        $this->afterCommit();
        $this->isAccepted = $status === 'accepted';
    }

    public function envelope(): Envelope
    {
        $subject = $this->isAccepted
            ? "Selamat! Lamaran Anda Diterima di {$this->companyName} - LokerNusa"
            : "Pembaruan Hasil Lamaran di {$this->companyName} - LokerNusa";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.application_status',
        );
    }
}
