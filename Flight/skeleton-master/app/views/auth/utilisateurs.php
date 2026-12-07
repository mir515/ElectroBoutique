<?php

$users = $users ?? [];
$roles = $roles ?? [];
$base_url = $base_url ?? '/';
$csrf_token = $csrf_token ?? '';
$navigation = $navigation ?? [];
$user = $user ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>css/app.css">
    <title>Comptes utilisateurs — ElectroBoutique</title>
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
            <p class="eyebrow">Administration</p>
            <h1>Comptes utilisateurs</h1>
            <?php if (empty($users)): ?>
                <p class="muted">Aucun compte utilisateur n’est enregistré.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Nom</th><th>Adresse e-mail</th><th>État</th><th>Rôle</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $account): ?>
                            <tr>
                                <td><a href="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs/<?= (int) $account['id'] ?>"><?= htmlspecialchars($account['prenom'] . ' ' . $account['nom'], ENT_QUOTES) ?></a></td>
                                <td><?= htmlspecialchars($account['adresse_email'], ENT_QUOTES) ?></td>
                                <td><span class="status-badge <?= (int) $account['actif'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int) $account['actif'] === 1 ? 'Actif' : 'Désactivé' ?></span></td>
                                <td><?= htmlspecialchars($account['role'], ENT_QUOTES) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                            <input type="hidden" name="action" value="role">
                                            <label class="visually-hidden" for="role-<?= (int) $account['id'] ?>">Rôle de <?= htmlspecialchars($account['prenom'], ENT_QUOTES) ?></label>
                                            <select id="role-<?= (int) $account['id'] ?>" name="role_id">
                                                <?php foreach ($roles as $role): ?>
                                                    <option value="<?= (int) $role['id'] ?>"<?= (int) $role['id'] === (int) $account['role_id'] ? ' selected' : '' ?>><?= htmlspecialchars($role['libelle'], ENT_QUOTES) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit">Modifier le rôle</button>
                                        </form>
                                        <form method="post" action="<?= htmlspecialchars($base_url, ENT_QUOTES) ?>utilisateurs">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                            <?php $action = (int) $account['actif'] === 1 ? 'desactiver' : 'activer'; ?>
                                            <input type="hidden" name="action" value="<?= $action ?>">
                                            <button type="submit" class="<?= $action === 'desactiver' ? 'button-danger' : '' ?>"><?= $action === 'activer' ? 'Activer' : 'Désactiver' ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
