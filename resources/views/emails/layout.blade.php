{{--
  Gabarit HTML transactionnel KORI CAISSE (FR, responsive ≤ 600 px).
  Types implémentés via notifications → content[] : bienvenue, vérif e-mail,
  reset mdp, invitation, ouverture/clôture caisse, démo/contact (marketing), test SMTP.
  Types prévus (status=planned dans config/kori.notifications) : reçu/facture PDF, rapports, trésorerie.
--}}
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
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Plus Jakarta Sans',-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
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
                            @yield('body')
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
