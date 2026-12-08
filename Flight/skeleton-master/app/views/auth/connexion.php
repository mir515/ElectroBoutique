<?php
$page_title = $page_title ?? 'Connexion';
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$values = $values ?? [];
$errors = $errors ?? [];
$notice = $notice ?? '';
$csp_nonce = $csp_nonce ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES) ?> — ElectroBoutique</title>
</head>
<body class="auth-page">
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <section class="auth-card">
        <p class="eyebrow">Espace sécurisé</p>
        <h1>Content de vous revoir</h1>
        <p class="page-intro">Connectez-vous à votre espace de gestion de la boutique.</p>

        <?php if ($notice !== ''): ?>
            <p class="form-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($notice, ENT_QUOTES) ?></p>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion" method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">

            <div class="form-field">
                <label for="adresse_email">Adresse e-mail</label>
                <input id="adresse_email" aria-invalid="<?= isset($errors['adresse_email']) ? 'true' : 'false' ?>"<?= isset($errors['adresse_email']) ? " aria-describedby=\"adresse_email-error\"" : "" ?> type="email" name="adresse_email" autocomplete="username" maxlength="254" required value="<?= htmlspecialchars($values['adresse_email'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['adresse_email'])): ?><small id="adresse_email-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse_email'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>"<?= isset($errors['mot_de_passe']) ? " aria-describedby=\"mot_de_passe-error\"" : "" ?> type="password" name="mot_de_passe" autocomplete="current-password" required>
                <?php if (isset($errors['mot_de_passe'])): ?><small id="mot_de_passe-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <button class="auth-submit" type="submit">Se connecter</button>
        </form>

        <p class="auth-links">Vous n’avez pas encore de compte ? <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>inscription">Créer un compte</a></p>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
