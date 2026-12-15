<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountDeletedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $roleLabel;

    public function __construct(
        public string $userName,
        public string $userEmail,
        string $role,
        public string $deletedAt,
        public ?string $deletionReason = null,
    ) {
        $this->roleLabel = match ($role) {
            'perusahaan' => 'Perusahaan',
            'admin' => 'Admin',
            'super_admin' => 'Super Admin',
            default => 'Pelamar',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pemberitahuan Penghapusan Akun - LokerNusa',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account_deleted',
        );
    }
}
