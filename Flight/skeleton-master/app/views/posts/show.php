<?php
if (!isset($post) || !$post instanceof \App\Model\Post) {
    throw new \RuntimeException('Post view requires a valid post model.');
}
$base_url = $base_url ?? '/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title><?= htmlspecialchars($post->title, ENT_QUOTES) ?> — ElectroBoutique</title>
</head>
<body>
    <header class="site-header"><a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a></header>
    <main>
        <article class="panel">
            <p class="muted"><a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>posts">← Tous les posts</a></p>
            <h1><?= htmlspecialchars($post->title, ENT_QUOTES) ?></h1>
            <p><?= htmlspecialchars($post->content ?? '', ENT_QUOTES) ?></p>
            <?php if (!empty($post->created_at)): ?>
                <p class="muted">Créé le <?= htmlspecialchars($post->created_at, ENT_QUOTES) ?></p>
            <?php endif; ?>
        </article>
    </main>
</body>
</html>
