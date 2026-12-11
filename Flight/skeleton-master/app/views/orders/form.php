<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$values = $values ?? ['client_id' => '', 'notes' => '', 'lines' => []];
$order = $order ?? null;
$editing = $order !== null;
$pageTitle = $editing ? 'Modifier les articles' : 'Nouvelle commande';
$formAction = $editing ? $base_url . 'commandes/' . (int) $order['id'] . '/modifier' : '';
$lines = $values['lines'] ?? [];
while (count($lines) < 4) { $lines[] = ['product_id' => '', 'quantity' => '1']; }
$errors = $errors ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title><?= $h($pageTitle) ?> — ElectroBoutique</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>commandes">Commandes</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $h($pageTitle) ?></span></nav>
        <section class="panel form-panel"><p class="eyebrow">Ventes</p><h1><?= $h($pageTitle) ?><?= $editing ? ' — ' . $h($order['numero']) : '' ?></h1><p class="muted">Le serveur vérifie le stock et recalcule le total à partir des lignes enregistrées. Les prix des articles sont enregistrés à la mise à jour.</p>
            <?php if ($message): ?><p class="form-error" role="alert"><?= $h($message) ?></p><?php endif; ?>
            <?php if (isset($errors['lines'])): ?><p class="form-error" role="alert"><?= $h($errors['lines']) ?></p><?php endif; ?>
            <?php if (!$clients): ?><div class="empty-state" role="status"><h2>Aucun client disponible</h2><p>Ajoutez un client avant de créer une commande.</p><a class="button" href="<?= $h($base_url) ?>clients/nouveau">Créer un client</a></div>
            <?php elseif (!$products): ?><div class="empty-state" role="status"><h2>Aucun produit disponible</h2><p>Ajoutez un produit avec du stock avant de créer une commande.</p><a class="button" href="<?= $h($base_url) ?>produits">Voir le catalogue</a></div>
            <?php else: ?>
                <form class="record-form" method="post" action="<?= $h($formAction) ?>" data-order-form>
                    <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><input type="hidden" name="form_token" value="<?= $h($form_token) ?>">
                    <?php if ($editing): ?><p><strong>Client :</strong> <?= $h($order['client_nom'] . ' ' . $order['client_prenom']) ?> (le client d’une commande existante ne peut pas être remplacé)</p><input type="hidden" name="client_id" value="<?= (int) $order['client_id'] ?>"><?php else: ?><div class="form-field"><label for="client_id">Client</label><select id="client_id" name="client_id" required aria-invalid="<?= isset($errors['client_id']) ? 'true' : 'false' ?>"<?= isset($errors['client_id']) ? ' aria-describedby="client_id-error"' : '' ?>><option value="">Sélectionner un client</option><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>"<?= (string) $values['client_id'] === (string) $client['id'] ? ' selected' : '' ?>><?= $h($client['nom'] . ' ' . $client['prenom']) ?></option><?php endforeach; ?></select><?php if (isset($errors['client_id'])): ?><small class="field-error" id="client_id-error" role="alert"><?= $h($errors['client_id']) ?></small><?php endif; ?></div><?php endif; ?>
                    <fieldset class="order-fieldset"><legend>Produits commandés</legend><p class="field-help">Choisissez un produit et une quantité. Le stock est revérifié au moment de l’enregistrement.</p><div class="order-lines">
                        <?php foreach ($lines as $index => $line): ?>
                            <fieldset class="order-line"><legend>Article <?= (int) $index + 1 ?></legend><div class="form-field"><label for="product-<?= (int) $index ?>">Produit</label><select id="product-<?= (int) $index ?>" name="lines[<?= (int) $index ?>][product_id]"<?= isset($errors['line_' . $index]) ? ' aria-describedby="line-' . (int) $index . '-error" aria-invalid="true"' : '' ?>><option value="">Choisir un produit</option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>" data-price="<?= (int) $product['prix'] ?>" data-stock="<?= (int) $product['quantite_en_stock'] ?>"<?= (string) ($line['product_id'] ?? '') === (string) $product['id'] ? ' selected' : '' ?>><?= $h($product['nom'] . ' — ' . $product['reference'] . ' (' . $product['quantite_en_stock'] . ' en stock)') ?></option><?php endforeach; ?></select></div><div class="form-field"><label for="quantity-<?= (int) $index ?>">Quantité</label><input id="quantity-<?= (int) $index ?>" type="number" min="1" step="1" name="lines[<?= (int) $index ?>][quantity]" value="<?= $h($line['quantity'] ?? '1') ?>"<?= isset($errors['line_' . $index]) ? ' aria-describedby="line-' . (int) $index . '-error" aria-invalid="true"' : '' ?>></div><?php if (isset($errors['line_' . $index])): ?><small class="field-error" id="line-<?= (int) $index ?>-error" role="alert"><?= $h($errors['line_' . $index]) ?></small><?php endif; ?></fieldset>
                        <?php endforeach; ?>
                    </div></fieldset>
                    <div class="form-field"><label for="notes">Notes <span class="field-help">(facultatif)</span></label><textarea id="notes" name="notes" rows="4" maxlength="2000"<?= isset($errors['notes']) ? ' aria-describedby="notes-error" aria-invalid="true"' : '' ?>><?= $h($values['notes'] ?? '') ?></textarea><?php if (isset($errors['notes'])): ?><small class="field-error" id="notes-error" role="alert"><?= $h($errors['notes']) ?></small><?php endif; ?></div>
                    <div class="actions"><button class="button" type="submit"><?= $editing ? 'Enregistrer les articles' : 'Créer la commande' ?></button><a class="button secondary" href="<?= $h($editing ? $base_url . 'commandes/' . (int) $order['id'] : $base_url . 'commandes') ?>">Annuler</a></div>
                </form>
            <?php endif; ?>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">document.querySelectorAll('[data-order-form]').forEach(function(form){form.addEventListener('submit',function(){var button=form.querySelector('button[type="submit"]');if(button.disabled)return;button.disabled=true;button.textContent='Enregistrement…';});});</script>
</body>
</html>
