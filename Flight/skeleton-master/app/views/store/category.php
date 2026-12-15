<?php $h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }; ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title><?= $h($category['nom']) ?> — Catégorie</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>categories">Catégories</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $h($category['nom']) ?></span></nav>
        <section class="panel"><div class="page-heading"><div><p class="eyebrow">Détail de catégorie</p><h1><?= $h($category['nom']) ?></h1><p class="muted"><?= nl2br($h($category['description'] ?? 'Aucune description.')) ?></p></div><div class="actions compact-actions"><a class="button secondary" href="<?= $h($base_url) ?>categories">Retour aux catégories</a><a class="button" href="<?= $h($base_url) ?>categories/<?= (int) $category['id'] ?>/modifier">Modifier</a></div></div>
            <section class="order-history" aria-labelledby="category-products-title"><h2 id="category-products-title">Produits de cette catégorie</h2>
                <?php if (!$products): ?><div class="empty-state" role="status"><h3>Aucun produit dans cette catégorie</h3><p>Les produits ajoutés à cette catégorie apparaîtront ici.</p><a href="<?= $h($base_url) ?>produits">Consulter le catalogue</a></div>
                <?php else: ?><div class="table-wrap" role="region" aria-label="Produits de la catégorie" tabindex="0"><table><thead><tr><th scope="col">Produit</th><th scope="col">Référence</th><th scope="col">Stock</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><a href="<?= $h($base_url) ?>produits/<?= (int) $product['id'] ?>"><?= $h($product['nom']) ?></a></td><td><?= $h($product['reference']) ?></td><td><?= (int) $product['quantite_en_stock'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            </section>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
