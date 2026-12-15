<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resultado del concurso — Click 21 Noticias</title>
</head>
<body style="margin:0;padding:0;background-color:#fff8f4;color:#1d211e;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff8f4;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border:1px solid #efd8ca;">
                    <tr>
                        <td style="padding:28px 32px;border-bottom:1px solid #efd8ca;">
                            <span style="display:inline-block;padding:4px 8px;background-color:#c24708;color:#ffffff;font-weight:700;font-size:13px;letter-spacing:0.06em;">CLICK 21</span>
                            <span style="display:inline-block;margin-left:8px;color:#7a6558;font-size:12px;letter-spacing:0.08em;text-transform:uppercase;">NOTICIAS · CULTURA · CIUDAD</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 10px;color:#c24708;font-size:12px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;">RESULTADO OFICIAL</p>
                            <h1 style="margin:0 0 16px;font-family:Georgia,serif;font-size:28px;line-height:1.2;font-weight:400;color:#1d211e;">
                                ¡Felicidades, {{ $winner->participant_name }}!
                            </h1>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#4a3d35;">
                                El concurso <strong>{{ $contest->title }}</strong> cerró y confirmamos que eres la persona ganadora.
                            </p>
                            <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#7a6558;">Premio</p>
                            <p style="margin:0 0 20px;font-size:20px;line-height:1.4;color:#30231d;">{{ $contest->prize }}</p>
                            <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#7a6558;">Tu folio</p>
                            <p style="margin:0 0 24px;font-family:monospace;font-size:22px;font-weight:700;letter-spacing:0.06em;color:#c24708;">{{ $winner->ticket_code }}</p>
                            <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#7a6558;">Perfil de Facebook o Instagram registrado</p>
                            <p style="margin:0 0 24px;font-size:16px;line-height:1.5;color:#30231d;">{{ $winner->facebook_handle ?: 'No registrado' }}</p>
                            <p style="margin:0;font-size:14px;line-height:1.65;color:#4a3d35;">
                                Para reclamar el premio, presenta este folio y muestra el mismo perfil que registraste. Conserva este correo para coordinar la entrega.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px;background-color:#fff5ef;border-top:1px solid #efd8ca;font-size:12px;line-height:1.6;color:#7a6558;">
                            Usamos el correo que registraste para comunicarte el resultado. Participar en el concurso no te suscribe al boletín.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
