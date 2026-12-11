<?php
$values = $values ?? [];
$errors = $errors ?? [];
$message = $message ?? '';
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$return = $return ?? [];
$action_url = $action_url ?? ($base_url . 'clients/nouveau');
$form_token = $form_token ?? '';
$cancel_url = $cancel_url ?? ($base_url . 'clients');
$language = is_array($user) && ($user['langue'] ?? 'fr') === 'en' ? 'en' : 'fr';
$pageTitle = $page_title ?? 'Client';
$displayTitle = $language === 'en' ? ($pageTitle === 'Nouveau client' ? 'New customer' : ($pageTitle === 'Modifier un client' ? 'Edit customer' : $pageTitle)) : $pageTitle;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= htmlspecialchars($displayTitle, ENT_QUOTES) ?> — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= htmlspecialchars($cancel_url, ENT_QUOTES) ?>"><?= $language === 'en' ? 'Customers' : 'Clients' ?></a>
            <span class="breadcrumbs-separator" aria-hidden="true">/</span>
            <span aria-current="page"><?= htmlspecialchars($displayTitle, ENT_QUOTES) ?></span>
        </nav>
        <section class="panel form-panel">
            <p class="eyebrow"><?= $language === 'en' ? 'Customer records' : 'Relation client' ?></p>
            <h1><?= htmlspecialchars($displayTitle, ENT_QUOTES) ?></h1>
            <p class="muted"><?= $language === 'en' ? 'Contact details help identify the customer and link their orders.' : 'Les coordonnées sont utilisées pour retrouver le client et rattacher ses commandes.' ?></p>
            <?php if ($message !== ''): ?><p class="form-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($message, ENT_QUOTES) ?></p><?php endif; ?>

            <form class="record-form" action="<?= htmlspecialchars($action_url, ENT_QUOTES) ?>" method="post" data-offline-form>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token, ENT_QUOTES) ?>">
                <?php if (empty($client)): ?><input type="hidden" name="cle_soumission" value="<?= htmlspecialchars($cle_soumission ?? '', ENT_QUOTES) ?>"><?php endif; ?>
                <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p>
                <button class="button secondary" type="button" data-offline-retry hidden><?= $language === 'en' ? 'Retry submission' : 'Réessayer l’envoi' ?></button>
                <input type="hidden" name="retour_q" value="<?= htmlspecialchars($return['q'] ?? '', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_ville" value="<?= htmlspecialchars($return['ville'] ?? '', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_tri" value="<?= htmlspecialchars($return['tri'] ?? 'nom', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_sens" value="<?= htmlspecialchars($return['sens'] ?? 'asc', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_page" value="<?= (int) ($return['page'] ?? 1) ?>">

                <div class="form-grid">
                    <div class="form-field">
                        <label for="prenom"><?= $language === 'en' ? 'First name' : 'Prénom' ?> <span aria-hidden="true">*</span></label>
                        <input id="prenom" aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>"<?= isset($errors['prenom']) ? " aria-describedby=\"prenom-error\"" : "" ?> name="prenom" type="text" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($values['prenom'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['prenom'])): ?><small id="prenom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['prenom'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="nom"><?= $language === 'en' ? 'Last name' : 'Nom' ?> <span aria-hidden="true">*</span></label>
                        <input id="nom" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"<?= isset($errors['nom']) ? " aria-describedby=\"nom-error\"" : "" ?> name="nom" type="text" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($values['nom'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['nom'])): ?><small id="nom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['nom'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="adresse_email"><?= $language === 'en' ? 'Email address' : 'Adresse e-mail' ?></label>
                        <input id="adresse_email" aria-invalid="<?= isset($errors['adresse_email']) ? 'true' : 'false' ?>"<?= isset($errors['adresse_email']) ? " aria-describedby=\"adresse_email-error\"" : "" ?> name="adresse_email" type="email" autocomplete="email" maxlength="254" value="<?= htmlspecialchars($values['adresse_email'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['adresse_email'])): ?><small id="adresse_email-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse_email'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="telephone"><?= $language === 'en' ? 'Phone' : 'Téléphone' ?></label>
                        <input id="telephone" aria-invalid="<?= isset($errors['telephone']) ? 'true' : 'false' ?>"<?= isset($errors['telephone']) ? " aria-describedby=\"telephone-error\"" : "" ?> name="telephone" type="tel" autocomplete="tel" maxlength="30" value="<?= htmlspecialchars($values['telephone'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['telephone'])): ?><small id="telephone-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['telephone'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field form-field-wide">
                        <label for="adresse"><?= $language === 'en' ? 'Address' : 'Adresse' ?></label>
                        <input id="adresse" aria-invalid="<?= isset($errors['adresse']) ? 'true' : 'false' ?>"<?= isset($errors['adresse']) ? " aria-describedby=\"adresse-error\"" : "" ?> name="adresse" type="text" autocomplete="street-address" maxlength="255" value="<?= htmlspecialchars($values['adresse'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['adresse'])): ?><small id="adresse-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="ville"><?= $language === 'en' ? 'City' : 'Ville' ?></label>
                        <input id="ville" aria-invalid="<?= isset($errors['ville']) ? 'true' : 'false' ?>"<?= isset($errors['ville']) ? " aria-describedby=\"ville-error\"" : "" ?> name="ville" type="text" autocomplete="address-level2" maxlength="100" value="<?= htmlspecialchars($values['ville'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['ville'])): ?><small id="ville-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['ville'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                </div>
                <p class="field-help"><?= $language === 'en' ? 'Fields marked with an asterisk are required.' : 'Les champs marqués d’un astérisque sont obligatoires.' ?></p>
                <div class="actions">
                    <button class="button" type="submit"><?= $language === 'en' ? (isset($client) && $client ? 'Save changes' : 'Create customer') : (isset($client) && $client ? 'Enregistrer les modifications' : 'Créer le client') ?></button>
                    <a class="button secondary" href="<?= htmlspecialchars($cancel_url, ENT_QUOTES) ?>"><?= $language === 'en' ? 'Cancel' : 'Annuler' ?></a>
                </div>
            </form>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script src="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>js/offline-forms.js" defer></script>
</body>
</html>
