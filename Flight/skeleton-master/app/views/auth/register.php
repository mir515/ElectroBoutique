<?php
$page_title = $page_title ?? 'Créer un compte';
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$values = $values ?? [];
$errors = $errors ?? [];
$notice = $notice ?? '';
$return_to = $return_to ?? '';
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
        <p class="eyebrow">Créer un accès</p>
        <h1>Votre espace boutique</h1>
        <p class="page-intro">Créez votre compte pour accéder aux outils de gestion ElectroBoutique.</p>

        <?php if ($notice !== ''): ?>
            <p class="form-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($notice, ENT_QUOTES) ?></p>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>inscription" method="post" class="auth-form" data-offline-form>
            <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p>
            <button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($return_to, ENT_QUOTES) ?>">

            <div class="form-field">
                <label for="prenom">Prénom</label>
                <input id="prenom" aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>"<?= isset($errors['prenom']) ? " aria-describedby=\"prenom-error\"" : "" ?> type="text" name="prenom" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($values['prenom'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['prenom'])): ?><small id="prenom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['prenom'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="nom">Nom</label>
                <input id="nom" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"<?= isset($errors['nom']) ? " aria-describedby=\"nom-error\"" : "" ?> type="text" name="nom" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($values['nom'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['nom'])): ?><small id="nom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['nom'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="adresse_email">Adresse e-mail</label>
                <input id="adresse_email" aria-invalid="<?= isset($errors['adresse_email']) ? 'true' : 'false' ?>"<?= isset($errors['adresse_email']) ? " aria-describedby=\"adresse_email-error\"" : "" ?> type="email" name="adresse_email" autocomplete="email" maxlength="254" required value="<?= htmlspecialchars($values['adresse_email'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['adresse_email'])): ?><small id="adresse_email-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse_email'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>"<?= isset($errors['mot_de_passe']) ? " aria-describedby=\"mot_de_passe-error\"" : "" ?> type="password" name="mot_de_passe" autocomplete="new-password" minlength="12" required>
                <small class="field-help">12 caractères minimum.</small>
                <?php if (isset($errors['mot_de_passe'])): ?><small id="mot_de_passe-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe_confirmation">Confirmer le mot de passe</label>
                <input id="mot_de_passe_confirmation" aria-invalid="<?= isset($errors['mot_de_passe_confirmation']) ? 'true' : 'false' ?>"<?= isset($errors['mot_de_passe_confirmation']) ? " aria-describedby=\"mot_de_passe_confirmation-error\"" : "" ?> type="password" name="mot_de_passe_confirmation" autocomplete="new-password" minlength="12" required>
                <?php if (isset($errors['mot_de_passe_confirmation'])): ?><small id="mot_de_passe_confirmation-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['mot_de_passe_confirmation'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <button class="auth-submit" type="submit">Créer mon compte</button>
        </form>

        <p class="auth-links">Vous avez déjà un compte ? <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion<?= $return_to !== '' ? '?' . htmlspecialchars(http_build_query(['retour' => $return_to]), ENT_QUOTES) : '' ?>">Se connecter</a></p>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
