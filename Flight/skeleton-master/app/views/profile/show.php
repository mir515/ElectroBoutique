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
$preferences = $preferences ?? ['langue' => 'fr', 'notifications_actives' => 0];
$preferences_errors = $preferences_errors ?? [];
$preferences_notice = $preferences_notice ?? '';
$language = ($language ?? $preferences['langue'] ?? 'fr') === 'en' ? 'en' : 'fr';
?>
<!DOCTYPE html>
<html lang="<?= $h($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css">
    <title>Mon profil — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>

    <main id="contenu">
        <nav class="breadcrumbs" aria-label="<?= $language === 'en' ? 'Breadcrumb' : 'Fil d’Ariane' ?>"><a href="<?= $h($base_url) ?>"><?= $language === 'en' ? 'Home' : 'Accueil' ?></a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $language === 'en' ? 'My profile' : 'Mon profil' ?></span></nav>
        <section class="panel profile-settings">
            <p class="eyebrow"><?= $language === 'en' ? 'Account' : 'Compte' ?></p>
            <h1><?= $language === 'en' ? 'My profile' : 'Mon profil' ?></h1>
            <p class="muted"><?= $language === 'en' ? 'Manage your personal information and secure your account.' : 'Modifiez vos informations personnelles et sécurisez votre compte.' ?></p>

            <?php if ($profile_notice !== ''): ?>
                <p class="form-notice" role="status"><?= $h($profile_notice) ?></p>
            <?php endif; ?>

            <?php if (!($email_verified ?? false)): ?>
                <p class="form-notice" role="status"><?= $language === 'en' ? 'Your email address is not verified yet. Private features remain unavailable until it is confirmed.' : 'Votre adresse e-mail n’est pas encore vérifiée. Les commandes et les autres fonctions privées resteront inaccessibles jusque-là.' ?></p>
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
                    <h2 id="personal-title"><?= $language === 'en' ? 'Personal information' : 'Informations personnelles' ?></h2>
                    <?php if ($profile_errors): ?><p class="field-error" role="alert">Corrigez les champs signalés.</p><?php endif; ?>
                    <form class="record-form" method="post" action="<?= $h($base_url) ?>profil" data-profile-form data-offline-form>
                        <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p><button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                        <input type="hidden" name="form_token" value="<?= $h($profile_form_token) ?>">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="prenom"><?= $language === 'en' ? 'First name' : 'Prénom' ?></label>
                                <input id="prenom" name="prenom" autocomplete="given-name" maxlength="100" required value="<?= $h($values['prenom'] ?? '') ?>">
                                <?php if (isset($profile_errors['prenom'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['prenom']) ?></small><?php endif; ?>
                            </div>
                            <div class="form-field">
                                <label for="nom"><?= $language === 'en' ? 'Last name' : 'Nom' ?></label>
                                <input id="nom" name="nom" autocomplete="family-name" maxlength="100" required value="<?= $h($values['nom'] ?? '') ?>">
                                <?php if (isset($profile_errors['nom'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['nom']) ?></small><?php endif; ?>
                            </div>
                            <div class="form-field form-field-wide">
                                <label for="adresse_email"><?= $language === 'en' ? 'Email address' : 'Adresse e-mail' ?></label>
                                <input id="adresse_email" name="adresse_email" type="email" autocomplete="email" maxlength="254" required value="<?= $h($values['adresse_email'] ?? '') ?>">
                                <?php if (isset($profile_errors['adresse_email'])): ?><small class="field-error" role="alert"><?= $h($profile_errors['adresse_email']) ?></small><?php endif; ?>
                            </div>
                        </div>
                        <dl class="detail-list profile-readonly">
                            <dt><?= $language === 'en' ? 'Role' : 'Rôle' ?></dt><dd><?= $h($account['role']) ?></dd>
                            <dt><?= $language === 'en' ? 'Member since' : 'Membre depuis' ?></dt><dd><?= $h($account['date_creation']) ?></dd>
                        </dl>
                        <button class="button" type="submit"><?= $language === 'en' ? 'Save my information' : 'Enregistrer mes informations' ?></button>
                    </form>
                </section>

                <section class="profile-section profile-section-card" id="preferences" aria-labelledby="preferences-title">
                    <h2 id="preferences-title"><?= $language === 'en' ? 'Preferences' : 'Préférences' ?></h2>
                    <?php if ($preferences_notice !== ''): ?><p class="form-notice" role="status"><?= $language === 'en' && $preferences_notice === 'Vos préférences ont été enregistrées.' ? 'Your preferences have been saved.' : $h($preferences_notice) ?></p><?php endif; ?>
                    <?php if ($preferences_errors): ?><p class="field-error" role="alert"><?= $language === 'en' ? 'Check the preferences marked below.' : 'Vérifiez les préférences indiquées.' ?></p><?php endif; ?>
                    <form class="record-form" method="post" action="<?= $h($base_url) ?>profil/preferences">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                        <div class="form-field">
                            <label for="langue"><?= $language === 'en' ? 'Display language' : 'Langue d’affichage' ?></label>
                            <select id="langue" name="langue"<?= isset($preferences_errors['langue']) ? ' aria-invalid="true" aria-describedby="langue-error"' : '' ?>>
                                <option value="fr"<?= ($preferences['langue'] ?? 'fr') === 'fr' ? ' selected' : '' ?>>Français</option>
                                <option value="en"<?= ($preferences['langue'] ?? 'fr') === 'en' ? ' selected' : '' ?>>English</option>
                            </select>
                            <?php if (isset($preferences_errors['langue'])): ?><small id="langue-error" class="field-error" role="alert"><?= $h($preferences_errors['langue']) ?></small><?php endif; ?>
                        </div>
                        <div class="form-field checkbox-field">
                            <input type="hidden" name="notifications_actives" value="0">
                            <label for="notifications_actives"><input id="notifications_actives" name="notifications_actives" type="checkbox" value="1"<?= (int) ($preferences['notifications_actives'] ?? 0) === 1 ? ' checked' : '' ?><?= isset($preferences_errors['notifications_actives']) ? ' aria-invalid="true" aria-describedby="notifications-error"' : '' ?>> <?= $language === 'en' ? 'Enable notifications' : 'Activer les notifications' ?></label>
                            <?php if (isset($preferences_errors['notifications_actives'])): ?><small id="notifications-error" class="field-error" role="alert"><?= $h($preferences_errors['notifications_actives']) ?></small><?php endif; ?>
                        </div>
                        <button class="button" type="submit"><?= $language === 'en' ? 'Save preferences' : 'Enregistrer les préférences' ?></button>
                    </form>
                </section>

                <section class="profile-section profile-section-card danger-zone-card" id="mot-de-passe" aria-labelledby="password-title">
                    <h2 id="password-title"><?= $language === 'en' ? 'Change password' : 'Changer le mot de passe' ?></h2>
                    <p class="muted"><?= $language === 'en' ? 'Your new password must contain at least 12 characters.' : 'Le nouveau mot de passe doit contenir au moins 12 caractères.' ?></p>
                    <?php if ($password_notice !== ''): ?><p class="form-notice" role="status"><?= $h($password_notice) ?></p><?php endif; ?>
                    <?php if ($password_errors): ?><p class="field-error" role="alert">Le mot de passe n’a pas été modifié. Vérifiez les champs signalés.</p><?php endif; ?>
                    <form class="record-form" method="post" action="<?= $h($base_url) ?>profil/mot-de-passe" data-profile-form data-offline-form>
                        <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p><button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                        <input type="hidden" name="form_token" value="<?= $h($password_form_token) ?>">
                        <div class="form-field">
                            <label for="ancien_mot_de_passe"><?= $language === 'en' ? 'Current password' : 'Mot de passe actuel' ?></label>
                            <input id="ancien_mot_de_passe" name="ancien_mot_de_passe" type="password" autocomplete="current-password" required>
                            <?php if (isset($password_errors['ancien_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['ancien_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="nouveau_mot_de_passe"><?= $language === 'en' ? 'New password' : 'Nouveau mot de passe' ?></label>
                            <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" autocomplete="new-password" minlength="12" maxlength="4096" required>
                            <?php if (isset($password_errors['nouveau_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['nouveau_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="confirmation_mot_de_passe"><?= $language === 'en' ? 'Confirm new password' : 'Confirmer le nouveau mot de passe' ?></label>
                            <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" autocomplete="new-password" minlength="12" maxlength="4096" required>
                            <?php if (isset($password_errors['confirmation_mot_de_passe'])): ?><small class="field-error" role="alert"><?= $h($password_errors['confirmation_mot_de_passe']) ?></small><?php endif; ?>
                        </div>
                        <button class="button" type="submit"><?= $language === 'en' ? 'Change password' : 'Changer le mot de passe' ?></button>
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
