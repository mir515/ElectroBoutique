<?php $h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }; ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title><?= $h($order['numero']) ?> — Commande</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($list_url) ?>">Commandes</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $h($order['numero']) ?></span></nav>
        <?php if ($notice): ?><p class="form-notice" role="status"><?= $h($notice) ?></p><?php endif; ?>
        <section class="panel"><div class="page-heading"><div><p class="eyebrow">Détail de commande</p><h1><?= $h($order['numero']) ?></h1></div><span class="status-badge <?= $order['statut'] === 'Annulée' ? 'is-inactive' : 'is-active' ?>"><?= $h($order['statut']) ?></span></div>
            <dl class="detail-list"><dt>Client</dt><dd><?= $h($order['client_prenom'] . ' ' . $order['client_nom']) ?><?php if ($order['client_email']): ?> · <?= $h($order['client_email']) ?><?php endif; ?></dd><dt>Date</dt><dd><?= $h($order['date_commande']) ?></dd><dt>Date d’échéance</dt><dd><?= $h($order['date_echeance'] ?? '—') ?></dd><dt>Notes</dt><dd><?= nl2br($h($order['notes'] ?? '—')) ?></dd></dl>
            <section class="order-history" aria-labelledby="order-lines-title"><h2 id="order-lines-title">Articles de la commande</h2><div class="table-wrap" role="region" aria-label="Lignes et montants de la commande" tabindex="0"><table><thead><tr><th scope="col">Référence</th><th scope="col">Produit au moment de la commande</th><th scope="col">Quantité</th><th scope="col">Prix unitaire</th><th scope="col">Sous-total</th></tr></thead><tbody><?php foreach ($lines as $line): ?><tr><td><?= $h($line['reference_produit']) ?></td><td><?= $h($line['nom_produit']) ?></td><td><?= (int) $line['quantite'] ?></td><td><?= number_format((int) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td><td><?= number_format((int) $line['quantite'] * (int) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td></tr><?php endforeach; ?><tr class="table-total"><th colspan="4" scope="row">Total de la commande</th><th><?= number_format((int) $total, 0, ',', ' ') ?> Ar</th></tr></tbody></table></div></section>
            <section class="order-history" aria-labelledby="status-history-title"><h2 id="status-history-title">Historique des statuts</h2><?php if (!$status_history): ?><p class="muted">Aucun changement de statut enregistré.</p><?php else: ?><ol class="timeline"><?php foreach ($status_history as $event): ?><li><strong><?= $h($event['ancien_statut'] ?? 'Création') ?> → <?= $h($event['nouveau_statut']) ?></strong><span><?= $h($event['prenom'] ? $event['prenom'] . ' ' . $event['nom'] : 'Compte supprimé ou indisponible') ?></span><time datetime="<?= $h(date('c', strtotime((string) $event['date_changement']) ?: 0)) ?>"><?= $h($event['date_changement']) ?></time></li><?php endforeach; ?></ol><?php endif; ?></section>
            <div class="actions"><a class="button secondary" href="<?= $h($list_url) ?>">Retour à la liste</a>
                <?php if ($can_manage && in_array($order['statut'], ['En attente', 'Confirmée'], true)): ?><a class="button secondary" href="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?>/modifier">Modifier les articles</a><?php endif; ?>
                <?php if ($can_manage && $transitions): ?><form method="post" action="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?>/statut" class="status-transition-form"><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><label for="statut">Faire évoluer le statut</label><select id="statut" name="statut"><?php foreach ($transitions as $transition): ?><option value="<?= $h($transition) ?>"><?= $h($transition) ?></option><?php endforeach; ?></select><button class="button" type="submit">Mettre à jour</button></form><?php endif; ?>
                <?php if ($can_manage && in_array($order['statut'], ['En attente', 'Confirmée'], true)): ?><a class="button button-danger" href="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?>/annuler">Annuler la commande</a><?php endif; ?>
            </div>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
