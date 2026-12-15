<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kode OTP Reset Kata Sandi LokerNusa</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;">
          <tr>
            <td>
              <p style="margin:0;font-size:20px;font-weight:700;color:#0f172a;">
                Loker<span style="color:#2563eb;">Nusa</span>
              </p>
              <h1 style="margin:20px 0 8px;font-size:20px;font-weight:700;color:#0f172a;">
                Reset Kata Sandi Akun Anda
              </h1>
              <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                Halo {{ $userName }}, kami menerima permintaan untuk mengatur ulang kata sandi akun LokerNusa Anda. Gunakan kode OTP 6 digit berikut pada halaman reset kata sandi.
              </p>
              <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px;text-align:center;margin:0 0 20px;">
                <span style="font-size:32px;font-weight:700;letter-spacing:8px;color:#1d4ed8;">
                  {{ $otpCode }}
                </span>
              </div>
              <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#475569;">
                Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan hanya dapat dicoba maksimal 5 kali.
              </p>
              <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                Jangan bagikan kode OTP ini kepada siapa pun. Jika Anda tidak meminta reset kata sandi, abaikan email ini karena kata sandi Anda tetap aman.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
