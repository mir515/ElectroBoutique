<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css">
    <title>Catégories — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= $h($base_url) ?>">Accueil</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page">Catégories</span>
        </nav>
        <section class="panel">
            <div class="page-heading"><div><p class="eyebrow">Catalogue</p><h1>Catégories</h1><p class="muted">Classez les produits et consultez les articles associés.</p></div><a class="button" href="<?= $h($base_url) ?>categories/nouvelle">Ajouter une catégorie</a></div>
            <?php if ($notice): ?><p class="form-notice" role="status"><?= $h($notice) ?></p><?php endif; ?>
            <?php if (!$categories): ?>
                <div class="empty-state" role="status"><h2>Aucune catégorie pour le moment</h2><p>Créez une catégorie pour organiser le catalogue.</p><a class="button secondary" href="<?= $h($base_url) ?>categories/nouvelle">Créer la première catégorie</a></div>
            <?php else: ?>
                <div class="table-wrap" role="region" aria-label="Liste des catégories" tabindex="0"><table><thead><tr><th scope="col">Nom</th><th scope="col">Produits</th><th scope="col">Actions</th></tr></thead><tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr><td><a href="<?= $h($base_url) ?>categories/<?= (int) $category['id'] ?>"><?= $h($category['nom']) ?></a></td><td><?= (int) $category['nombre_produits'] ?></td><td class="table-actions"><a href="<?= $h($base_url) ?>categories/<?= (int) $category['id'] ?>/modifier">Modifier</a><form method="post" data-single-submit data-confirm="Placer cette catégorie dans la corbeille ? Les catégories utilisées ne peuvent pas être archivées." action="<?= $h($base_url) ?>categories/<?= (int) $category['id'] ?>/supprimer"><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><button class="button button-danger" type="submit">Supprimer</button></form></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">
        document.querySelectorAll('[data-single-submit]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.hasAttribute('data-confirm') && !window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); return; }
                var button = form.querySelector('button[type="submit"]');
                if (button.disabled) { event.preventDefault(); return; }
                button.disabled = true; button.textContent = 'Suppression…';
            });
        });
    </script>
</body>
</html>
