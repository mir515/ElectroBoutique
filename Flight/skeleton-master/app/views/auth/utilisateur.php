<?php

$account = $account ?? [];
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$csrf_token = $csrf_token ?? '';
$user = $user ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Fiche utilisateur — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs">Comptes utilisateurs</a>
            <span class="breadcrumbs-separator" aria-hidden="true">/</span>
            <span aria-current="page">Fiche du compte</span>
        </nav>
        <section class="panel profile-card">
            <p class="eyebrow">Administration</p>
            <h1>Fiche utilisateur</h1>
            <p class="muted">Informations du compte sélectionné.</p>
            <dl class="detail-list">
                <dt>Prénom</dt><dd><?= htmlspecialchars($account['prenom'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Nom</dt><dd><?= htmlspecialchars($account['nom'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Adresse e-mail</dt><dd><?= htmlspecialchars($account['adresse_email'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Rôle</dt><dd><span class="role-badge"><?= htmlspecialchars($account['role'] ?? '', ENT_QUOTES) ?></span></dd>
                <dt>État du compte</dt><dd><span class="status-badge <?= (int) ($account['actif'] ?? 0) === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int) ($account['actif'] ?? 0) === 1 ? 'Actif' : 'Désactivé' ?></span></dd>
                <dt>Date de création</dt><dd><?= htmlspecialchars($account['date_creation'] ?? '', ENT_QUOTES) ?></dd>
            </dl>
            <a class="button secondary" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs">Retour à la liste</a>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
