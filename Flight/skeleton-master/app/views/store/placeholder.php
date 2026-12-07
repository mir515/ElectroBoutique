<?php

$title = $title ?? 'ElectroBoutique';
$active = $active ?? '';
$message = $message ?? '';
$navigation = $navigation ?? [];
$user = $user ?? null;
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= htmlspecialchars($title, ENT_QUOTES) ?> — ElectroBoutique</title>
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
        <section class="panel">
            <p class="eyebrow">ElectroBoutique</p>
            <h1><?= htmlspecialchars($title, ENT_QUOTES) ?></h1>
            <p class="muted"><?= htmlspecialchars($message, ENT_QUOTES) ?></p>
            <?php if ($active === 'connexion' || $active === 'inscription'): ?>
                <p><a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">Retour à l’accueil</a></p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
