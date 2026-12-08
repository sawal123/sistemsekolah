<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#f8fafc;padding:24px 12px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1e293b;padding:20px 28px;">
                            <p style="margin:0;font-size:12px;letter-spacing:0.06em;text-transform:uppercase;color:#94a3b8;font-weight:700;">Notifikasi Resmi</p>
                            <h1 style="margin:4px 0 0;font-size:18px;color:#ffffff;font-weight:700;">{{ $schoolName }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:14px;color:#334155;">Yth. <strong>{{ $recipientName }}</strong>,</p>
                            <div style="font-size:14px;line-height:1.65;color:#1e293b;white-space:pre-line;">{{ $bodyText }}</div>

                            @if($actionLabel && $actionUrl)
                                <div style="margin-top:24px;">
                                    <a href="{{ $actionUrl }}" target="_blank" rel="noopener noreferrer"
                                       style="display:inline-block;padding:11px 20px;background-color:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:700;">
                                        {{ $actionLabel }}
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                            <p style="margin:0;font-size:11px;color:#64748b;line-height:1.5;">
                                Pesan ini dikirim secara otomatis oleh {{ $schoolName }}. Mohon tidak membalas langsung ke alamat email ini apabila tidak diperlukan.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
