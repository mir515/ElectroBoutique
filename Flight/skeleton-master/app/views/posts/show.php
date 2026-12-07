<?php

/** @var \App\Model\Post $post */
$page_title = (string) $post->title;
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
ob_start();
?>
<section class="panel">
    <p class="muted"><a href="<?= $escape($base_url ?? '/') ?>posts">← Tous les posts</a></p>
    <h1><?= $escape($post->title) ?></h1>
    <p><?= $escape($post->content ?? '') ?></p>
    <?php if (!empty($post->created_at)): ?>
        <p class="muted">Créé le <?= $escape($post->created_at) ?></p>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
$navigation = [];
$user = null;
$csrf_token = '';
$base_url = $base_url ?? '/';
$csp_nonce = '';
include __DIR__ . '/../layout.php';
