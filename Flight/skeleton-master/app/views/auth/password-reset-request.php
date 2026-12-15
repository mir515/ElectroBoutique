<?php
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$email = $email ?? '';
$notice = $notice ?? '';
$success = $success ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>css/app.css">
    <title>Mot de passe oublié — ElectroBoutique</title>
</head>
<body class="auth-page">
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <section class="auth-card" aria-labelledby="reset-request-title">
            <p class="eyebrow">Récupération du compte</p>
            <h1 id="reset-request-title">Mot de passe oublié ?</h1>
            <p class="page-intro">Saisissez l’adresse e-mail associée à votre compte. Si elle correspond à un compte actif, un lien de réinitialisation sera envoyé.</p>
            <?php if ($notice !== ''): ?>
                <p class="<?= $success ? 'form-notice' : 'form-error' ?>" role="<?= $success ? 'status' : 'alert' ?>"><?= htmlspecialchars($notice, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>
            <form action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>mot-de-passe-oublie" method="post" class="auth-form" data-offline-form>
                <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p>
                <button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <div class="form-field">
                    <label for="adresse_email">Adresse e-mail</label>
                    <input id="adresse_email" name="adresse_email" type="email" autocomplete="email" maxlength="254" required value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                </div>
                <button class="auth-submit" type="submit">Envoyer le lien</button>
            </form>
            <p class="auth-links"><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Retour à la connexion</a></p>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
