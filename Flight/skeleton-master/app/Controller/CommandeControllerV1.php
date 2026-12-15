<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CommandeModel;

/** Contrôleur de lecture de l'API v1 des commandes. */
class CommandeControllerV1
{
    public function lister(): void
    {
        \Flight::json(CommandeModel::lister());
    }

    /** @param string|int $id */
    public function lire($id): void
    {
        $commande = CommandeModel::trouver((int) $id);

        if ($commande === null) {
            \Flight::json(['error' => 'order_not_found'], 404);
            return;
        }

        \Flight::json($commande);
    }
}
