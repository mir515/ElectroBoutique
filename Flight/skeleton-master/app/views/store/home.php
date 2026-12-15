<?php

$user = $user ?? null;
$quick_links = $quick_links ?? [];
$navigation = $navigation ?? [];
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$notice = $notice ?? '';
$products = $products ?? [];
$customer = is_array($user) && strtolower((string) ($user['role'] ?? '')) === 'utilisateur';
$can_manage = is_array($user) && in_array(strtolower((string) ($user['role'] ?? '')), ['gestionnaire', 'administrateur'], true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Accueil — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <section class="hero-panel<?= $user === null || $customer ? ' storefront-hero' : '' ?>">
            <?php if ($notice !== ""): ?><p class="form-notice" role="status"><strong>Information :</strong> <?= htmlspecialchars($notice, ENT_QUOTES) ?></p><?php endif; ?>
            <p class="eyebrow"><?= $user === null || $customer ? 'Matériel électrique sélectionné avec soin' : 'Espace de gestion' ?></p>
            <?php if ($customer): ?>
                <h1>Bienvenue chez ElectroBoutique<?= isset($user['prenom']) ? ', ' . htmlspecialchars($user['prenom'], ENT_QUOTES) : '' ?></h1>
                <p class="hero-copy">Parcourez notre sélection de produits électriques.</p>
            <?php elseif (is_array($user)): ?>
                <h1>Bienvenue<?= isset($user['prenom']) ? ', ' . htmlspecialchars($user['prenom'], ENT_QUOTES) : '' ?></h1>
                <p class="hero-copy">Retrouvez les outils ElectroBoutique autorisés pour votre compte.</p>
                <?php if (!empty($quick_links)): ?>
                    <div class="link-grid" aria-label="Accès rapides">
                        <?php foreach ($quick_links as $item): ?>
                            <a class="link-card" href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES) ?>">
                                <span><?= htmlspecialchars($item['label'] ?? '', ENT_QUOTES) ?></span><span aria-hidden="true">→</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h1>Le matériel électrique pour vos projets</h1>
                <p class="hero-copy">Découvrez les produits disponibles chez ElectroBoutique. Connectez-vous pour consulter leur fiche détaillée.</p>
            <?php endif; ?>
        </section>

        <section class="storefront-catalogue" id="catalogue" aria-labelledby="catalogue-title">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">Sélection ElectroBoutique</p>
                    <h2 id="catalogue-title">Nos produits</h2>
                    <p class="muted"><?= count($products) ?> produit<?= count($products) === 1 ? '' : 's' ?> à découvrir</p>
                </div>
            </div>

            <?php if (!$products): ?>
                <div class="empty-state">
                    <h3>Le catalogue se prépare</h3>
                    <p>Les produits disponibles apparaîtront ici très bientôt.</p>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <article class="product-card">
                            <a class="product-card-link" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>produits/<?= (int) $product['id'] ?>" aria-label="Voir la fiche de <?= htmlspecialchars($product['nom'], ENT_QUOTES) ?>">
                                <div class="product-card-top" aria-hidden="true"><span>EB</span></div>
                                <div class="product-card-content">
                                    <p class="product-category"><?= htmlspecialchars($product['categorie_nom'] ?? 'Équipement électrique', ENT_QUOTES) ?></p>
                                    <h3><?= htmlspecialchars($product['nom'], ENT_QUOTES) ?></h3>
                                    <?php if (!empty($product['marque'])): ?><p class="product-brand"><?= htmlspecialchars($product['marque'], ENT_QUOTES) ?></p><?php endif; ?>
                                    <?php if (!empty($product['description'])): ?><p class="product-description"><?= htmlspecialchars($product['description'], ENT_QUOTES) ?></p><?php endif; ?>
                                    <div class="product-card-bottom">
                                        <p class="product-price"><span>Prix indicatif</span><strong><?= number_format((int) $product['prix'], 0, ',', ' ') ?></strong></p>
                                        <span class="status-badge <?= (int) $product['quantite_en_stock'] > 0 ? 'is-active' : 'is-inactive' ?>"><?= (int) $product['quantite_en_stock'] > 0 ? 'Disponible' : 'Indisponible' ?></span>
                                    </div>
                                </div>
                            </a>
                            <?php if ($can_manage && (int) $product['quantite_en_stock'] > 0): ?>
                                <div class="product-card-actions"><a class="button" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>commandes/nouvelle?produit=<?= (int) $product['id'] ?>">Créer une commande</a></div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
