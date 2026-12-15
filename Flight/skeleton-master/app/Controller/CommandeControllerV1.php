<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\Reponse;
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

    public function routeIntrouvable(): void
    {
        $url = (string) \Flight::request()->url;
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        if (preg_match('#^/api/v1/commandes(?:/[0-9]+)?$#D', $path) === 1) {
            \Flight::response()->header('Allow', 'GET, HEAD, OPTIONS');
            Reponse::erreur('Méthode non autorisée', 405);
            return;
        }

        Reponse::erreur('Route API introuvable', 404);
    }
}
