<?php

/** @var string $title */
/** @var string $active */
/** @var string $message */
/** @var string $base_url */
$page_title = $title;
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

ob_start();
?>
<section class="panel">
    <p class="eyebrow">ElectroBoutique</p>
    <h1><?= $escape($title) ?></h1>
    <p class="muted"><?= $escape($message) ?></p>
    <?php if ($active === 'connexion' || $active === 'inscription'): ?>
        <p><a href="<?= $escape($base_url) ?>">Retour à l’accueil</a></p>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
