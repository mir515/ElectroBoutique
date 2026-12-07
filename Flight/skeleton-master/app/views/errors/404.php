<?php

$base_url = $base_url ?? '/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Page introuvable — ElectroBoutique</title>
</head>
<body class="error-page">
    <main class="message-card">
        <p class="error-code">404</p>
        <h1>Cette page est introuvable</h1>
        <p>L’adresse demandée n’existe pas ou l’élément n’est plus disponible.</p>
        <a class="button" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>">Retour à l’accueil</a>
    </main>
</body>
</html>
