<?php

declare(strict_types=1);

namespace App\Api\V2;

class CommandePresenterV2
{
    /** @param array<string,mixed> $commande
     *  @return array<string,mixed>
     */
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => (string) $commande['client'],
            'montant' => [
                'valeur' => (int) $commande['montant'],
                'devise' => 'MGA',
            ],
            'statut' => (string) $commande['statut'],
            'date_commande' => substr((string) $commande['date_commande'], 0, 10),
        ];
    }
}
