<?php
$base_url = $base_url ?? '/';
$verified = $verified ?? false;
$pending = $pending ?? false;
$token = $token ?? '';
$message = $message ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= $verified ? 'Adresse confirmée' : 'Lien de confirmation invalide' ?> — ElectroBoutique</title>
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a>
        <h1><?= $verified ? 'Adresse e-mail confirmée' : ($pending ? 'Confirmer votre adresse e-mail' : 'Confirmation impossible') ?></h1>
        <p class="<?= ($verified || $pending) ? 'form-notice' : 'form-error' ?>" role="<?= ($verified || $pending) ? 'status' : 'alert' ?>"><?= htmlspecialchars($message, ENT_QUOTES) ?></p>
        <?php if ($pending): ?>
            <form class="auth-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>verifier-email" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES) ?>">
                <input type="hidden" name="jeton" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
                <button class="auth-submit" type="submit">Confirmer mon adresse e-mail</button>
            </form>
        <?php endif; ?>
        <p class="auth-links"><a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion">Aller à la connexion</a></p>
    </main>
</body>
</html>
