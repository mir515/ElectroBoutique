<?php
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$language = is_array($user) && ($user['langue'] ?? 'fr') === 'en' ? 'en' : 'fr';
$english_navigation = ['Accueil' => 'Home', 'Produits' => 'Products', 'Catalogue' => 'Catalog', 'Connexion' => 'Sign in', 'Inscription' => 'Register', 'Clients' => 'Customers', 'Commandes' => 'Orders', 'Dashboard' => 'Dashboard', 'Catégories' => 'Categories', 'Utilisateurs' => 'Accounts', 'Corbeille' => 'Trash', 'Mon profil' => 'My profile', 'Mes commandes' => 'My orders'];
?>
<a class="skip-link" href="#contenu"><?= $language === 'en' ? 'Skip to main content' : 'Aller au contenu principal' ?></a>
<p class="network-status" role="status" aria-live="polite" data-connection-status><?= $language === 'en' ? 'Checking network status…' : 'Vérification de l’état du réseau…' ?></p>
<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-label="ElectroBoutique, accueil">
            <span class="brand-mark" aria-hidden="true">E</span>
            <span class="brand-copy"><strong>ElectroBoutique</strong><small>Gestion de boutique</small></span>
        </a>
        <nav class="site-nav" aria-label="<?= $language === 'en' ? 'Main navigation' : 'Navigation principale' ?>">
            <?php foreach ($navigation as $item): ?>
                <?php $label = (string) ($item['label'] ?? ''); ?>
                <a href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($language === 'en' ? ($english_navigation[$label] ?? $label) : $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if (is_array($user)): ?>
            <div class="account-menu">
                <span class="account-name"><?= htmlspecialchars($user['prenom'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                <form class="logout-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button class="logout-button" type="submit"><?= $language === 'en' ? 'Sign out' : 'Déconnexion' ?></button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
