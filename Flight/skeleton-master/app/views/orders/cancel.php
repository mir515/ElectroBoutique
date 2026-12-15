<?php $h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }; ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title>Annuler une commande — ElectroBoutique</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>commandes">Commandes</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page">Confirmation d’annulation</span></nav>
        <section class="panel confirmation-card" aria-labelledby="cancel-title"><p class="eyebrow">Confirmation requise</p><h1 id="cancel-title">Annuler la commande <?= $h($order['numero']) ?> ?</h1><p>Cette action conserve la commande et ses lignes dans l’historique, mais rétablit le stock des produits encore présents au catalogue.</p><form method="post" action="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?>/annuler"><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><input type="hidden" name="cancel_token" value="<?= $h($cancel_token) ?>"><div class="actions"><button class="button button-danger" type="submit">Confirmer l’annulation</button><a class="button secondary" href="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?>">Garder la commande</a></div></form></section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
