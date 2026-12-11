<?php
$h = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$account = $account ?? [];
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$csp_nonce = $csp_nonce ?? '';
$profile_notice = $profile_notice ?? '';
$password_notice = $password_notice ?? '';
$profile_errors = $profile_errors ?? [];
$password_errors = $password_errors ?? [];
$values = $values ?? [];
$profile_form_token = $profile_form_token ?? '';
$password_form_token = $password_form_token ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css">
    <title>Mon profil — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>

    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>">Accueil</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page">Mon profil</span></nav>
        <section class="panel profile-settings">
            <p class="eyebrow">Compte</p>
            <h1>Mon profil</h1>
            <p class="muted">Modifiez vos informations personnelles et sécurisez votre compte.</p>

            <?php if ($profile_notice !== ''): ?>
                <p class="form-notice" role="status"><?= $h($profile_notice) ?></p>
            <?php endif; ?>

            <?php if (!($email_verified ?? false)): ?>
                <p class="form-notice" role="status">Votre adresse e-mail n’est pas encore vérifiée. Les commandes et les autres fonctions privées resteront inaccessibles jusque-là.</p>
            <?php elseif (($pending_email ?? '') !== ''): ?>
                <p class="form-notice" role="status">Nouvelle adresse en attente de confirmation : <?= $h($pending_email) ?>. Votre adresse actuelle reste utilisée jusqu’à sa vérification.</p>
            <?php endif; ?>
            <?php if (!($email_verified ?? false) || ($pending_email ?? '') !== ''): ?>
                <form method="post" action="<?= $h($base_url) ?>profil/renvoyer-verification">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                    <button class="button button-secondary" type="submit">Renvoyer le lien de vérification</button>
                </form>
            <?php endif; ?>

                <section class="profile-section profile-section-card" aria-labelledby="personal-title">
                    <h2 id="personal-title">Informations personnelles</h2>
                    <?php if ($profile_errors): ?><p class="field-error" role="alert">Corrigez les champs signalés.</p><?php endif; ?>
                    <form class="record-form" method="post" action="<?= $h($base_url) ?>profil" data-profile-form>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                        <input type="hidden" name="form_token" value="<?= $h($profile_form_token) ?>">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="prenom">Prénom</label>
                                <input id="prenom" name="prenom" autocomplete="given-name" maxlength="100" required value="<?= $h($values['prenom'] ?? '') ?>">
                                <?php if (isset($profile_errors['prenom'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['prenom']) ?></small><?php endif; ?>
                            </div>
                            <div class="form-field">
                                <label for="nom">Nom</label>
                                <input id="nom" name="nom" autocomplete="family-name" maxlength="100" required value="<?= $h($values['nom'] ?? '') ?>">
                                <?php if (isset($profile_errors['nom'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['nom']) ?></small><?php endif; ?>
                            </div>
                            <div class="form-field form-field-wide">
                                <label for="adresse_email">Adresse e-mail</label>
                                <input id="adresse_email" name="adresse_email" type="email" autocomplete="email" maxlength="254" required value="<?= $h($values['adresse_email'] ?? '') ?>">
                                <?php if (isset($profile_errors['adresse_email'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['adresse_email']) ?></small><?php endif; ?>
                            </div>
                        </div>
                        <dl class="detail-list profile-readonly">
                            <dt>Rôle</dt><dd><?= $h($account['role']) ?></dd>
                            <dt>Membre depuis</dt><dd><?= $h($account['date_creation']) ?></dd>
                        </dl>
                        <button class="button" type="submit">Enregistrer mes informations</button>
                    </form>
                </section>

                <section class="profile-section profile-section-card danger-zone-card" id="mot-de-passe" aria-labelledby="password-title">
                    <h2 id="password-title">Changer le mot de passe</h2>
                    <p class="muted">Le nouveau mot de passe doit contenir au moins 12 caractères.</p>
                    <?php if ($password_notice !== ''): ?><p class="form-notice" role="status"><?= $h($password_notice) ?></p><?php endif; ?>
                    <?php if ($password_errors): ?><p class="field-error" role="alert">Le mot de passe n’a pas été modifié. Vérifiez les champs signalés.</p><?php endif; ?>
                    <form class="record-form" method="post" action="<?= $h($base_url) ?>profil/mot-de-passe" data-profile-form>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                        <input type="hidden" name="form_token" value="<?= $h($password_form_token) ?>">
                        <div class="form-field">
                            <label for="ancien_mot_de_passe">Mot de passe actuel</label>
                            <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password" autocomplete="current-password" required>
                            <?php if (isset($password_errors['ancien_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['ancien_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                            <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="12" maxlength="4096" required>
                            <?php if (isset($password_errors['nouveau_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['nouveau_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
                            <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="12" maxlength="4096" required>
                            <?php if (isset($password_errors['confirmation_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['confirmation_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <button class="button" type="submit">Changer le mot de passe</button>
                    </form>
                </section>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">
            document.querySelectorAll('[data-profile-form]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    var button = form.querySelector('button[type="submit"]');
                    if (button.disabled) return;
                    button.disabled = true;
                    button.textContent = 'Enregistrement…';
                });
            });
    </script>
</body>
</html>
