<?php

$user = $user ?? null;
$quick_links = $quick_links ?? [];
$navigation = $navigation ?? [];
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$notice = $notice ?? '';
$verification_url = $verification_url ?? '';
$debug = $debug ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Accueil — ElectroBoutique</title>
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
        <section class="hero-panel">
            <?php if ($notice !== ""): ?><p class="form-notice" role="status"><strong>Information :</strong> <?= htmlspecialchars($notice, ENT_QUOTES) ?></p><?php endif; ?>
            <?php if ($verification_url !== '' && $debug): ?><p class="form-notice" role="status">Mode développement : <a href="<?= htmlspecialchars($verification_url, ENT_QUOTES) ?>">confirmer l’adresse e-mail de test</a>.</p><?php endif; ?>
            <p class="eyebrow">Gestion de boutique</p>
            <?php if (is_array($user)): ?>
                <h1>Bienvenue<?= isset($user['prenom']) ? ', ' . htmlspecialchars($user['prenom'], ENT_QUOTES) : '' ?></h1>
                <p class="hero-copy">Retrouvez les outils ElectroBoutique autorisés pour votre compte.</p>
                <?php if (!empty($quick_links)): ?>
                    <div class="link-grid" aria-label="Accès rapides">
                        <?php foreach ($quick_links as $item): ?>
                            <a class="link-card" href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES) ?>">
                                <span><?= htmlspecialchars($item['label'] ?? '', ENT_QUOTES) ?></span><span aria-hidden="true">→</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h1>Bienvenue chez ElectroBoutique</h1>
                <p class="hero-copy">Votre espace de gestion pour le matériel et les équipements électriques.</p>
                <div class="actions">
                    <a class="button" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>connexion">Se connecter</a>
                    <a class="button secondary" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>inscription">Créer un compte</a>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
