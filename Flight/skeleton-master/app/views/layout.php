<?php

$page_title = $page_title ?? 'ElectroBoutique';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$base_url = $base_url ?? '/';
$csp_nonce = $csp_nonce ?? '';
$content = $content ?? '';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($page_title) ?> — ElectroBoutique</title>
    <style nonce="<?= $escape($csp_nonce) ?>">
        :root {
            color-scheme: light;
            --background: #f4f6f8;
            --surface: #ffffff;
            --text: #17212b;
            --muted: #586775;
            --accent: #145c8c;
            --border: #d8e0e7;
            --active: #e6f2f9;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--background);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.55;
        }
        a { color: var(--accent); }
        a:focus-visible, button:focus-visible { outline: 3px solid #e4a11b; outline-offset: 3px; }
        .site-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 1rem clamp(1rem, 4vw, 3rem);
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        .brand { color: var(--text); font-size: 1.2rem; font-weight: 750; text-decoration: none; }
        .site-nav { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
        .site-nav a, .logout-button {
            display: inline-block;
            padding: .55rem .75rem;
            border: 0;
            border-radius: .4rem;
            background: transparent;
            color: var(--text);
            font: inherit;
            text-decoration: none;
        }
        .site-nav a:hover, .logout-button:hover { background: var(--active); }
        .site-nav a[aria-current="page"] { background: var(--active); color: var(--accent); font-weight: 650; }
        .logout-form { display: inline; }
        .logout-button { cursor: pointer; }
        main { width: min(100% - 2rem, 72rem); margin: 2.5rem auto; }
        .panel {
            padding: clamp(1.25rem, 3vw, 2rem);
            border: 1px solid var(--border);
            border-radius: .8rem;
            background: var(--surface);
            box-shadow: 0 4px 16px rgb(23 33 43 / 5%);
        }
        .eyebrow { color: var(--accent); font-size: .85rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        h1 { margin: .25rem 0 1rem; font-size: clamp(1.8rem, 4vw, 2.5rem); line-height: 1.2; }
        h2 { margin-top: 2rem; }
        .muted { color: var(--muted); }
        .link-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: .75rem; margin-top: 1.5rem; }
        .link-card { display: block; padding: 1rem; border: 1px solid var(--border); border-radius: .5rem; text-decoration: none; }
        .link-card:hover { border-color: var(--accent); background: var(--active); }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.5rem; }
        .button { display: inline-block; padding: .7rem 1rem; border-radius: .45rem; background: var(--accent); color: #fff; font-weight: 650; text-decoration: none; }
        .button.secondary { border: 1px solid var(--border); background: var(--surface); color: var(--text); }
        @media (max-width: 760px) {
            .site-header { align-items: flex-start; flex-direction: column; gap: .75rem; }
            .site-nav { width: 100%; }
            .site-nav a, .logout-button { padding: .65rem; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= $escape($base_url) ?>">ElectroBoutique</a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php foreach ($navigation as $item): ?>
                <a href="<?= $escape($item['url'] ?? '') ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>><?= $escape($item['label'] ?? '') ?></a>
            <?php endforeach; ?>
            <?php if (is_array($user)): ?>
                <form class="logout-form" action="<?= $escape($base_url) ?>deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                    <button class="logout-button" type="submit">Déconnexion</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <?= $content ?>
    </main>
</body>
</html>
