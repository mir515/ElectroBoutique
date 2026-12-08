<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Checks the live account record and expires inactive authenticated sessions. */
class AuthentificationMiddleware
{
    private const IDLE_TIMEOUT_SECONDS = 1800;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): ?bool
    {
        $sessionUser = $this->session->get('auth_user');
        $lastActivity = $this->session->get('auth_last_activity');
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        $now = time();

        if ($userId < 1 || !is_numeric($lastActivity) || ($now - (int) $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
            $this->expireSession();
            return false;
        }

        $user = $this->db->fetchRow(
            'SELECT u.id, u.prenom, u.nom, u.adresse_email, v.verifie_le, r.libelle AS role
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN verifications_email v ON v.utilisateur_id = u.id AND v.adresse_email = u.adresse_email
             WHERE u.id = ? AND u.actif = 1',
            [$userId]
        );

        if ($user === null) {
            $this->expireSession();
            return false;
        }

        if (empty($user['verifie_le'])) {
            $this->session->clear()->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'connexion?verification=requise');
            return false;
        }

        $this->session->set('auth_user', [
            'id' => (int) $user['id'],
            'prenom' => (string) $user['prenom'],
            'nom' => (string) $user['nom'],
            'adresse_email' => (string) $user['adresse_email'],
            'role' => (string) $user['role'],
        ]);
        $this->session->set('auth_last_activity', $now);
        return true;
    }

    private function expireSession(): void
    {
        $this->session->clear()->regenerate(true);
        $returnTo = (string) $this->app->request()->url;
        $this->app->redirect(
            $this->config->baseUrl() . 'connexion?expiree=1&retour=' . rawurlencode($returnTo)
        );
    }
}
