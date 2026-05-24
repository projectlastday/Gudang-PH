<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0; padding:0; background:#f8fafc; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="width:100%; background:#f8fafc; margin:0; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="width:100%; max-width:560px; background:#ffffff; border-radius:18px; overflow:hidden; border:1px solid #e5e7eb; box-shadow:0 10px 30px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="padding:28px 24px 10px; text-align:center;">
                            <h1 style="margin:0; font-size:22px; line-height:1.35; color:#111827; word-break:break-word;">{{ $subject }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 24px 0; font-size:15px; line-height:1.7; color:#475569; text-align:center; word-break:break-word; overflow-wrap:anywhere;">
                            <p style="margin:0;">{{ $messageText }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:24px 24px 12px;">
                            <div style="display:inline-block; max-width:100%; box-sizing:border-box; padding:16px 24px; border-radius:16px; background:#fff7ed; border:1px solid #fed7aa; color:#c2410c; font-size:32px; line-height:1.2; font-weight:800; letter-spacing:8px; text-align:center; word-break:break-all; overflow-wrap:anywhere;">
                                {{ $otp }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:4px 24px 28px; font-size:14px; line-height:1.6; color:#64748b; text-align:center; word-break:break-word; overflow-wrap:anywhere;">
                            <p style="margin:0;">Kode ini berlaku selama 10 menit.</p>
                            <p style="margin:10px 0 0;">Jika Anda tidak meminta kode ini, abaikan email ini.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
