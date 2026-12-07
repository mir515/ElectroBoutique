<?php

$page_title = 'Bienvenue';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
ob_start();
?>
<section class="panel">
    <h1>Bienvenue sur ElectroBoutique</h1>
    <?php if (!empty($message)): ?>
        <p><?= $escape($message) ?></p>
    <?php endif; ?>
    <p class="muted">Environnement : <code><?= $escape($env ?? '') ?></code> · Débogage : <code><?= !empty($debug) ? 'activé' : 'désactivé' ?></code></p>
</section>
<?php
$content = ob_get_clean();
$navigation = [];
$user = null;
$csrf_token = '';
$base_url = '/';
$csp_nonce = '';
include __DIR__ . '/layout.php';
