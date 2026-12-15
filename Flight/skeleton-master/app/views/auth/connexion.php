<?php
$page_title = $page_title ?? 'Connexion';
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$values = $values ?? [];
$errors = $errors ?? [];
$notice = $notice ?? '';
$return_to = $return_to ?? '';
$demo_credentials = $demo_credentials ?? false;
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

        <form action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion" method="post" class="auth-form" data-offline-form>
            <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p>
            <button class="button secondary" type="button" data-offline-retry hidden>Réessayer la connexion</button>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">

            <input type="hidden" name="return_to" value="<?= htmlspecialchars($return_to, ENT_QUOTES) ?>">

            <div class="form-field">
                <label for="identifiant">Adresse e-mail ou identifiant</label>
                <input id="identifiant" aria-invalid="<?= isset($errors['identifiant']) ? 'true' : 'false' ?>"<?= isset($errors['identifiant']) ? " aria-describedby=\"identifiant-error\"" : "" ?> type="text" name="identifiant" autocomplete="username" maxlength="254" required value="<?= htmlspecialchars($values['identifiant'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['identifiant'])): ?><small id="identifiant-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['identifiant'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>"<?= isset($errors['mot_de_passe']) ? " aria-describedby=\"mot_de_passe-error\"" : "" ?> type="password" name="mot_de_passe" autocomplete="current-password" required>
                <?php if (isset($errors['mot_de_passe'])): ?><small id="mot_de_passe-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <button class="auth-submit" type="submit">Se connecter</button>
        </form>

        <p class="auth-links"><a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>mot-de-passe-oublie">Mot de passe oublié ?</a></p>

        <?php if ($demo_credentials): ?>
            <aside class="demo-access" aria-label="Accès de démonstration pour l’enseignant">
                <strong>Comptes de test</strong>
                <span>Administrateur — identifiant : <code>admin</code> · mot de passe : <code>admin</code></span>
                <span>Gestionnaire — identifiant : <code>gestionnaire</code> · mot de passe : <code>Gestionnaire123!</code></span>
                <small>Ces comptes sont réservés aux essais locaux. L’aperçu n’est affiché qu’en mode debug.</small>
            </aside>
        <?php endif; ?>

        <p class="auth-links">Vous n’avez pas encore de compte ? <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>inscription<?= $return_to !== '' ? '?' . htmlspecialchars(http_build_query(['retour' => $return_to]), ENT_QUOTES) : '' ?>">Créer un compte</a></p>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
