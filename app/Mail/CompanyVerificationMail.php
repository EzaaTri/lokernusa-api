<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CompanyVerificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 15];

    public int $timeout = 30;

    public function __construct(
        public string $recipientName,
        public string $companyName,
        public bool $isVerified,
        public string $updatedAt,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $subject = $this->isVerified
            ? "Perusahaan {$this->companyName} Telah Diverifikasi - LokerNusa"
            : "Status Verifikasi Perusahaan {$this->companyName} Diperbarui - LokerNusa";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.company_verification',
        );
    }
}
