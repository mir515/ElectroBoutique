<?php $base_url = $base_url ?? '/'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Bienvenue — ElectroBoutique</title>
</head>
<body>
    <header class="site-header"><a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a></header>
    <main>
        <section class="panel">
            <p class="eyebrow">Application prête</p>
            <h1>Bienvenue sur ElectroBoutique</h1>
            <?php if (!empty($message)): ?><p><?= htmlspecialchars($message, ENT_QUOTES) ?></p><?php endif; ?>
            <p class="muted">Environnement : <code><?= htmlspecialchars($env ?? '', ENT_QUOTES) ?></code> · Débogage : <code><?= !empty($debug) ? 'activé' : 'désactivé' ?></code></p>
        </section>
    </main>
</body>
</html>
