<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/** Writes minimal audit events without credentials, email addresses, or tokens. */
class AuditLogger
{
    /** @var SimplePdo */ private $db;
    /** @var Config */ private $config;

    public function __construct(SimplePdo $db, Config $config)
    {
        $this->db = $db; $this->config = $config;
    }

    public function record(?int $userId, string $action, string $entityType, ?int $entityId, string $details): void
    {
        try {
            $this->db->runQuery(
                'INSERT INTO journal_actions (utilisateur_id,action,type_entite,entite_id,details) VALUES (?,?,?,?,?)',
                [$userId, $action, $entityType, $entityId, $details]
            );
        } catch (\Throwable $exception) {
            if ($this->config->isDebug()) { error_log('[ElectroBoutique][Journal] ' . get_class($exception)); }
        }
    }
}
