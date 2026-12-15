@extends('emails.layouts.base', [
  'accentColor' => '#ea2261',
  'badgeBg' => '#fff1f2',
  'badgeText' => '#be123c',
  'badgeLabel' => 'Pemberitahuan Akun',
])

@section('title', 'Pemberitahuan Penghapusan Akun LokerNusa')

@section('content')
  <h1 style="margin:0 0 10px;font-size:22px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
    Akun LokerNusa Anda Telah Dihapus
  </h1>

  <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#273951;">
    Halo <strong>{{ $userName }}</strong>, kami memberitahukan bahwa akun LokerNusa Anda telah dihapus secara permanen oleh administrator sistem. Seluruh sesi login aktif telah dihentikan dan akses ke akun ini tidak lagi tersedia.
  </p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;border:1px solid #e3e8ee;border-radius:10px;margin:0 0 20px;">
    <tr>
      <td style="padding:16px 18px;">
        <p style="margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748d;">
          Ringkasan Akun
        </p>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.6;color:#273951;">
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Email Akun</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:#0d253d;">{{ $userEmail }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Peran Akun</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:#0d253d;">{{ $roleLabel }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="color:#64748d;">Waktu Penghapusan</td>
            <td valign="top" style="font-weight:600;color:#0d253d;">{{ $deletedAt }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if($deletionReason)
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fff1f2;border:1px solid #fecdd3;border-radius:10px;margin:0 0 20px;">
      <tr>
        <td style="padding:16px 18px;">
          <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#be123c;">
            Alasan Penghapusan dari Administrator
          </p>
          <p style="margin:0;font-size:13px;line-height:1.6;color:#881337;white-space:pre-line;">{{ $deletionReason }}</p>
        </td>
      </tr>
    </table>
  @endif

  <p style="margin:0;font-size:12px;line-height:1.6;color:#64748d;">
    Jika Anda merasa penghapusan ini merupakan kekeliruan atau membutuhkan informasi lebih lanjut, silakan hubungi tim pengelola LokerNusa.
  </p>
@endsection
