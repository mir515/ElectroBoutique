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
        <section class="panel profile-card">
            <p class="eyebrow">Administration</p>
            <h1>Fiche utilisateur</h1>
            <p class="muted">Informations du compte sélectionné.</p>
            <dl class="detail-list">
                <dt>Prénom</dt><dd><?= htmlspecialchars($account['prenom'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Nom</dt><dd><?= htmlspecialchars($account['nom'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Adresse e-mail</dt><dd><?= htmlspecialchars($account['adresse_email'] ?? '', ENT_QUOTES) ?></dd>
                <dt>Rôle</dt><dd><?= htmlspecialchars($account['role'] ?? '', ENT_QUOTES) ?></dd>
                <dt>État du compte</dt><dd><span class="status-badge <?= (int) ($account['actif'] ?? 0) === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int) ($account['actif'] ?? 0) === 1 ? 'Actif' : 'Désactivé' ?></span></dd>
                <dt>Date de création</dt><dd><?= htmlspecialchars($account['date_creation'] ?? '', ENT_QUOTES) ?></dd>
            </dl>
            <a class="button secondary" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs">Retour à la liste</a>
        </section>
    </main>
</body>
</html>
