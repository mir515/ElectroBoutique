<?php

$page_title = 'Posts';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
ob_start();
?>
<section class="panel">
    <h1>Posts</h1>
    <?php if (empty($posts)): ?>
        <p>Aucun post pour le moment.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= $escape($base_url ?? '/') ?>posts/<?= $escape($post->id) ?>"><strong><?= $escape($post->title) ?></strong></a>
                    <div class="muted">#<?= $escape($post->id) ?><?= !empty($post->created_at) ? ' · ' . $escape($post->created_at) : '' ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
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
