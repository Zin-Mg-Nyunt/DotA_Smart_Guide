<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>{{ __('mail.verify.heading') }}</title>
</head>
{{-- Inline styles and tables only: mail clients ignore most CSS. --}}
<body style="margin:0; padding:0; background-color:#0b0e14; font-family:-apple-system, 'Segoe UI', Roboto, 'Noto Sans Myanmar', Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0b0e14;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px; background-color:#0e121a; border:1px solid #262d3b; border-radius:8px;">
                    <tr>
                        <td style="padding:32px 28px; color:#e7e9ee; font-size:15px; line-height:1.8;">
                            <p style="margin:0 0 24px; color:#d4a84b; font-size:13px; font-weight:bold; letter-spacing:2px; text-transform:uppercase;">{{ config('app.name') }}</p>
                            <h1 style="margin:0 0 16px; font-size:22px; line-height:1.5;">{{ __('mail.verify.heading') }}</h1>
                            <p style="margin:0 0 24px;">{{ __('mail.verify.intro', ['app' => config('app.name')]) }}</p>
                            <p style="margin:0 0 24px;">
                                <a href="{{ $url }}" style="display:inline-block; padding:12px 24px; background-color:#d4a84b; color:#0b0e14; font-weight:bold; text-decoration:none; border-radius:6px;">{{ __('mail.verify.action') }}</a>
                            </p>
                            <p style="margin:0 0 24px; color:#9aa3b5; font-size:13px;">{{ __('mail.verify.expire', ['count' => $expiresInMinutes]) }}</p>
                            <p style="margin:0; padding-top:20px; border-top:1px solid #262d3b; color:#9aa3b5; font-size:12px;">{{ __('mail.verify.fallback') }}</p>
                            <p style="margin:4px 0 16px; font-size:12px; word-break:break-all;"><a href="{{ $url }}" style="color:#d4a84b;">{{ $url }}</a></p>
                            <p style="margin:0; color:#9aa3b5; font-size:12px;">{{ __('mail.verify.ignore') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
