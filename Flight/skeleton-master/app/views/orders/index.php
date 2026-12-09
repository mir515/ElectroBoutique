<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$filters = $filters ?? [];
$page_urls = $page_urls ?? [];
$params = [];
foreach (['q' => 'q', 'client' => 'client', 'status' => 'statut', 'from' => 'du', 'to' => 'au', 'tri' => 'tri', 'sens' => 'sens', 'page' => 'page'] as $key => $name) {
    $value = $filters[$key] ?? '';
    if ($value !== '' && $value !== 0 && !($key === 'page' && $value === 1) && !(($key === 'tri' && $value === 'date') || ($key === 'sens' && $value === 'desc'))) { $params[$name] = $value; }
}
$stateQuery = $params ? '?' . http_build_query($params) : '';
$hasFilters = ($filters['q'] ?? '') !== '' || !empty($filters['client']) || !empty($filters['status']) || ($filters['from'] ?? '') !== '' || ($filters['to'] ?? '') !== '';
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title>Commandes — ElectroBoutique</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>">Accueil</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page">Commandes</span></nav>
        <section class="panel"><div class="page-heading"><div><p class="eyebrow">Ventes</p><h1>Commandes</h1><p class="muted" role="status" aria-live="polite"><?= (int) $total ?> résultat(s)</p></div><a class="button" href="<?= $h($base_url) ?>commandes/nouvelle">Créer une commande</a></div>
            <?php if ($notice): ?><p class="form-notice" role="status"><?= $h($notice) ?></p><?php endif; ?>
            <form class="filter-form" method="get" action="<?= $h($base_url) ?>commandes" data-loading-form>
                <div class="filter-field filter-search"><label for="q">Recherche</label><input id="q" name="q" type="search" value="<?= $h($filters['q']) ?>" placeholder="Numéro ou client"></div>
                <div class="filter-field"><label for="client">Client</label><select id="client" name="client"><option value="0">Tous les clients</option><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>"<?= (int) $filters['client'] === (int) $client['id'] ? ' selected' : '' ?>><?= $h($client['nom'] . ' ' . $client['prenom']) ?></option><?php endforeach; ?></select></div>
                <div class="filter-field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="0">Tous les statuts</option><?php foreach ($statuses as $status): ?><option value="<?= (int) $status['id'] ?>"<?= (int) $filters['status'] === (int) $status['id'] ? ' selected' : '' ?>><?= $h($status['libelle']) ?></option><?php endforeach; ?></select></div>
                <div class="filter-field"><label for="du">Du</label><input id="du" type="date" name="du" value="<?= $h($filters['from']) ?>"></div><div class="filter-field"><label for="au">Au</label><input id="au" type="date" name="au" value="<?= $h($filters['to']) ?>"></div>
                <div class="filter-field"><label for="tri">Trier par</label><select id="tri" name="tri"><?php foreach (['date' => 'Date', 'numero' => 'Numéro', 'client' => 'Client', 'total' => 'Total'] as $key => $label): ?><option value="<?= $h($key) ?>"<?= $filters['tri'] === $key ? ' selected' : '' ?>><?= $h($label) ?></option><?php endforeach; ?></select></div>
                <div class="filter-field"><label for="sens">Ordre</label><select id="sens" name="sens"><option value="desc"<?= $filters['sens'] === 'desc' ? ' selected' : '' ?>>Décroissant</option><option value="asc"<?= $filters['sens'] === 'asc' ? ' selected' : '' ?>>Croissant</option></select></div>
                <div class="filter-actions"><button class="button" type="submit">Appliquer les filtres</button><span class="visually-hidden" data-loading-message aria-live="polite"></span><a class="button secondary" href="<?= $h($base_url) ?>commandes">Effacer</a></div>
            </form>
            <?php if (!$orders): ?><div class="empty-state" role="status"><h2><?= $hasFilters ? 'Aucune commande ne correspond aux critères' : 'Aucune commande pour le moment' ?></h2><p><?= $hasFilters ? 'Modifiez votre recherche ou retirez les filtres pour afficher les commandes.' : 'Créez une commande pour commencer à suivre les ventes.' ?></p><?php if ($hasFilters): ?><a class="button secondary" href="<?= $h($base_url) ?>commandes">Effacer les filtres</a><?php else: ?><a class="button" href="<?= $h($base_url) ?>commandes/nouvelle">Créer une commande</a><?php endif; ?></div>
            <?php else: ?><div class="table-wrap" role="region" aria-label="Liste des commandes" tabindex="0"><table><thead><tr><th scope="col">Numéro</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col">Statut</th><th scope="col">Total</th><th scope="col">Action</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td><strong><?= $h($order['numero']) ?></strong></td><td><?= $h($order['prenom'] . ' ' . $order['nom']) ?></td><td><?= $h($order['date_commande']) ?></td><td><span class="status-badge <?= $order['statut'] === 'Annulée' ? 'is-inactive' : 'is-active' ?>"><?= $h($order['statut']) ?></span></td><td><?= number_format((int) $order['montant'], 0, ',', ' ') ?> Ar</td><td><a href="<?= $h($base_url) ?>commandes/<?= (int) $order['id'] ?><?= $stateQuery ?>">Voir le détail</a></td></tr><?php endforeach; ?></tbody></table></div>
                <?php if ($pages > 1): ?><nav class="pagination" aria-label="Pagination des commandes"><span>Page <?= (int) $filters['page'] ?> sur <?= (int) $pages ?></span><?php if ($filters['page'] > 1): ?><a class="button secondary" rel="prev" href="<?= $h($page_urls[$filters['page'] - 1]) ?>">Précédente</a><?php endif; ?><?php if ($filters['page'] < $pages): ?><a class="button secondary" rel="next" href="<?= $h($page_urls[$filters['page'] + 1]) ?>">Suivante</a><?php endif; ?></nav><?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">document.querySelectorAll('[data-loading-form]').forEach(function(form){form.addEventListener('submit',function(){var button=form.querySelector('button[type="submit"]');var status=form.querySelector('[data-loading-message]');if(button.disabled)return;button.disabled=true;button.textContent='Chargement…';if(status)status.textContent='Chargement des commandes…';});});</script>
</body>
</html>
