@extends('emails.layouts.base', [
  'accentColor' => $isVerified ? '#059669' : '#d97706',
  'badgeBg' => $isVerified ? '#ecfdf5' : '#fffbeb',
  'badgeText' => $isVerified ? '#047857' : '#b45309',
  'badgeLabel' => $isVerified ? 'Verifikasi Disetujui' : 'Verifikasi Ditinjau Ulang',
])

@section('title', $isVerified ? 'Perusahaan Terverifikasi - LokerNusa' : 'Status Verifikasi Perusahaan - LokerNusa')

@section('content')
  <h1 style="margin:0 0 10px;font-size:22px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
    {{ $isVerified ? 'Selamat, Perusahaan Anda Terverifikasi' : 'Status Verifikasi Perusahaan Dibatalkan' }}
  </h1>

  <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#273951;">
    @if($isVerified)
      Halo <strong>{{ $recipientName }}</strong>, tim Admin LokerNusa telah menyetujui verifikasi untuk <strong>{{ $companyName }}</strong>. Kini Anda dapat memasang lowongan kerja baru, menayangkan lowongan ke publik, serta mengelola pelamar melalui dasbor perusahaan.
    @else
      Halo <strong>{{ $recipientName }}</strong>, status verifikasi untuk <strong>{{ $companyName }}</strong> sementara dibatalkan oleh Admin LokerNusa. Silakan periksa kembali profil perusahaan serta dokumen legalitas Anda sebelum mengajukan peninjauan ulang.
    @endif
  </p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;border:1px solid #e3e8ee;border-radius:10px;margin:0 0 20px;">
    <tr>
      <td style="padding:16px 18px;">
        <p style="margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748d;">
          Ringkasan Status
        </p>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.6;color:#273951;">
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Perusahaan</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:#0d253d;">{{ $companyName }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Status Saat Ini</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:{{ $isVerified ? '#047857' : '#b45309' }};">
              {{ $isVerified ? 'Terverifikasi' : 'Belum Terverifikasi' }}
            </td>
          </tr>
          <tr>
            <td width="135" valign="top" style="color:#64748d;">Waktu Pembaruan</td>
            <td valign="top" style="font-weight:600;color:#0d253d;">{{ $updatedAt }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:12px;line-height:1.6;color:#64748d;">
    Masuk ke dasbor perusahaan LokerNusa untuk melihat status terbaru dan mengelola profil maupun lowongan Anda.
  </p>
@endsection
