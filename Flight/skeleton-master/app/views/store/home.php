<?php

/** @var array<string,mixed>|null $user */
/** @var array<int,array{label:string,url:string}> $quick_links */
/** @var string $base_url */
$page_title = 'Accueil';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

ob_start();
?>
<section class="panel">
    <p class="eyebrow">Gestion de boutique</p>
    <?php if (is_array($user)): ?>
        <h1>Bienvenue<?= isset($user['prenom']) ? ', ' . $escape($user['prenom']) : '' ?></h1>
        <p class="muted">Accédez aux outils ElectroBoutique disponibles pour votre compte.</p>
        <?php if (!empty($quick_links)): ?>
            <div class="link-grid" aria-label="Accès rapides">
                <?php foreach ($quick_links as $item): ?>
                    <a class="link-card" href="<?= $escape($item['url'] ?? '') ?>"><?= $escape($item['label'] ?? '') ?> <span aria-hidden="true">→</span></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <h1>Bienvenue chez ElectroBoutique</h1>
        <p class="muted">La boutique spécialisée en matériel électrique. Connectez-vous pour accéder à l’espace de gestion.</p>
        <div class="actions">
            <a class="button" href="<?= $escape($base_url) ?>connexion">Se connecter</a>
            <a class="button secondary" href="<?= $escape($base_url) ?>inscription">Créer un compte</a>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
