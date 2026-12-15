<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'LokerNusa')</title>
</head>
<body style="margin:0;padding:0;background-color:#f6f9fc;font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#0d253d;-webkit-font-smoothing:antialiased;">
  @php
    $accentColor = $accentColor ?? '#533afd';
    $badgeBg = $badgeBg ?? '#eef0ff';
    $badgeText = $badgeText ?? '#4434d4';
    $badgeLabel = $badgeLabel ?? 'LokerNusa';
  @endphp

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f6f9fc;padding:36px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e3e8ee;border-radius:12px;overflow:hidden;box-shadow:0 4px 16px rgba(0,55,112,0.06);">
          <tr>
            <td style="height:4px;background-color:{{ $accentColor }};font-size:0;line-height:0;">&nbsp;</td>
          </tr>

          <tr>
            <td style="padding:28px 32px 20px;border-bottom:1px solid #e3e8ee;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td align="left" valign="middle">
                    <table role="presentation" cellspacing="0" cellpadding="0">
                      <tr>
                        <td style="width:28px;height:28px;border-radius:7px;background-color:#533afd;text-align:center;vertical-align:middle;font-size:13px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">
                          LN
                        </td>
                        <td style="padding-left:10px;font-size:19px;font-weight:700;letter-spacing:-0.4px;color:#0d253d;">
                          Loker<span style="color:#533afd;">Nusa</span>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" valign="middle">
                    <span style="display:inline-block;background-color:{{ $badgeBg }};color:{{ $badgeText }};font-size:11px;font-weight:600;padding:4px 10px;border-radius:999px;">
                      {{ $badgeLabel }}
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <tr>
            <td style="padding:28px 32px;">
              @yield('content')
            </td>
          </tr>

          <tr>
            <td style="padding:20px 32px 26px;background-color:#f6f9fc;border-top:1px solid #e3e8ee;">
              <p style="margin:0 0 6px;font-size:12px;line-height:1.5;color:#64748d;">
                Email ini dikirim secara otomatis oleh sistem <strong>LokerNusa</strong>. Mohon tidak membalas langsung ke alamat ini.
              </p>
              <p style="margin:0;font-size:11px;line-height:1.5;color:#8898aa;">
                &copy; {{ date('Y') }} LokerNusa. Portal Lowongan Pekerjaan Indonesia.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
