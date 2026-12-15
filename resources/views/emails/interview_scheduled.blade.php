@extends('emails.layouts.base', [
  'accentColor' => '#533afd',
  'badgeBg' => '#eef0ff',
  'badgeText' => '#4434d4',
  'badgeLabel' => 'Undangan Wawancara',
])

@section('title', 'Undangan Wawancara Kerja LokerNusa')

@section('content')
  @php
    $isUrl = is_string($interviewLocation) && preg_match('/^https?:\/\//i', trim($interviewLocation));
  @endphp

  <h1 style="margin:0 0 10px;font-size:22px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
    Undangan Wawancara Kerja
  </h1>

  <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#273951;">
    Halo <strong>{{ $applicantName }}</strong>, selamat! Lamaran Anda untuk posisi <strong>{{ $jobTitle }}</strong> di <strong>{{ $companyName }}</strong> telah masuk ke tahap wawancara.
  </p>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;border:1px solid #e3e8ee;border-radius:10px;margin:0 0 20px;">
    <tr>
      <td style="padding:18px 20px;">
        <p style="margin:0 0 12px;font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:#64748d;">
          Detail Jadwal Wawancara
        </p>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.6;color:#273951;">
          <tr>
            <td width="135" valign="top" style="padding:0 0 8px;color:#64748d;">Waktu</td>
            <td valign="top" style="padding:0 0 8px;font-weight:600;color:#0d253d;">{{ $formattedSchedule }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="padding:0 0 8px;color:#64748d;">Format</td>
            <td valign="top" style="padding:0 0 8px;font-weight:600;color:#0d253d;">{{ $interviewTypeLabel }}</td>
          </tr>
          <tr>
            <td width="135" valign="top" style="color:#64748d;">Tautan / Lokasi</td>
            <td valign="top" style="font-weight:600;color:#0d253d;word-break:break-word;">{{ $interviewLocation }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if($isUrl)
    <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 22px;">
      <tr>
        <td align="center" style="border-radius:999px;background-color:#533afd;">
          <a href="{{ trim($interviewLocation) }}" target="_blank" rel="noreferrer" style="display:inline-block;padding:11px 22px;font-size:13px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:999px;">
            Buka Tautan Wawancara
          </a>
        </td>
      </tr>
    </table>
  @endif

  @if($companyNotes)
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#eef0ff;border:1px solid #d5d8ff;border-radius:10px;margin:0 0 20px;">
      <tr>
        <td style="padding:16px 18px;">
          <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#4434d4;">
            Catatan dari Perusahaan
          </p>
          <p style="margin:0;font-size:13px;line-height:1.6;color:#273951;white-space:pre-line;">{{ $companyNotes }}</p>
        </td>
      </tr>
    </table>
  @endif

  <p style="margin:0;font-size:12px;line-height:1.6;color:#64748d;">
    Anda juga dapat meninjau rincian jadwal ini kapan saja di halaman Lamaran Saya pada portal LokerNusa. Semoga sukses dalam proses wawancara Anda.
  </p>
@endsection
