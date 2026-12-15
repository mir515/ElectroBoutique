<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\V2\CommandePresenterV2;
use App\Model\CommandeModel;

class CommandeControllerV2
{
    public function lister(): void
    {
        $query = \Flight::request()->query->getData();
        $errors = [];
        $page = $this->positiveInteger($query['page'] ?? 1);
        $limite = $this->positiveInteger($query['limite'] ?? 10);
        $statut = $query['statut'] ?? null;

        if ($page === null) {
            $errors['page'] = 'La page doit être un entier positif.';
        }
        if ($limite === null) {
            $errors['limite'] = 'La limite doit être un entier positif.';
        }
        if ($statut !== null && !is_string($statut)) {
            $errors['statut'] = 'Le statut doit être une chaîne de caractères.';
        }
        if ($page !== null && $limite !== null && $page > intdiv(PHP_INT_MAX, $limite)) {
            $errors['page'] = 'La page demandée est trop grande.';
        }

        if ($errors !== [] || $page === null || $limite === null) {
            $this->erreur('VALIDATION', 'Les paramètres de la requête sont invalides.', $errors, 400);
            return;
        }

        $filter = is_string($statut) && trim($statut) !== '' ? trim($statut) : null;
        $offset = ($page - 1) * $limite;
        $rows = CommandeModel::lister($filter, $limite, $offset);
        $data = array_map([CommandePresenterV2::class, 'presenter'], $rows);

        \Flight::json([
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => CommandeModel::compter($filter),
            ],
        ]);
    }

    /** @param mixed $value */
    private function positiveInteger($value): ?int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer !== false && $integer > 0 ? $integer : null;
    }

    /** @param array<string,string> $fields */
    private function erreur(string $code, string $message, array $fields, int $status): void
    {
        \Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) $fields,
            ],
        ], $status);
    }
}
