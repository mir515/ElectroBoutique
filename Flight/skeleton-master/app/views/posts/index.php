<?php $base_url = $base_url ?? '/'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Posts — ElectroBoutique</title>
</head>
<body>
    <header class="site-header"><a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a></header>
    <main>
        <section class="panel">
            <p class="eyebrow">Contenu de démonstration</p>
            <h1>Posts</h1>
            <?php if (empty($posts)): ?>
                <p class="muted">Aucun post pour le moment.</p>
            <?php else: ?>
                <ul class="post-list">
                    <?php foreach ($posts as $post): ?>
                        <li>
                            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>posts/<?= htmlspecialchars($post->id, ENT_QUOTES) ?>"><strong><?= htmlspecialchars($post->title, ENT_QUOTES) ?></strong></a>
                            <div class="muted">#<?= htmlspecialchars($post->id, ENT_QUOTES) ?><?= !empty($post->created_at) ? ' · ' . htmlspecialchars($post->created_at, ENT_QUOTES) : '' ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
