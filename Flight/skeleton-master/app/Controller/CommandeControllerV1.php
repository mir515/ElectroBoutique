<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\Reponse;
use App\Model\CommandeModel;
use App\Api\V1\CommandePresenterV1;

/** Contrôleur de lecture de l'API v1 des commandes. */
class CommandeControllerV1
{
    public function lister(): void
    {
        $commandes = array_map([CommandePresenterV1::class, 'presenter'], CommandeModel::lister());
        \Flight::json($commandes);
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
    public function creer(): void
    {
        $data = $this->jsonBody();
        if ($data === null || !$this->validCreateData($data)) {
            \Flight::json(['error' => 'invalid_order_data'], 400);
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if ($erreurs) {
            Reponse::erreur($this->messageErreurs($erreurs), 400);
            return;
        }

        try {
            $id = CommandeModel::creer($data);
        } catch (\InvalidArgumentException | \PDOException $exception) {
            \Flight::json(['error' => 'invalid_order_data'], 400);
            return;
        }

        \Flight::response()->header('Location', "/api/v1/commandes/$id");
        \Flight::json(CommandeModel::trouver($id), 201);
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        $orderId = (int) $id;
        $commande = CommandeModel::trouver($orderId);
        if ($commande === null) {
            \Flight::json(['error' => 'order_not_found'], 404);
            return;
        }

        $data = $this->jsonBody();
        if ($data === null || !$this->validUpdateData($data)) {
            \Flight::json(['error' => 'invalid_order_data'], 400);
            return;
        }

        $erreurs = CommandeModel::valider(array_merge($commande, $data));
        if ($erreurs) {
            Reponse::erreur($this->messageErreurs($erreurs), 400);
            return;
        }

        try {
            CommandeModel::modifier($orderId, $data);
        } catch (\InvalidArgumentException | \PDOException $exception) {
            \Flight::json(['error' => 'invalid_order_data'], 400);
            return;
        }

        \Flight::json(CommandeModel::trouver($orderId), 200);
    }

    /** @param string|int $id */
    public function supprimer($id): void
    {
        $orderId = (int) $id;
        if (CommandeModel::trouver($orderId) === null || !CommandeModel::supprimer($orderId)) {
            \Flight::json(['error' => 'order_not_found'], 404);
            return;
        }

        \Flight::response()->status(204);
    }

    /** @return array<string,mixed>|null */
    private function jsonBody(): ?array
    {
        $data = json_decode(\Flight::request()->getBody(), true);
        return is_array($data) ? $data : null;
    }

    /** @param array<string,string> $errors */
    private function messageErreurs(array $errors): string
    {
        $messages = [];
        foreach ($errors as $field => $message) { $messages[] = $field . ' : ' . $message; }
        return implode('; ', $messages);
    }

    /** @param array<string,mixed> $data */
    private function validCreateData(array $data): bool
    {
        return isset($data['numero'], $data['client_id'], $data['statut_id'])
            && is_string($data['numero']) && trim($data['numero']) !== ''
            && filter_var($data['client_id'], FILTER_VALIDATE_INT) !== false
            && (int) $data['client_id'] > 0
            && filter_var($data['statut_id'], FILTER_VALIDATE_INT) !== false
            && (int) $data['statut_id'] > 0;
    }

    /** @param array<string,mixed> $data */
    private function validUpdateData(array $data): bool
    {
        $allowed = ['numero', 'client_id', 'utilisateur_id', 'statut_id', 'date_commande', 'notes', 'date_echeance'];
        $changes = array_intersect(array_keys($data), $allowed);
        if ($changes === []) {
            return false;
        }

        foreach (['client_id', 'statut_id', 'utilisateur_id'] as $field) {
            if (isset($data[$field]) && filter_var($data[$field], FILTER_VALIDATE_INT) === false) {
                return false;
            }
        }
        if (isset($data['numero']) && (!is_string($data['numero']) || trim($data['numero']) === '')) {
            return false;
        }

        return true;
    }
}
