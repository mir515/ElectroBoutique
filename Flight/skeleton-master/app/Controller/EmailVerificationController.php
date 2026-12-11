<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use Throwable;

/** Confirms a token without consuming it on GET, so link scanners cannot use it. */
class EmailVerificationController
{
    /** @var Engine */ private $app;
    /** @var Config */ private $config;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var AuditLogger */ private $auditLogger;

    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session, AuditLogger $auditLogger)
    {
        $this->app = $app; $this->config = $config; $this->db = $db; $this->session = $session; $this->auditLogger = $auditLogger;
    }

    public function confirm(): void
    {
        $request = $this->app->request();
        $post = $request->data->getData();
        $query = $request->query->getData();
        $raw = $request->method === 'POST' ? ($post['jeton'] ?? '') : ($query['jeton'] ?? '');
        $token = is_scalar($raw) && preg_match('/^[a-f0-9]{64}$/D', (string) $raw) ? (string) $raw : '';
        $csrf = $this->session->get('csrf_token');
        $sent = is_scalar($post['csrf_token'] ?? null) ? (string) $post['csrf_token'] : '';
        if ($request->method === 'POST' && (!is_string($csrf) || $sent === '' || !hash_equals($csrf, $sent))) {
            $this->app->response()->status(400); $this->render(false, 'La session a expiré. Rechargez cette page puis réessayez.', ''); return;
        }
        $row = $this->validToken($token);
        if (!$row) { $this->app->response()->status(410); $this->render(false, 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau depuis votre profil.', ''); return; }
        if ($request->method !== 'POST') { $this->render(true, '', $token); return; }

        try {
            $this->db->beginTransaction();
            $row = $this->validToken($token);
            if (!$row) { $this->db->rollBack(); $this->app->response()->status(410); $this->render(false, 'Ce lien est invalide, expiré ou déjà utilisé.', ''); return; }
            $userId = (int) $row['utilisateur_id'];
            if ($row['nouvelle_adresse_email'] !== null && (string) $row['nouvelle_adresse_email'] !== '') {
                $this->db->runQuery('UPDATE utilisateurs SET adresse_email=? WHERE id=? AND actif=1', [(string) $row['nouvelle_adresse_email'], $userId]);
            }
            $done = $this->db->runQuery(
                'UPDATE verifications_email SET adresse_email=?,nouvelle_adresse_email=NULL,verifie_le=?,jeton_hash=NULL,expire_le=NULL WHERE utilisateur_id=? AND jeton_hash=?',
                [(string) ($row['nouvelle_adresse_email'] ?: $row['adresse_email']), gmdate('Y-m-d H:i:s'), $userId, hash('sha256', $token)]
            );
            if ($done->rowCount() !== 1) { throw new \RuntimeException('Le jeton a déjà été consommé.'); }
            $this->db->commit();
            $this->auditLogger->record($userId, 'security.email_verified', 'utilisateur', $userId, 'Adresse e-mail confirmée');
            $this->app->redirect($this->config->baseUrl() . 'connexion?adresse-verifiee=1');
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            if ($this->config->isDebug()) { error_log('[ElectroBoutique][Vérification e-mail] ' . get_class($exception)); }
            $this->app->response()->status(500); $this->render(false, 'La vérification a échoué. Réessayez avec ce lien.', '');
        }
    }

    /** @return \flight\util\Collection|null */
    private function validToken(string $token)
    {
        if ($token === '') { return null; }
        return $this->db->fetchRow(
            'SELECT v.utilisateur_id,v.adresse_email,v.nouvelle_adresse_email FROM verifications_email v JOIN utilisateurs u ON u.id=v.utilisateur_id WHERE v.jeton_hash=? AND v.expire_le>? AND u.actif=1',
            [hash('sha256', $token), gmdate('Y-m-d H:i:s')]
        );
    }

    private function render(bool $valid, string $notice, string $token): void
    {
        $csrf = $this->session->get('csrf_token');
        if (!is_string($csrf) || $csrf === '') { $csrf = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $csrf); }
        $this->app->render('auth/email-verification.php', [
            'valid' => $valid, 'notice' => $notice, 'token' => $token, 'csrf_token' => $csrf,
            'base_url' => $this->config->baseUrl(), 'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }
}
