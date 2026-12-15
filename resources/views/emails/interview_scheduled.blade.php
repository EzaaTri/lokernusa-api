<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Undangan Wawancara LokerNusa</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;">
          <tr>
            <td>
              <p style="margin:0;font-size:20px;font-weight:700;color:#0f172a;">
                Loker<span style="color:#2563eb;">Nusa</span>
              </p>
              <h1 style="margin:20px 0 8px;font-size:20px;font-weight:700;color:#0f172a;">
                Undangan Wawancara Kerja
              </h1>
              <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                Halo {{ $applicantName }}, selamat! Lamaran Anda untuk posisi <strong>{{ $jobTitle }}</strong> di <strong>{{ $companyName }}</strong> masuk ke tahap wawancara.
              </p>

              <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:18px;margin:0 0 20px;">
                <p style="margin:0 0 8px;font-size:13px;color:#475569;">
                  <strong>Jadwal:</strong> {{ $formattedSchedule }}
                </p>
                <p style="margin:0 0 8px;font-size:13px;color:#475569;">
                  <strong>Tipe Wawancara:</strong> {{ $interviewTypeLabel }}
                </p>
                <p style="margin:0;font-size:13px;color:#475569;">
                  <strong>Tautan atau Lokasi:</strong> {{ $interviewLocation }}
                </p>
              </div>

              @if($companyNotes)
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:16px;margin:0 0 20px;">
                  <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#1d4ed8;">
                    Catatan dari Perusahaan
                  </p>
                  <p style="margin:0;font-size:13px;line-height:1.6;color:#1e3a8a;white-space:pre-line;">{{ $companyNotes }}</p>
                </div>
              @endif

              <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                Anda juga dapat melihat detail jadwal ini kapan saja di halaman Lamaran Saya pada portal LokerNusa.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
