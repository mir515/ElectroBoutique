<?php

$user = $user ?? null;
$quick_links = $quick_links ?? [];
$navigation = $navigation ?? [];
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$notice = $notice ?? '';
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
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <section class="hero-panel">
            <?php if ($notice !== ""): ?><p class="form-notice" role="status"><strong>Information :</strong> <?= htmlspecialchars($notice, ENT_QUOTES) ?></p><?php endif; ?>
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
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
