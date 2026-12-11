<?php
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$token = $token ?? '';
$errors = $errors ?? [];
$notice = $notice ?? '';
$valid = $valid ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>css/app.css">
    <title>Nouveau mot de passe — ElectroBoutique</title>
</head>
<body class="auth-page">
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <section class="auth-card" aria-labelledby="reset-password-title">
            <p class="eyebrow">Récupération du compte</p>
            <h1 id="reset-password-title">Choisir un nouveau mot de passe</h1>
            <?php if ($notice !== ''): ?><p class="form-error" role="alert"><?= htmlspecialchars($notice, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($valid): ?>
                <p class="page-intro">Choisissez un mot de passe d’au moins 12 caractères.</p>
                <form action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>reinitialiser-mot-de-passe" method="post" class="auth-form" data-offline-form>
                    <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p>
                    <button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <div class="form-field">
                        <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                        <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="12" required aria-invalid="<?= isset($errors['nouveau_mot_de_passe']) ? 'true' : 'false' ?>"<?= isset($errors['nouveau_mot_de_passe']) ? ' aria-describedby="nouveau_mot_de_passe-error"' : '' ?>>
                        <?php if (isset($errors['nouveau_mot_de_passe'])): ?><small id="nouveau_mot_de_passe-error" class="field-error" role="alert"><?= htmlspecialchars($errors['nouveau_mot_de_passe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
                        <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="12" required aria-invalid="<?= isset($errors['confirmation_mot_de_passe']) ? 'true' : 'false' ?>"<?= isset($errors['confirmation_mot_de_passe']) ? ' aria-describedby="confirmation_mot_de_passe-error"' : '' ?>>
                        <?php if (isset($errors['confirmation_mot_de_passe'])): ?><small id="confirmation_mot_de_passe-error" class="field-error" role="alert"><?= htmlspecialchars($errors['confirmation_mot_de_passe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small><?php endif; ?>
                    </div>
                    <button class="auth-submit" type="submit">Enregistrer le nouveau mot de passe</button>
                </form>
            <?php else: ?>
                <p class="page-intro">Demandez un nouveau lien pour continuer.</p>
                <a class="button" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>mot-de-passe-oublie">Demander un nouveau lien</a>
            <?php endif; ?>
            <p class="auth-links"><a href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>connexion">Retour à la connexion</a></p>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
