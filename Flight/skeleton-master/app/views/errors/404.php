<?php

/** @var string $base_url */
$page_title = 'Page introuvable';
ob_start();
?>
<section class="panel" aria-labelledby="not-found-title">
    <p class="eyebrow">Erreur 404</p>
    <h1 id="not-found-title">Cette page est introuvable</h1>
    <p class="muted">L’adresse demandée n’existe pas ou l’élément n’est plus disponible.</p>
    <p><a class="button" href="<?= htmlspecialchars((string) $base_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour à l’accueil</a></p>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
