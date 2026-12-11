<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$values = $values ?? [];
$errors = $errors ?? [];
$fields = ['reference' => 'Référence', 'nom' => 'Nom', 'marque' => 'Marque', 'unite' => 'Unité', 'prix' => 'Prix (Ar)', 'quantite_en_stock' => 'Quantité en stock', 'seuil_alerte_stock' => 'Seuil minimal'];
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title><?= $h($page_title) ?> — ElectroBoutique</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>produits">Produits</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $h($page_title) ?></span></nav>
        <section class="panel form-panel"><p class="eyebrow">Catalogue</p><h1><?= $h($page_title) ?></h1><p class="muted">Les champs signalés sont vérifiés avant l’enregistrement.</p>
            <?php if ($message): ?><p class="form-error" role="alert"><?= $h($message) ?></p><?php endif; ?>
            <?php if ($errors): ?><p class="form-error" role="alert">Le produit n’a pas été enregistré. Corrigez les champs signalés.</p><?php endif; ?>
            <form class="record-form" method="post" data-single-submit data-offline-form>
                <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p><button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                <div class="form-grid">
                    <?php foreach ($fields as $key => $label): ?>
                        <div class="form-field"><label for="<?= $h($key) ?>"><?= $h($label) ?></label><input id="<?= $h($key) ?>" name="<?= $h($key) ?>" value="<?= $h($values[$key] ?? '') ?>" <?= in_array($key, ['prix', 'quantite_en_stock', 'seuil_alerte_stock'], true) ? 'inputmode="numeric"' : '' ?> <?= in_array($key, ['reference', 'nom', 'prix', 'quantite_en_stock', 'seuil_alerte_stock'], true) ? 'required' : '' ?> aria-invalid="<?= isset($errors[$key]) ? 'true' : 'false' ?>"<?= isset($errors[$key]) ? ' aria-describedby="' . $h($key) . '-error"' : '' ?>><?php if (isset($errors[$key])): ?><span class="field-error" id="<?= $h($key) ?>-error" role="alert"><?= $h($errors[$key]) ?></span><?php endif; ?></div>
                    <?php endforeach; ?>
                    <div class="form-field"><label for="categorie_id">Catégorie</label><select id="categorie_id" name="categorie_id" aria-invalid="<?= isset($errors['categorie_id']) ? 'true' : 'false' ?>"<?= isset($errors['categorie_id']) ? ' aria-describedby="categorie_id-error"' : '' ?>><option value="">Sans catégorie</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"<?= (string) ($values['categorie_id'] ?? '') === (string) $category['id'] ? ' selected' : '' ?>><?= $h($category['nom']) ?></option><?php endforeach; ?></select><?php if (isset($errors['categorie_id'])): ?><span class="field-error" id="categorie_id-error" role="alert"><?= $h($errors['categorie_id']) ?></span><?php endif; ?></div>
                    <div class="form-field form-field-wide"><label for="description">Description <span class="field-help">(facultatif)</span></label><textarea id="description" name="description" rows="4"><?= $h($values['description'] ?? '') ?></textarea></div>
                </div>
                <div class="actions"><button class="button" type="submit">Enregistrer le produit</button><a class="button secondary" href="<?= $h($base_url) ?>produits">Annuler</a></div>
            </form>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">document.querySelectorAll('[data-single-submit]').forEach(function(form){form.addEventListener('submit',function(){var button=form.querySelector('button[type="submit"]');if(button.disabled)return;button.disabled=true;button.textContent='Enregistrement…';});});</script>
</body>
</html>
