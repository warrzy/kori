@php
    $tone = $content['tone'] ?? 'default';
    $accent = ['warning' => '#b45309', 'danger' => '#b91c1c', 'success' => '#047857', 'info' => '#0369a1'][$tone] ?? '#0f766e';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <div style="display:none;max-height:0;overflow:hidden;">{{ $content['intro'][0] ?? '' }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td style="padding:0 4px 16px;">
                            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                                <td style="background:#0f766e;border-radius:8px;width:36px;height:36px;text-align:center;color:#ffffff;font-weight:700;font-size:18px;">K</td>
                                <td style="padding-left:10px;font-size:20px;font-weight:700;color:#115e59;">{{ $appName }}</td>
                            </tr></table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-radius:16px;border-top:4px solid {{ $accent }};padding:28px 24px;">
                            <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#0f172a;">{{ $content['title'] }}</h1>
                            @foreach ($content['intro'] as $line)
                                <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">{{ $line }}</p>
                            @endforeach

                            @if (! empty($content['rows']))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;border:1px solid #e2e8f0;border-radius:10px;border-collapse:separate;">
                                    @foreach ($content['rows'] as $label => $value)
                                        <tr>
                                            <td style="padding:10px 12px;font-size:14px;color:#64748b;border-bottom:1px solid #f1f5f9;">{{ $label }}</td>
                                            <td style="padding:10px 12px;font-size:14px;color:#0f172a;font-weight:600;text-align:right;border-bottom:1px solid #f1f5f9;white-space:nowrap;">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if (! empty($content['action']))
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;">
                                    <tr>
                                        <td style="background:{{ $accent }};border-radius:10px;">
                                            <a href="{{ $content['action']['url'] }}" style="display:inline-block;padding:13px 22px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $content['action']['label'] }}</a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @foreach ($content['outro'] ?? [] as $line)
                                <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#64748b;">{{ $line }}</p>
                            @endforeach

                            @if (! empty($content['action']))
                                <p style="margin:20px 0 0;font-size:12px;line-height:1.5;color:#94a3b8;word-break:break-all;">
                                    Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br>{{ $content['action']['url'] }}
                                </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 8px;text-align:center;font-size:12px;line-height:1.6;color:#94a3b8;">
                            {{ $appName }} — gestion de caisse conforme SYSCOHADA · Espace OHADA<br>
                            E-mail transactionnel envoyé automatiquement, merci de ne pas y répondre.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
