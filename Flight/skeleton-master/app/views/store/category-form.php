<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$values = $values ?? ['nom' => '', 'description' => ''];
$errors = $errors ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title><?= $h($page_title) ?> — ElectroBoutique</title></head>
<body>
    <?php include dirname(__DIR__) . '/partials/site-header.php'; ?>
    <main id="contenu">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane"><a href="<?= $h($base_url) ?>categories">Catégories</a><span class="breadcrumbs-separator" aria-hidden="true">/</span><span aria-current="page"><?= $h($page_title) ?></span></nav>
        <section class="panel form-panel"><p class="eyebrow">Catalogue</p><h1><?= $h($page_title) ?></h1><p class="muted">Le nom est obligatoire. La description est facultative.</p>
            <?php if ($message): ?><p class="form-error" role="alert"><?= $h($message) ?></p><?php endif; ?>
            <form class="record-form" method="post" data-single-submit data-offline-form>
                <p class="form-notice" role="status" aria-live="polite" data-offline-status hidden></p><button class="button secondary" type="button" data-offline-retry hidden>Réessayer l’envoi</button>
                <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
                <div class="form-field"><label for="nom">Nom</label><input id="nom" name="nom" required maxlength="100" value="<?= $h($values['nom'] ?? '') ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"<?= isset($errors['nom']) ? ' aria-describedby="nom-error"' : '' ?>><?php if (isset($errors['nom'])): ?><span class="field-error" id="nom-error" role="alert"><?= $h($errors['nom']) ?></span><?php endif; ?></div>
                <div class="form-field"><label for="description">Description <span class="field-help">(facultatif)</span></label><textarea id="description" name="description" rows="4"><?= $h($values['description'] ?? '') ?></textarea></div>
                <div class="actions"><button class="button" type="submit">Enregistrer la catégorie</button><a class="button secondary" href="<?= $h($base_url) ?>categories">Annuler</a></div>
            </form>
        </section>
    </main>
    <?php include dirname(__DIR__) . '/partials/site-footer.php'; ?>
    <script nonce="<?= $h($csp_nonce) ?>">document.querySelectorAll('[data-single-submit]').forEach(function(form){form.addEventListener('submit',function(){var button=form.querySelector('button[type="submit"]');if(button.disabled)return;button.disabled=true;button.textContent='Enregistrement…';});});</script>
</body>
</html>
