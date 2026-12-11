<?php
$h = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$base_url = $base_url ?? '/'; $notice = $notice ?? ''; $token = $token ?? ''; $csrf_token = $csrf_token ?? '';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="<?= $h($base_url) ?>css/app.css"><title>Vérifier l’adresse e-mail — ElectroBoutique</title></head>
<body><?php include dirname(__DIR__) . '/partials/site-header.php'; ?><main id="contenu"><section class="panel"><p class="eyebrow">Sécurité du compte</p><h1>Vérifier l’adresse e-mail</h1>
<?php if ($notice !== ''): ?><p class="form-notice" role="status"><?= $h($notice) ?></p><?php endif; ?>
<?php if ($valid): ?><p>Confirmez que vous avez accès à cette adresse. Le lien est valable 24 heures.</p><form method="post" action="<?= $h($base_url) ?>verifier-adresse"><input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>"><input type="hidden" name="jeton" value="<?= $h($token) ?>"><button class="button" type="submit">Confirmer mon adresse e-mail</button></form>
<?php else: ?><p><a class="button" href="<?= $h($base_url) ?>connexion">Retour à la connexion</a></p><?php endif; ?></section></main><?php include dirname(__DIR__) . '/partials/site-footer.php'; ?></body></html>
