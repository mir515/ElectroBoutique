<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$csp_nonce = $csp_nonce ?? '';
$notice = $notice ?? '';
$navigation = $navigation ?? [];
$user = $user ?? null;
$items = $items ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css">
    <title>Corbeille — ElectroBoutique</title>
</head>
<body>
<?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
<main id="contenu">
    <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>">Accueil</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page">Corbeille</span></nav>
    <section class="panel">
        <div class="page-heading"><div><p class="eyebrow">Administration</p><h1>Corbeille</h1><p class="muted">Les éléments supprimés restent récupérables jusqu’à leur suppression définitive.</p></div></div>
        <?php if ($notice): ?><p class="form-notice" role="status"><?= $h($notice) ?></p><?php endif; ?>
        <?php if (!$items): ?><div class="empty-state" role="status"><h2>La corbeille est vide</h2><p>Les éléments archivés apparaîtront ici.</p></div><?php else: ?>
        <div class="table-wrap" role="region" aria-label="Éléments dans la corbeille" tabindex="0"><table><thead><tr><th scope="col">Type</th><th scope="col">Élément</th><th scope="col">Mis à la corbeille le</th><th scope="col">Actions</th></tr></thead><tbody>
        <?php foreach ($items as $item): ?><tr><td><?= $h($item['label']) ?></td><td><?= $h($item['nom']) ?></td><td><?= $h($item['deleted_at']) ?></td><td class="table-actions">
            <form method="post" action="<?= $h($base_url) ?>corbeille/<?= $h($item['type']) ?>/<?= (int) $item['id'] ?>/restaurer" data-single-submit><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><button class="button secondary" type="submit">Restaurer</button></form>
            <form method="post" action="<?= $h($base_url) ?>corbeille/<?= $h($item['type']) ?>/<?= (int) $item['id'] ?>/supprimer-definitivement" data-single-submit data-confirm="Cette suppression est définitive. Continuer ?"><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><button class="button button-danger" type="submit">Supprimer définitivement</button></form>
        </td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
</main>
<?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
<script nonce="<?= $h($csp_nonce) ?>">document.querySelectorAll('[data-single-submit]').forEach(function(form){form.addEventListener('submit',function(event){if(form.hasAttribute('data-confirm')&&!window.confirm(form.getAttribute('data-confirm'))){event.preventDefault();return;}var button=form.querySelector('button[type="submit"]');if(button.disabled){event.preventDefault();return;}button.disabled=true;});});</script>
</body>
</html>
