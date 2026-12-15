<?php

declare(strict_types=1);

namespace App\Model;

/** Accès CRUD à la table commandes pour le TP des webservices. */
class CommandeModel
{
    /** @return array<int,array<string,mixed>> */
    public static function lister(): array
    {
        $pdo = \Flight::db();
        $rows = $pdo->fetchAll('SELECT * FROM commandes ORDER BY id');
        return array_map(static function ($row): array {
            return $row instanceof \flight\util\Collection ? $row->jsonSerialize() : (array) $row;
        }, $rows);
    }

    /** @return array<string,mixed>|null */
    public static function trouver(int $id): ?array
    {
        if ($id < 1) { return null; }
        $pdo = \Flight::db();
        $row = $pdo->fetchRow('SELECT * FROM commandes WHERE id=?', [$id]);
        return $row instanceof \flight\util\Collection ? $row->jsonSerialize() : null;
    }

    /** @param array<string,mixed> $data */
    public static function creer(array $data): int
    {
        foreach (['numero', 'client_id', 'statut_id'] as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new \InvalidArgumentException('Champ obligatoire manquant : ' . $field);
            }
        }

        $pdo = \Flight::db();
        $pdo->runQuery(
            'INSERT INTO commandes (numero,client_id,utilisateur_id,statut_id,notes,cle_soumission,date_echeance)
             VALUES (?,?,?,?,?,?,?)',
            [
                (string) $data['numero'],
                (int) $data['client_id'],
                isset($data['utilisateur_id']) && $data['utilisateur_id'] !== '' ? (int) $data['utilisateur_id'] : null,
                (int) $data['statut_id'],
                isset($data['notes']) && $data['notes'] !== '' ? (string) $data['notes'] : null,
                isset($data['cle_soumission']) && $data['cle_soumission'] !== '' ? (string) $data['cle_soumission'] : null,
                isset($data['date_echeance']) && $data['date_echeance'] !== '' ? (string) $data['date_echeance'] : null,
            ]
        );

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public static function modifier(int $id, array $data): bool
    {
        if ($id < 1) { return false; }

        $allowedFields = ['numero', 'client_id', 'utilisateur_id', 'statut_id', 'date_commande', 'notes', 'cle_soumission', 'date_echeance'];
        $changes = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) { $changes[$field] = $data[$field]; }
        }
        if (!$changes) { return false; }

        $assignments = [];
        $values = [];
        foreach ($changes as $field => $value) {
            $assignments[] = $field . '=?';
            $values[] = $value === '' ? null : $value;
        }
        $values[] = $id;

        $pdo = \Flight::db();
        $statement = $pdo->runQuery('UPDATE commandes SET ' . implode(',', $assignments) . ' WHERE id=?', $values);
        return $statement->rowCount() === 1;
    }

    public static function supprimer(int $id): bool
    {
        if ($id < 1) { return false; }

        $pdo = \Flight::db();
        $statement = $pdo->runQuery(
            'DELETE FROM commandes WHERE id=?
             AND NOT EXISTS (SELECT 1 FROM lignes_commande WHERE commande_id=commandes.id)
             AND NOT EXISTS (SELECT 1 FROM historique_statuts_commande WHERE commande_id=commandes.id)',
            [$id]
        );
        return $statement->rowCount() === 1;
    }
}
