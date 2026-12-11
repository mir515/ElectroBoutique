<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$base_url = $base_url ?? '/'; $events = $events ?? []; $filters = $filters ?? []; $pages = $pages ?? 1; $page = $page ?? 1; $navigation = $navigation ?? []; $user = $user ?? null; $csrf_token = $csrf_token ?? '';
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title>Journal d’audit — ElectroBoutique</title></head><body>
<?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
<main id="contenu"><nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Journal d’audit</span></nav>
<section class="panel"><p class="eyebrow">Administration</p><h1>Journal d’audit</h1><p class="muted">Les événements ne contiennent ni mot de passe, ni jeton, ni adresse e-mail.</p>
<form method="get" action="<?= $h($base_url) ?>admin/journal" class="filter-form"><div class="form-grid">
<div class="form-field"><label for="action">Action</label><input id="action" name="action" value="<?= $h($filters['action'] ?? '') ?>"></div>
<div class="form-field"><label for="utilisateur">ID utilisateur</label><input id="utilisateur" name="utilisateur" type="number" min="1" value="<?= $h($filters['utilisateur'] ?? '') ?>"></div>
<div class="form-field"><label for="du">Du</label><input id="du" name="du" type="date" value="<?= $h($filters['du'] ?? '') ?>"></div>
<div class="form-field"><label for="au">Au</label><input id="au" name="au" type="date" value="<?= $h($filters['au'] ?? '') ?>"></div></div><button class="button" type="submit">Filtrer</button></form>
<?php if (!$events): ?><p class="empty-state">Aucun événement ne correspond à ces filtres.</p><?php else: ?><div class="table-wrap" role="region" aria-label="Événements du journal" tabindex="0"><table><thead><tr><th scope="col">Date</th><th scope="col">Utilisateur</th><th scope="col">Action</th><th scope="col">Élément</th><th scope="col">Détail</th></tr></thead><tbody>
<?php foreach ($events as $event): ?><tr><td><?= $h($event['date_creation']) ?></td><td><?= $h(trim((string) ($event['prenom'] ?? '') . ' ' . (string) ($event['nom'] ?? '')) ?: 'Compte supprimé') ?> (<?= (int) ($event['utilisateur_id'] ?? 0) ?>)</td><td><?= $h($event['action']) ?></td><td><?= $h($event['type_entite']) ?> #<?= (int) ($event['entite_id'] ?? 0) ?></td><td><?= $h($event['details']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if ($pages > 1): ?><nav aria-label="Pagination du journal"><?php for ($i = 1; $i <= $pages; $i++): $params = array_filter(['action' => $filters['action'] ?? '', 'utilisateur' => $filters['utilisateur'] ?? '', 'du' => $filters['du'] ?? '', 'au' => $filters['au'] ?? '', 'page' => $i], static function ($v): bool { return $v !== '' && $v !== 0; }); ?><a href="<?= $h($base_url) ?>admin/journal?<?= $h(http_build_query($params)) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a> <?php endfor; ?></nav><?php endif; ?>
</section></main><?php include dirname(__DIR__) . '/partials/site-footer.php'; ?></body></html>
