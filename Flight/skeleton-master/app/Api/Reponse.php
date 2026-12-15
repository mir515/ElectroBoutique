<?php

declare(strict_types=1);

namespace App\Api;

/** Réponses JSON communes aux webservices. */
class Reponse
{
    /** @param mixed $data */
    public static function ok($data, int $code = 200): void
    {
        \Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        \Flight::json(['erreur' => $message], $code);
    }
}
