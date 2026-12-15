<?php

declare(strict_types=1);

namespace App\Model;

/** Accès CRUD à la table commandes pour le TP des webservices. */
class CommandeModel
{
    /** @return array<int,array<string,mixed>> */
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $pdo = \Flight::db();
        // Keep the original no-argument result intact for API v1.
        if ($statut === null && $limite === null && $decalage === 0) {
            $rows = $pdo->fetchAll('SELECT * FROM commandes ORDER BY id');
        } else {
            $where = $statut !== null ? ' WHERE LOWER(s.libelle)=LOWER(?)' : '';
            $params = $statut !== null ? [$statut] : [];
            $sql = 'SELECT c.id,TRIM(cl.prenom || \' \' || cl.nom) AS client,
                           COALESCE(SUM(l.quantite*l.prix_unitaire),0) AS montant,
                           s.libelle AS statut,c.date_commande
                    FROM commandes c
                    JOIN clients cl ON cl.id=c.client_id
                    JOIN statuts_commande s ON s.id=c.statut_id
                    LEFT JOIN lignes_commande l ON l.commande_id=c.id' . $where . '
                    GROUP BY c.id ORDER BY c.date_commande DESC,c.id DESC';
            if ($limite !== null) {
                $sql .= ' LIMIT ? OFFSET ?';
                $params[] = $limite;
                $params[] = $decalage;
            } elseif ($decalage > 0) {
                $sql .= ' LIMIT -1 OFFSET ?';
                $params[] = $decalage;
            }
            $rows = $pdo->fetchAll($sql, $params);
        }

        return array_map(static function ($row): array {
            return $row instanceof \flight\util\Collection ? $row->jsonSerialize() : (array) $row;
        }, $rows);
    }

    public static function compter(?string $statut = null): int
    {
        $pdo = \Flight::db();
        if ($statut === null) {
            $row = $pdo->fetchRow('SELECT COUNT(*) AS total FROM commandes');
        } else {
            $row = $pdo->fetchRow(
                'SELECT COUNT(*) AS total
                 FROM commandes c JOIN statuts_commande s ON s.id=c.statut_id
                 WHERE LOWER(s.libelle)=LOWER(?)',
                [$statut]
            );
        }
        return (int) ($row['total'] ?? 0);
    }

    /** @return array<string,mixed>|null */
    public static function trouver(int $id): ?array
    {
        if ($id < 1) { return null; }
        $pdo = \Flight::db();
        $row = $pdo->fetchRow('SELECT * FROM commandes WHERE id=?', [$id]);
        return $row instanceof \flight\util\Collection ? $row->jsonSerialize() : null;
    }

    /**
     * Valide les champs communs aux formulaires web et à l’API.
     * Le montant n’est pas accepté ici : il est calculé depuis les lignes de commande.
     *
     * @param array<string,mixed> $data
     * @return array<string,string>
     */
    public static function valider(array $data): array
    {
        $erreurs = [];
        $pdo = \Flight::db();

        $clientId = filter_var($data['client_id'] ?? null, FILTER_VALIDATE_INT);
        if ($clientId === false || $clientId < 1 || !$pdo->fetchRow('SELECT id FROM clients WHERE id=? AND deleted_at IS NULL', [$clientId])) {
            $erreurs['client_id'] = 'Sélectionnez un client existant.';
        }

        if (array_key_exists('statut_id', $data)) {
            $statusId = filter_var($data['statut_id'], FILTER_VALIDATE_INT);
            if ($statusId === false || $statusId < 1 || !$pdo->fetchRow('SELECT id FROM statuts_commande WHERE id=?', [$statusId])) {
                $erreurs['statut_id'] = 'Sélectionnez un statut existant.';
            }
        }

        if (array_key_exists('numero', $data) && (!is_string($data['numero']) || trim($data['numero']) === '')) {
            $erreurs['numero'] = 'Le numéro de commande est obligatoire.';
        }

        if (isset($data['utilisateur_id']) && $data['utilisateur_id'] !== '') {
            $userId = filter_var($data['utilisateur_id'], FILTER_VALIDATE_INT);
            if ($userId === false || $userId < 1 || !$pdo->fetchRow('SELECT id FROM utilisateurs WHERE id=?', [$userId])) {
                $erreurs['utilisateur_id'] = 'L’utilisateur associé est introuvable.';
            }
        }

        if (isset($data['notes']) && (!is_string($data['notes']) || strlen($data['notes']) > 2000)) {
            $erreurs['notes'] = 'Les notes ne peuvent pas dépasser 2 000 caractères.';
        }

        $dueDate = $data['date_echeance'] ?? '';
        if ($dueDate !== null && $dueDate !== '' && (!is_string($dueDate) || !self::dateValide($dueDate))) {
            $erreurs['date_echeance'] = 'Saisissez une date d’échéance valide au format AAAA-MM-JJ.';
        }

        return $erreurs;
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

    private static function dateValide(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
