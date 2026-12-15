<?php
$base_url = $base_url ?? '/';
$navigation = $navigation ?? [];
$user = $user ?? null;
$csrf_token = $csrf_token ?? '';
$return = $return ?? [];
$client = $client ?? [];
$has_orders = $has_orders ?? false;
$detail_url = $detail_url ?? ($base_url . 'clients');
$delete_token = $delete_token ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Confirmer la suppression — ElectroBoutique</title>
</head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="<?= htmlspecialchars($detail_url, ENT_QUOTES) ?>">Fiche client</a>
            <span class="breadcrumbs-separator" aria-hidden="true">/</span>
            <span aria-current="page">Confirmation de suppression</span>
        </nav>
        <section class="panel confirmation-card">
            <p class="eyebrow">Confirmation</p>
            <h1>Placer ce client dans la corbeille ?</h1>
            <p>Vous êtes sur le point de supprimer <strong><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom'], ENT_QUOTES) ?></strong>.</p>
            <?php if ($has_orders): ?>
                <p class="form-error" role="alert">Cette suppression est impossible : une ou plusieurs commandes sont associées à ce client. L’historique commercial doit être conservé.</p>
                <a class="button" href="<?= htmlspecialchars($detail_url, ENT_QUOTES) ?>">Retour à la fiche</a>
            <?php else: ?>
                <p class="muted">Le client sera masqué des listes. Un administrateur pourra le restaurer ou le supprimer définitivement depuis la corbeille.</p>
                <form action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>clients/<?= (int) $client['id'] ?>/supprimer" method="post" class="actions">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                    <input type="hidden" name="form_token" value="<?= htmlspecialchars($delete_token, ENT_QUOTES) ?>">
                    <input type="hidden" name="retour_q" value="<?= htmlspecialchars($return['q'] ?? '', ENT_QUOTES) ?>">
                    <input type="hidden" name="retour_ville" value="<?= htmlspecialchars($return['ville'] ?? '', ENT_QUOTES) ?>">
                    <input type="hidden" name="retour_tri" value="<?= htmlspecialchars($return['tri'] ?? 'nom', ENT_QUOTES) ?>">
                    <input type="hidden" name="retour_sens" value="<?= htmlspecialchars($return['sens'] ?? 'asc', ENT_QUOTES) ?>">
                    <input type="hidden" name="retour_page" value="<?= (int) ($return['page'] ?? 1) ?>">
                    <button class="button button-danger" type="submit">Confirmer le déplacement</button>
                    <a class="button secondary" href="<?= htmlspecialchars($detail_url, ENT_QUOTES) ?>">Annuler</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
</body>
</html>
