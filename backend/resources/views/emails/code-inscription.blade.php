<!doctype html>
<html lang="fr">
<body style="margin:0;padding:24px;background:#FAF8F3;font-family:Arial,Helvetica,sans-serif;color:#1C2420;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #B8DFC7;border-radius:16px;">
    <tr>
      <td style="padding:28px 24px;">
        <h1 style="margin:0 0 16px;color:#1F5C4C;font-size:26px;">BiKiS</h1>
        <p style="margin:0 0 12px;font-size:15px;">Bonjour {{ $nom }},</p>
        <p style="margin:0 0 20px;font-size:15px;line-height:1.5;">Voici votre code pour confirmer votre adresse email et terminer votre inscription :</p>
        <p style="margin:0 0 20px;padding:16px;border-radius:12px;background:#D9E9E1;color:#1F5C4C;font-size:32px;font-weight:bold;letter-spacing:8px;text-align:center;">{{ $code }}</p>
        <p style="margin:0 0 8px;font-size:13px;color:#6B7570;">Ce code est valable {{ $minutes }} minutes.</p>
        <p style="margin:0;font-size:13px;color:#6B7570;">Vous n’avez rien demandé ? Ignorez simplement cet email : aucun compte ne sera créé.</p>
      </td>
    </tr>
  </table>
</body>
</html>
