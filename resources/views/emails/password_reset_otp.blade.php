@extends('emails.layouts.base', [
  'accentColor' => '#533afd',
  'badgeBg' => '#eef0ff',
  'badgeText' => '#4434d4',
  'badgeLabel' => 'Keamanan Akun',
])

@section('title', 'Kode OTP Reset Kata Sandi LokerNusa')

@section('content')
  <h1 style="margin:0 0 10px;font-size:22px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
    Atur Ulang Kata Sandi Anda
  </h1>

  <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#273951;">
    Halo <strong>{{ $userName }}</strong>, kami menerima permintaan untuk mengatur ulang kata sandi akun LokerNusa Anda. Masukkan kode OTP 6 digit berikut pada halaman reset kata sandi.
  </p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 22px;">
    <tr>
      <td align="center" style="background-color:#eef0ff;border:1px solid #d5d8ff;border-radius:10px;padding:22px 16px;">
        <p style="margin:0 0 6px;font-size:11px;font-weight:600;letter-spacing:1.2px;text-transform:uppercase;color:#4434d4;">
          Kode OTP Reset Sandi
        </p>
        <p style="margin:0;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;font-size:32px;font-weight:700;letter-spacing:10px;color:#0d253d;">
          {{ $otpCode }}
        </p>
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;border:1px solid #e3e8ee;border-radius:8px;margin:0 0 20px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;line-height:1.6;color:#273951;">
        Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan maksimal <strong>5 percobaan</strong>. Setelah kata sandi berhasil diganti, semua sesi masuk di perangkat lain akan otomatis keluar.
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:12px;line-height:1.6;color:#64748d;">
    Jangan bagikan kode OTP ini kepada siapa pun. Jika Anda tidak meminta reset kata sandi, abaikan email ini karena kata sandi Anda tetap aman.
  </p>
@endsection
