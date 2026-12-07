<?php

$base_url = $base_url ?? '/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Accès refusé — ElectroBoutique</title>
</head>
<body class="error-page">
    <main class="message-card">
        <p class="error-code">403</p>
        <h1>Accès refusé</h1>
        <p>Votre compte ne dispose pas des droits nécessaires pour consulter cette page.</p>
        <a class="button" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">Retour à l’accueil</a>
    </main>
</body>
</html>
