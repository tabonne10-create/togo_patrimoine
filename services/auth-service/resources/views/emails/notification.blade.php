<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
</head>
<body style="font-family: Arial, sans-serif; font-size: 14px; color: #1f2937; max-width: 600px;">
    <div style="border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 16px;">
        <strong style="color: #0f766e; letter-spacing: 1px;">TOGOPATRIM</strong>
        <div style="font-size: 12px; color: #6b7280;">Gestion du patrimoine public — notification automatique</div>
    </div>

    <h2 style="font-size: 16px; margin: 0 0 8px 0;">{{ $title }}</h2>

    @if($body)
        <p style="margin: 0 0 16px 0;">{{ $body }}</p>
    @endif

    @if($url)
        <p style="margin: 0 0 16px 0;">
            <a href="{{ $url }}" style="background: #0f766e; color: #ffffff; padding: 8px 16px;
               text-decoration: none; border-radius: 4px; display: inline-block;">Voir dans TogoPatrim</a>
        </p>
        <p style="font-size: 12px; color: #6b7280; word-break: break-all;">{{ $url }}</p>
    @endif

    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0 10px 0;">
    <p style="font-size: 11px; color: #9ca3af;">
        Cet email a été envoyé automatiquement par TogoPatrim. Ne pas y répondre.
    </p>
</body>
</html>
