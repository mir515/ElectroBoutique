<?php

declare(strict_types=1);

namespace App\Api\V1;

class CommandePresenterV1
{
    /** @param array<string,mixed> $commande
     *  @return array<string,mixed>
     */
    public static function presenter(array $commande): array
    {
        return $commande;
    }
}
