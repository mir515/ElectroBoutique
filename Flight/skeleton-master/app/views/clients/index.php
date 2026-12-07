<?php
$filters = $filters ?? [];
$clients = $clients ?? [];
$page_urls = $page_urls ?? [];
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$notice = $notice ?? '';
$total = $total ?? 0;
$pages = $pages ?? 1;
$new_url = $new_url ?? ($base_url . 'clients/nouveau');
$state = array_filter(['q' => $filters['q'] ?? '', 'ville' => $filters['ville'] ?? '', 'tri' => $filters['tri'] ?? '', 'sens' => $filters['sens'] ?? '', 'page' => ($filters['page'] ?? 1) > 1 ? $filters['page'] : null], static function ($value) { return $value !== null && $value !== ''; });
$stateQuery = $state ? '?' . http_build_query($state) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Clients — ElectroBoutique</title>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">ElectroBoutique</a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php foreach ($navigation as $item): ?>
                <a href="<?= htmlspecialchars($item['url'] ?? '', ENT_QUOTES) ?>"<?= !empty($item['active']) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'] ?? '', ENT_QUOTES) ?></a>
            <?php endforeach; ?>
            <?php if (is_array($user)): ?>
                <form class="logout-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                    <button class="logout-button" type="submit">Déconnexion</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <section class="panel">
            <div class="section-heading">
                <div><p class="eyebrow">Relation client</p><h1>Clients</h1><p class="muted"><?= (int) $total ?> client<?= (int) $total > 1 ? 's' : '' ?> trouvé<?= (int) $total > 1 ? 's' : '' ?></p></div>
                <a class="button" href="<?= htmlspecialchars($new_url, ENT_QUOTES) ?>">Ajouter un client</a>
            </div>
            <?php if ($notice !== ''): ?><p class="form-notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES) ?></p><?php endif; ?>

            <form class="filter-form" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>clients" method="get">
                <div class="filter-field filter-search">
                    <label for="q">Recherche</label>
                    <input id="q" type="search" name="q" value="<?= htmlspecialchars($filters['q'] ?? '', ENT_QUOTES) ?>" placeholder="Nom, e-mail, téléphone, adresse…">
                </div>
                <div class="filter-field">
                    <label for="ville">Ville</label>
                    <input id="ville" type="search" name="ville" value="<?= htmlspecialchars($filters['ville'] ?? '', ENT_QUOTES) ?>" placeholder="Toutes les villes">
                </div>
                <div class="filter-field">
                    <label for="tri">Trier par</label>
                    <select id="tri" name="tri">
                        <option value="nom"<?= $filters['tri'] === 'nom' ? ' selected' : '' ?>>Nom</option>
                        <option value="email"<?= $filters['tri'] === 'email' ? ' selected' : '' ?>>E-mail</option>
                        <option value="ville"<?= $filters['tri'] === 'ville' ? ' selected' : '' ?>>Ville</option>
                        <option value="creation"<?= $filters['tri'] === 'creation' ? ' selected' : '' ?>>Date d’ajout</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="sens">Ordre</label>
                    <select id="sens" name="sens">
                        <option value="asc"<?= $filters['sens'] === 'asc' ? ' selected' : '' ?>>Croissant</option>
                        <option value="desc"<?= $filters['sens'] === 'desc' ? ' selected' : '' ?>>Décroissant</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="button" type="submit">Appliquer</button>
                    <a class="button secondary" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>clients">Effacer</a>
                </div>
            </form>

            <?php if ((int) $total === 0 && ($filters['q'] !== '' || $filters['ville'] !== '')): ?>
                <div class="empty-state"><h2>Aucun résultat</h2><p>Essayez de modifier ou d’effacer vos critères de recherche.</p></div>
            <?php elseif ((int) $total === 0): ?>
                <div class="empty-state"><h2>Aucun client pour le moment</h2><p>Ajoutez un client pour commencer à suivre ses commandes.</p><a class="button" href="<?= htmlspecialchars($new_url, ENT_QUOTES) ?>">Ajouter le premier client</a></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Client</th><th>Adresse e-mail</th><th>Téléphone</th><th>Ville</th><th>Ajouté le</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($clients as $client): ?>
                            <?php $detailUrl = $base_url . 'clients/' . (int) $client['id'] . $stateQuery; ?>
                            <tr>
                                <td><a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES) ?>"><strong><?= htmlspecialchars($client['nom'] . ' ' . $client['prenom'], ENT_QUOTES) ?></strong></a></td>
                                <td><?= htmlspecialchars($client['adresse_email'] ?? '—', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($client['telephone'] ?? '—', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($client['ville'] ?? '—', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($client['date_creation'], ENT_QUOTES) ?></td>
                                <td><a class="table-link" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES) ?>">Voir la fiche</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ((int) $pages > 1): ?>
                    <nav class="pagination" aria-label="Pagination des clients">
                        <?php if ((int) $filters['page'] > 1): ?><a class="button secondary" href="<?= htmlspecialchars($page_urls[(int) $filters['page'] - 1], ENT_QUOTES) ?>">Précédente</a><?php endif; ?>
                        <span>Page <?= (int) $filters['page'] ?> sur <?= (int) $pages ?></span>
                        <?php if ((int) $filters['page'] < (int) $pages): ?><a class="button secondary" href="<?= htmlspecialchars($page_urls[(int) $filters['page'] + 1], ENT_QUOTES) ?>">Suivante</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
