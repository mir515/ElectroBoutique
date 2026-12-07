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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= htmlspecialchars($page_title ?? 'Client', ENT_QUOTES) ?> — ElectroBoutique</title>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php foreach ($navigation as $item): ?>
                <a href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES) ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'] ?? '', ENT_QUOTES) ?></a>
            <?php endforeach; ?>
            <?php if (is_array($user)): ?>
                <form class="logout-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                    <button class="logout-button" type="submit">Déconnexion</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <section class="panel form-panel">
            <p class="eyebrow">Relation client</p>
            <h1><?= htmlspecialchars($page_title ?? '', ENT_QUOTES) ?></h1>
            <p class="muted">Les coordonnées sont utilisées pour retrouver le client et rattacher ses commandes.</p>
            <?php if ($message !== ''): ?><p class="form-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($message, ENT_QUOTES) ?></p><?php endif; ?>

            <form class="record-form" action="<?= htmlspecialchars($action_url, ENT_QUOTES) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token, ENT_QUOTES) ?>">
                <input type="hidden" name="retour_q" value="<?= htmlspecialchars($return['q'] ?? '', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_ville" value="<?= htmlspecialchars($return['ville'] ?? '', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_tri" value="<?= htmlspecialchars($return['tri'] ?? 'nom', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_sens" value="<?= htmlspecialchars($return['sens'] ?? 'asc', ENT_QUOTES) ?>">
                <input type="hidden" name="retour_page" value="<?= (int) ($return['page'] ?? 1) ?>">

                <div class="form-grid">
                    <div class="form-field">
                        <label for="prenom">Prénom <span aria-hidden="true">*</span></label>
                        <input id="prenom" aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>"<?= isset($errors['prenom']) ? " aria-describedby=\"prenom-error\"" : "" ?> name="prenom" type="text" autocomplete="given-name" maxlength="100" required value="<?= htmlspecialchars($values['prenom'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['prenom'])): ?><small id="prenom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['prenom'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="nom">Nom <span aria-hidden="true">*</span></label>
                        <input id="nom" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"<?= isset($errors['nom']) ? " aria-describedby=\"nom-error\"" : "" ?> name="nom" type="text" autocomplete="family-name" maxlength="100" required value="<?= htmlspecialchars($values['nom'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['nom'])): ?><small id="nom-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['nom'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="adresse_email">Adresse e-mail</label>
                        <input id="adresse_email" aria-invalid="<?= isset($errors['adresse_email']) ? 'true' : 'false' ?>"<?= isset($errors['adresse_email']) ? " aria-describedby=\"adresse_email-error\"" : "" ?> name="adresse_email" type="email" autocomplete="email" maxlength="254" value="<?= htmlspecialchars($values['adresse_email'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['adresse_email'])): ?><small id="adresse_email-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse_email'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="telephone">Téléphone</label>
                        <input id="telephone" aria-invalid="<?= isset($errors['telephone']) ? 'true' : 'false' ?>"<?= isset($errors['telephone']) ? " aria-describedby=\"telephone-error\"" : "" ?> name="telephone" type="tel" autocomplete="tel" maxlength="30" value="<?= htmlspecialchars($values['telephone'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['telephone'])): ?><small id="telephone-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['telephone'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field form-field-wide">
                        <label for="adresse">Adresse</label>
                        <input id="adresse" aria-invalid="<?= isset($errors['adresse']) ? 'true' : 'false' ?>"<?= isset($errors['adresse']) ? " aria-describedby=\"adresse-error\"" : "" ?> name="adresse" type="text" autocomplete="street-address" maxlength="255" value="<?= htmlspecialchars($values['adresse'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['adresse'])): ?><small id="adresse-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['adresse'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="ville">Ville</label>
                        <input id="ville" aria-invalid="<?= isset($errors['ville']) ? 'true' : 'false' ?>"<?= isset($errors['ville']) ? " aria-describedby=\"ville-error\"" : "" ?> name="ville" type="text" autocomplete="address-level2" maxlength="100" value="<?= htmlspecialchars($values['ville'] ?? '', ENT_QUOTES) ?>">
                        <?php if (isset($errors['ville'])): ?><small id="ville-error" class="field-error" role="alert"><strong>À corriger :</strong> <?= htmlspecialchars($errors['ville'], ENT_QUOTES) ?></small><?php endif; ?>
                    </div>
                </div>
                <p class="field-help">Les champs marqués d’un astérisque sont obligatoires.</p>
                <div class="actions">
                    <button class="button" type="submit"><?= isset($client) && $client ? 'Enregistrer les modifications' : 'Créer le client' ?></button>
                    <a class="button secondary" href="<?= htmlspecialchars($cancel_url, ENT_QUOTES) ?>">Annuler</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
