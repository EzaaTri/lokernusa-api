@extends('emails.layouts.base', [
  'accentColor' => $isAccepted ? '#059669' : '#ea2261',
  'badgeBg' => $isAccepted ? '#ecfdf5' : '#fff1f2',
  'badgeText' => $isAccepted ? '#047857' : '#be123c',
  'badgeLabel' => $isAccepted ? 'Lamaran Diterima' : 'Hasil Seleksi',
])

@section('title', $isAccepted ? 'Lamaran Diterima - LokerNusa' : 'Pembaruan Hasil Lamaran - LokerNusa')

@section('content')
  <h1 style="margin:0 0 10px;font-size:22px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
    {{ $isAccepted ? 'Selamat, Lamaran Anda Diterima' : 'Pembaruan Status Lamaran Kerja' }}
  </h1>

  <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#273951;">
    @if($isAccepted)
      Halo <strong>{{ $applicantName }}</strong>, kabar baik! Lamaran Anda untuk posisi <strong>{{ $jobTitle }}</strong> di <strong>{{ $companyName }}</strong> telah diterima. Tim rekrutmen akan segera menghubungi Anda untuk langkah selanjutnya.
    @else
      Halo <strong>{{ $applicantName }}</strong>, terima kasih telah melamar posisi <strong>{{ $jobTitle }}</strong> di <strong>{{ $companyName }}</strong>. Setelah proses peninjauan, saat ini lamaran Anda belum dapat dilanjutkan ke tahap berikutnya.
    @endif
  </p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;border:1px solid #e3e8ee;border-radius:10px;margin:0 0 20px;">
    <tr>
      <td style="padding:16px 18px;">
        <p style="margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748d;">
          Ringkasan Lamaran
        </p>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.6;color:#273951;">
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Posisi</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:#0d253d;">{{ $jobTitle }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Perusahaan</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:#0d253d;">{{ $companyName }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="padding:0 0 6px;color:#64748d;">Status</td>
            <td valign="top" style="padding:0 0 6px;font-weight:600;color:{{ $isAccepted ? '#047857' : '#be123c' }};">
              {{ $isAccepted ? 'Diterima' : 'Belum Sesuai' }}
            </td>
          </tr>
          @if($updatedAt)
            <tr>
              <td width="135" valign="top" style="color:#64748d;">Diperbarui</td>
              <td valign="top" style="font-weight:600;color:#0d253d;">{{ $updatedAt }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>

  @if($companyNotes)
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:{{ $isAccepted ? '#ecfdf5' : '#f6f9fc' }};border:1px solid {{ $isAccepted ? '#a7f3d0' : '#e3e8ee' }};border-radius:10px;margin:0 0 20px;">
      <tr>
        <td style="padding:16px 18px;">
          <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:{{ $isAccepted ? '#047857' : '#0d253d' }};">
            Catatan dari Perusahaan
          </p>
          <p style="margin:0;font-size:13px;line-height:1.6;color:#273951;white-space:pre-line;">{{ $companyNotes }}</p>
        </td>
      </tr>
    </table>
  @endif

  <p style="margin:0;font-size:12px;line-height:1.6;color:#64748d;">
    @if($isAccepted)
      Anda dapat meninjau detail lamaran kapan saja melalui halaman Lamaran Saya di LokerNusa.
    @else
      Tetap semangat dan jelajahi lowongan relevan lainnya di portal LokerNusa.
    @endif
  </p>
@endsection
