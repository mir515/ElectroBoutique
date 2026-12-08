<?php
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
?>
<a class="skip-link" href="#contenu">Aller au contenu principal</a>
<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-label="ElectroBoutique, accueil">
            <span class="brand-mark" aria-hidden="true">E</span>
            <span class="brand-copy"><strong>ElectroBoutique</strong><small>Gestion de boutique</small></span>
        </a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php foreach ($navigation as $item): ?>
                <a href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (is_array($user)): ?>
            <div class="account-menu">
                <span class="account-name"><?= htmlspecialchars($user['prenom'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                <form class="logout-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button class="logout-button" type="submit">Déconnexion</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
