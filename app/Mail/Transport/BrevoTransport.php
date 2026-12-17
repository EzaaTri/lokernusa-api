<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('BREVO_API_KEY belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $fromAddresses = $email->getFrom();
        $from = $fromAddresses[0] ?? new Address(
            (string) config('mail.from.address'),
            (string) config('mail.from.name')
        );

        $payload = [
            'sender' => $this->formatAddress($from),
            'to' => array_values(array_map($this->formatAddress(...), $email->getTo())),
            'subject' => (string) ($email->getSubject() ?? ''),
        ];

        $cc = $email->getCc();
        if (! empty($cc)) {
            $payload['cc'] = array_values(array_map($this->formatAddress(...), $cc));
        }

        $bcc = $email->getBcc();
        if (! empty($bcc)) {
            $payload['bcc'] = array_values(array_map($this->formatAddress(...), $bcc));
        }

        $replyTo = $email->getReplyTo();
        if (! empty($replyTo)) {
            $payload['replyTo'] = $this->formatAddress($replyTo[0]);
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $email->getTextBody();
        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        $attachments = $email->getAttachments();
        if (! empty($attachments)) {
            $payload['attachment'] = array_values(array_map(
                static fn ($part): array => [
                    'name' => $part->getFilename() ?: 'attachment',
                    'content' => base64_encode($part->getBody()),
                ],
                $attachments
            ));
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new TransportException(
                sprintf('Brevo API error (%d): %s', $response->status(), $response->body())
            );
        }
    }

    /**
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];
        $name = trim($address->getName());
        if ($name !== '') {
            $formatted['name'] = $name;
        }

        return $formatted;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
