<?php
$h = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$product = $product ?? [];
$base_url = $base_url ?? '/';
$return_url = $return_url ?? ($base_url . '#catalogue');
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$customer = is_array($user) && strtolower((string) ($user['role'] ?? '')) === 'utilisateur';
$return_url = $customer ? ($base_url . '#catalogue') : $return_url;
$can_manage = is_array($user) && in_array(strtolower((string) ($user['role'] ?? '')), ['gestionnaire', 'administrateur'], true);
$available = (int) ($product['quantite_en_stock'] ?? 0) > 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css">
    <title><?= $h($product['nom'] ?? 'Produit') ?> — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= $h($base_url) ?>#catalogue"><?= $customer ? 'Catalogue' : 'Produits' ?></a>
            <span class="breadcrumbs-separator" aria-hidden="true">/</span>
            <span aria-current="page"><?= $h($product['nom'] ?? 'Fiche produit') ?></span>
        </nav>

        <article class="panel product-detail<?= $customer ? ' customer-product-detail' : '' ?>">
            <p class="eyebrow"><?= $h($product['categorie_nom'] ?? 'Équipement électrique') ?></p>
            <h1><?= $h($product['nom'] ?? '') ?></h1>
            <?php if ($customer): ?>
                <p class="product-brand"><?= $h($product['marque'] ?? '') ?></p>
                <p class="product-detail-description"><?= nl2br($h($product['description'] ?? 'Découvrez ce produit électrique de notre sélection.')) ?></p>
                <dl class="detail-list">
                    <dt>Prix indicatif</dt><dd class="product-detail-price"><?= number_format((int) ($product['prix'] ?? 0), 0, ',', ' ') ?></dd>
                    <dt>Disponibilité</dt><dd><span class="status-badge <?= $available ? 'is-active' : 'is-inactive' ?>"><?= $available ? 'Disponible' : 'Indisponible' ?></span></dd>
                </dl>
                <p class="muted">Pour le moment, cette fiche présente les informations du produit. Les commandes en ligne ne sont pas encore disponibles.</p>
                <a class="button secondary" href="<?= $h($return_url) ?>">Retour au catalogue</a>
            <?php else: ?>
                <dl class="detail-list">
                    <dt>Référence</dt><dd><?= $h($product['reference'] ?? '') ?></dd>
                    <dt>Prix indicatif</dt><dd><?= number_format((int) ($product['prix'] ?? 0), 0, ',', ' ') ?></dd>
                    <dt>Stock</dt><dd><span class="status-badge <?= $available ? 'is-active' : 'is-inactive' ?>"><?= (int) ($product['quantite_en_stock'] ?? 0) === 0 ? 'En rupture' : ((int) ($product['quantite_en_stock'] ?? 0) <= (int) ($product['seuil_alerte_stock'] ?? 0) ? 'Sous le seuil' : 'Disponible') ?></span></dd>
                    <dt>Marque</dt><dd><?= $h($product['marque'] ?? '—') ?></dd>
                    <dt>Description</dt><dd><?= nl2br($h($product['description'] ?? '—')) ?></dd>
                </dl>
                <div class="actions">
                    <a class="button secondary" href="<?= $h($return_url) ?>">Retour aux produits</a>
                    <?php if ($can_manage): ?>
                        <a class="button" href="<?= $h($base_url) ?>produits/<?= (int) ($product['id'] ?? 0) ?>/modifier">Modifier le produit</a>
                        <form method="post" action="<?= $h($base_url) ?>produits/<?= (int) ($product['id'] ?? 0) ?>/supprimer" data-single-submit data-confirm="Supprimer ce produit du catalogue ? Les informations enregistrées dans les commandes seront conservées.">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                            <button class="button button-danger" type="submit">Supprimer le produit</button>
                            <span class="visually-hidden" data-submit-status aria-live="polite"></span>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <?php if ($can_manage): ?>
        <script nonce="<?= $h($csp_nonce ?? '') ?>">
            document.querySelectorAll('[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); return; }
                    var button = form.querySelector('button[type="submit"]');
                    var status = form.querySelector('[data-submit-status]');
                    if (button.disabled) { event.preventDefault(); return; }
                    button.disabled = true;
                    button.textContent = 'Suppression…';
                    if (status) status.textContent = 'Suppression du produit en cours…';
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
