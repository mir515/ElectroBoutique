<?php
$page_title = $page_title ?? 'Créer un compte';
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
    <main class="auth-card">
        <a class="auth-brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a>
        <h1>Votre espace boutique</h1>
        <p class="page-intro">Créez votre compte pour accéder aux outils de gestion ElectroBoutique.</p>

        <?php if ($notice !== ''): ?>
            <p class="form-notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES) ?></p>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>inscription" method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">

            <div class="form-field">
                <label for="prenom">Prénom</label>
                <input id="prenom" type="text" name="prenom" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($values['prenom'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['prenom'])): ?><small class="field-error" role="alert"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="nom">Nom</label>
                <input id="nom" type="text" name="nom" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($values['nom'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['nom'])): ?><small class="field-error" role="alert"><?= htmlspecialchars($errors['nom'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="adresse_email">Adresse e-mail</label>
                <input id="adresse_email" type="email" name="adresse_email" autocomplete="email" maxlength="254" required value="<?= htmlspecialchars($values['adresse_email'] ?? '', ENT_QUOTES) ?>">
                <?php if (isset($errors['adresse_email'])): ?><small class="field-error" role="alert"><?= htmlspecialchars($errors['adresse_email'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" type="password" name="mot_de_passe" autocomplete="new-password" minlength="12" required>
                <small class="field-help">12 caractères minimum.</small>
                <?php if (isset($errors['mot_de_passe'])): ?><small class="field-error" role="alert"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <div class="form-field">
                <label for="mot_de_passe_confirmation">Confirmer le mot de passe</label>
                <input id="mot_de_passe_confirmation" type="password" name="mot_de_passe_confirmation" autocomplete="new-password" minlength="12" required>
                <?php if (isset($errors['mot_de_passe_confirmation'])): ?><small class="field-error" role="alert"><?= htmlspecialchars($errors['mot_de_passe_confirmation'], ENT_QUOTES) ?></small><?php endif; ?>
            </div>

            <button class="auth-submit" type="submit">Créer mon compte</button>
        </form>

        <p class="auth-links">Vous avez déjà un compte ? <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion">Se connecter</a></p>
    </main>
</body>
</html>
