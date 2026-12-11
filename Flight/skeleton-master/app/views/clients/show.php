<?php
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$orders = $orders ?? [];
$client = $client ?? [];
$notice = $notice ?? '';
$list_url = $list_url ?? ($base_url . 'clients');
$edit_url = $edit_url ?? ($base_url . 'clients');
$delete_url = $delete_url ?? ($base_url . 'clients');
$can_delete = $can_delete ?? false;
$new_order_url = $new_order_url ?? ($base_url . 'commandes/nouvelle');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Fiche client — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= htmlspecialchars($list_url, ENT_QUOTES) ?>">Clients</a>
            <span class="breadcrumbs-separator" aria-hidden="true">/</span>
            <span aria-current="page">Fiche client</span>
        </nav>
        <?php if ($notice !== ''): ?><p class="form-notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES) ?></p><?php endif; ?>
        <section class="panel profile-card">
            <div class="section-heading">
                <div><p class="eyebrow">Relation client</p><h1><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom'], ENT_QUOTES) ?></h1><p class="muted">Client depuis le <?= htmlspecialchars($client['date_creation'], ENT_QUOTES) ?></p></div>
                <div class="actions compact-actions">
                    <a class="button secondary" href="<?= htmlspecialchars($list_url, ENT_QUOTES) ?>">Retour à la liste</a>
                    <a class="button" href="<?= htmlspecialchars($edit_url, ENT_QUOTES) ?>">Modifier</a>
                    <a class="button" href="<?= htmlspecialchars($new_order_url, ENT_QUOTES) ?>">Créer une commande pour ce client</a>
                </div>
            </div>
            <dl class="detail-list">
                <dt>Adresse e-mail</dt><dd><?= htmlspecialchars($client['adresse_email'] ?? 'Non renseignée', ENT_QUOTES) ?></dd>
                <dt>Téléphone</dt><dd><?= htmlspecialchars($client['telephone'] ?? 'Non renseigné', ENT_QUOTES) ?></dd>
                <dt>Adresse</dt><dd><?= htmlspecialchars($client['adresse'] ?? 'Non renseignée', ENT_QUOTES) ?></dd>
                <dt>Ville</dt><dd><?= htmlspecialchars($client['ville'] ?? 'Non renseignée', ENT_QUOTES) ?></dd>
            </dl>
        </section>

        <section class="panel order-history">
            <div class="section-heading"><div><p class="eyebrow">Historique</p><h2>Commandes</h2></div><span class="muted"><?= count($orders) ?> commande<?= count($orders) === 1 ? '' : 's' ?></span></div>
            <?php if (!$orders): ?>
                <p class="empty-inline">Aucune commande n’est encore associée à ce client.</p>
            <?php else: ?>
                <div class="table-wrap" role="region" aria-label="Historique des commandes" tabindex="0">
                    <table>
                        <thead><tr><th>Numéro</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($order['numero'], ENT_QUOTES) ?></strong></td>
                                <td><?= htmlspecialchars($order['date_commande'], ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($order['statut'], ENT_QUOTES) ?></td>
                                <td><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</td>
                                <td><a class="table-link" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>commandes/<?= (int) $order['id'] ?>">Voir la commande</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($can_delete): ?>
            <section class="danger-zone">
                <div><h2>Suppression du client</h2><p>La suppression est impossible tant que ce client possède des commandes.</p></div>
                <?php if ($orders): ?>
                    <button class="button button-danger" type="button" disabled title="Le client possède des commandes">Suppression indisponible</button>
                <?php else: ?>
                    <a class="button button-danger" href="<?= htmlspecialchars($delete_url, ENT_QUOTES) ?>">Supprimer le client</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
