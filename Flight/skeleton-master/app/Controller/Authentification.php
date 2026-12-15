<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\EmailLinkOutbox;
use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use Throwable;

/** Inscription, connexion et administration des comptes ElectroBoutique. */
class Authentification
{
    /** @var Engine */
    private $app;
    /** @var Config */
    private $config;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;
    /** @var EmailLinkOutbox */ private $emailOutbox;
    /** @var AuditLogger */ private $auditLogger;
    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session, EmailLinkOutbox $emailOutbox, AuditLogger $auditLogger)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
        $this->emailOutbox = $emailOutbox;
        $this->auditLogger = $auditLogger;
    }

    public function inscription(): void
    {
        if ($this->app->request()->method === 'POST') {
            if (!$this->csrfValid()) { $this->app->response()->status(400); $this->form('inscription', [], [], 'La session du formulaire a expiré. Réessayez.'); return; }
            $data = $this->postData();
            $returnTo = $this->safeReturnTarget($data['return_to']);
            $errors = $this->validatePerson($data, true);
            if (!isset($errors['mot_de_passe']) && strlen($data['mot_de_passe']) < 12) { $errors['mot_de_passe'] = 'Choisissez au moins 12 caractères.'; }
            if (!isset($errors['mot_de_passe_confirmation']) && $data['mot_de_passe'] !== $data['mot_de_passe_confirmation']) { $errors['mot_de_passe_confirmation'] = 'Les mots de passe ne correspondent pas.'; }
            try {
                if ($data['adresse_email'] !== '' && $this->db->fetchRow('SELECT id FROM utilisateurs WHERE adresse_email = ?', [$data['adresse_email']])) { $errors['adresse_email'] = 'Cette adresse e-mail est déjà utilisée.'; }
            } catch (Throwable $exception) {
                $this->logTechnicalError('Vérification inscription', $exception);
                $this->form('inscription', $data, [], 'Le service d’inscription est momentanément indisponible. Réessayez.', $returnTo);
                return;
            }
            if ($errors) { $this->form('inscription', $data, $errors, '', $returnTo); return; }

            $createdUserId = 0;
            try {
                $role = $this->db->fetchRow("SELECT id FROM roles WHERE libelle = 'Utilisateur' COLLATE NOCASE");
                if (!$role) { throw new \RuntimeException('Rôle Utilisateur absent de la base.'); }
                $this->db->beginTransaction();
                $this->db->runQuery(
                    'INSERT INTO utilisateurs (role_id, prenom, nom, adresse_email, mot_de_passe_hash) VALUES (?, ?, ?, ?, ?)',
                    [(int) $role['id'], $data['prenom'], $data['nom'], $data['adresse_email'], password_hash($data['mot_de_passe'], PASSWORD_DEFAULT)]
                );
                $createdUserId = (int) $this->db->lastInsertId();
                $verificationToken = bin2hex(random_bytes(32));
                $verificationExpiry = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+24 hours')->format('Y-m-d H:i:s');
                $this->db->runQuery(
                    'INSERT INTO verifications_email (utilisateur_id,adresse_email,verifie_le,jeton_hash,expire_le) VALUES (?,?,NULL,?,?)',
                    [$createdUserId, $data['adresse_email'], hash('sha256', $verificationToken), $verificationExpiry]
                );
                $this->db->commit();
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) { $this->db->rollBack(); }
                $this->logTechnicalError('Inscription', $exception);
                $this->form('inscription', $data, [], 'Impossible de créer le compte pour le moment. Réessayez dans quelques instants.', $returnTo);
                return;
            }
            try {
                $verifyUrl = $this->config->baseUrl() . 'verifier-adresse?jeton=' . rawurlencode($verificationToken);
                $this->emailOutbox->write('verification', $data['adresse_email'], $verifyUrl);
                $notice = 'Votre compte est créé. Confirmez votre adresse e-mail depuis le lien envoyé avant d’accéder à votre espace.';
            } catch (Throwable $exception) {
                $this->logTechnicalError('Envoi vérification e-mail', $exception);
                $notice = 'Votre compte est créé, mais le lien n’a pas pu être préparé. Connectez-vous puis renvoyez-le depuis votre profil.';
            }
            $this->session->regenerate(true);
            $this->session->set('auth_notice', $notice);
            $this->session->set('auth_user', [
                'id' => $createdUserId,
                'prenom' => $data['prenom'],
                'nom' => $data['nom'],
                'adresse_email' => $data['adresse_email'],
                'role' => 'Utilisateur',
                'langue' => 'fr',
                'notifications_actives' => 0,
            ]);
            $this->session->set('auth_last_activity', time());
            $this->app->redirect($this->config->baseUrl() . 'profil');
            return;
        }
        $query = $this->app->request()->query->getData();
        $this->form('inscription', [], [], '', $this->safeReturnTarget((string) ($query['retour'] ?? '')));
    }

    public function connexion(): void
    {
        if ($this->app->request()->method === 'POST') {
            if (!$this->csrfValid()) { $this->form('connexion', [], [], 'La session du formulaire a expiré. Réessayez.'); return; }
            $data = $this->postData();
            $login = strtolower(trim($data['identifiant']));
            $demoAccounts = ['admin' => 'admin@electroboutique.local', 'gestionnaire' => 'gestionnaire@electroboutique.local'];
            $email = $demoAccounts[$login] ?? $login;
            $returnTo = $this->safeReturnTarget($data['return_to']);
            $ip = (string) $this->app->request()->ip;
            $key = hash('sha256', $login . '|' . $ip);
            $now = time();
            try {
            $attempt = $this->db->fetchRow('SELECT nombre, fenetre_debut, bloque_jusqua FROM tentatives_connexion WHERE cle = ?', [$key]);
            if ($attempt && (int) ($attempt['bloque_jusqua'] ?? 0) > $now) { $this->form('connexion', ['identifiant' => $login], [], 'Connexion temporairement indisponible. Réessayez plus tard.', $returnTo); return; }

            $user = $this->db->fetchRow('SELECT u.id, u.prenom, u.nom, u.adresse_email, u.mot_de_passe_hash, u.actif, r.libelle AS role, v.verifie_le FROM utilisateurs u JOIN roles r ON r.id = u.role_id LEFT JOIN verifications_email v ON v.utilisateur_id=u.id WHERE u.adresse_email = ?', [$email]);
            if (!$user || !password_verify($data['mot_de_passe'], (string) $user['mot_de_passe_hash']) || (int) $user['actif'] !== 1) {
                $window = !$attempt || $now - (int) $attempt['fenetre_debut'] > 900 ? $now : (int) $attempt['fenetre_debut'];
                $count = !$attempt || $window === $now ? 1 : (int) $attempt['nombre'] + 1;
                $blocked = $count >= 5 ? $now + 900 : null;
                $this->db->runQuery('INSERT INTO tentatives_connexion (cle,nombre,fenetre_debut,bloque_jusqua) VALUES (?,?,?,?) ON CONFLICT(cle) DO UPDATE SET nombre=excluded.nombre,fenetre_debut=excluded.fenetre_debut,bloque_jusqua=excluded.bloque_jusqua', [$key, $count, $window, $blocked]);
                // Never persist the submitted identifier, password, IP, or throttle key in the audit journal.
                $this->auditLogger->record(isset($user['id']) ? (int) $user['id'] : null, 'auth.login_failed', 'utilisateur', isset($user['id']) ? (int) $user['id'] : null, 'Échec de connexion');
                $this->form('connexion', ['identifiant' => $login], [], 'Adresse e-mail ou identifiant, ou mot de passe, incorrect.', $returnTo);
                return;
            }
            $this->db->runQuery('DELETE FROM tentatives_connexion WHERE cle = ?', [$key]);
            $this->signIn($user, $returnTo);
            return;
            } catch (Throwable $exception) {
                $this->logTechnicalError('Connexion', $exception);
                $this->form('connexion', ['identifiant' => $login], [], 'La connexion est momentanément indisponible. Réessayez dans quelques instants.', $returnTo);
                return;
            }
        }
        $query = $this->app->request()->query->getData();
        $notice = isset($query['expiree'])
            ? 'Votre session a expiré. Veuillez vous reconnecter.'
            : (isset($query['adresse-verifiee'])
                ? 'Votre adresse e-mail a été vérifiée. Vous pouvez vous connecter.'
                : (isset($query['reinitialisation']) && $query['reinitialisation'] === 'ok'
                ? 'Votre mot de passe a été modifié. Vous pouvez vous connecter.'
                : ''));
        $this->form('connexion', [], [], $notice, $this->safeReturnTarget((string) ($query['retour'] ?? '')));
    }

    public function demanderReinitialisation(): void
    {
        $data = $this->app->request()->data->getData();
        $email = strtolower(trim(is_scalar($data['adresse_email'] ?? null) ? (string) $data['adresse_email'] : ''));
        if ($this->app->request()->method !== 'POST') {
            $this->render('auth/password-reset-request.php', 'Mot de passe oublié', 'connexion', ['email' => '', 'notice' => '', 'success' => false]);
            return;
        }

        if (!$this->csrfValid()) {
            $this->app->response()->status(400);
            $this->render('auth/password-reset-request.php', 'Mot de passe oublié', 'connexion', [
                'email' => $email,
                'notice' => 'La session du formulaire a expiré. Réessayez.',
                'success' => false,
            ]);
            return;
        }

        $genericNotice = 'Si un compte actif correspond à cette adresse, un lien de réinitialisation va être envoyé.';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            try {
                $ip = (string) $this->app->request()->ip;
                $this->db->beginTransaction();
                $limited = $this->resetRequestIsLimited($email, $ip, time());
                $this->db->commit();

                if (!$limited) {
                    $account = $this->db->fetchRow(
                        'SELECT id,adresse_email FROM utilisateurs WHERE adresse_email=? COLLATE NOCASE AND actif=1',
                        [$email]
                    );
                    if ($account) {
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                            ->modify('+30 minutes')
                            ->format('Y-m-d H:i:s');
                        $userId = (int) $account['id'];

                        $this->db->beginTransaction();
                        $this->db->runQuery('DELETE FROM reinitialisations_mot_de_passe WHERE utilisateur_id=?', [$userId]);
                        $this->db->runQuery(
                            'INSERT INTO reinitialisations_mot_de_passe (utilisateur_id,jeton_hash,expire_le) VALUES (?,?,?)',
                            [$userId, $tokenHash, $expiresAt]
                        );
                        $this->db->commit();

                        $resetUrl = $this->config->baseUrl() . 'reinitialiser-mot-de-passe?jeton=' . rawurlencode($token);
                        try {
                            $this->emailOutbox->write('reinitialisation', (string) $account['adresse_email'], $resetUrl);
                        } catch (Throwable $exception) {
                            $this->db->runQuery('DELETE FROM reinitialisations_mot_de_passe WHERE utilisateur_id=? AND jeton_hash=?', [$userId, $tokenHash]);
                            $this->logResetError('Envoi simulé', $exception);
                        }
                    }
                }
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) { $this->db->rollBack(); }
                $this->logResetError('Demande', $exception);
            }
        } else {
            // Invalid addresses still count against the source IP to limit abuse.
            try {
                $ip = (string) $this->app->request()->ip;
                $this->db->beginTransaction();
                $this->resetRequestIsLimited('', $ip, time());
                $this->db->commit();
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) { $this->db->rollBack(); }
                $this->logResetError('Limitation des demandes', $exception);
            }
        }

        $this->render('auth/password-reset-request.php', 'Mot de passe oublié', 'connexion', [
            'email' => $email,
            'notice' => $genericNotice,
            'success' => true,
        ]);
    }

    public function reinitialiserMotDePasse(): void
    {
        $request = $this->app->request();
        $data = $request->data->getData();
        $query = $request->query->getData();
        $tokenValue = $request->method === 'POST'
            ? (is_scalar($data['jeton'] ?? null) ? (string) $data['jeton'] : '')
            : (is_scalar($query['jeton'] ?? null) ? (string) $query['jeton'] : '');
        $token = preg_match('/^[a-f0-9]{64}$/D', $tokenValue) === 1 ? $tokenValue : '';

        if ($request->method === 'POST' && !$this->csrfValid()) {
            $this->app->response()->status(400);
            $this->renderResetForm($token, [], 'La session du formulaire a expiré. Réessayez.');
            return;
        }

        $reset = $this->findValidReset($token);
        if (!$reset) {
            $this->app->response()->status(410);
            $this->renderResetForm('', [], 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.');
            return;
        }

        if ($request->method !== 'POST') {
            $this->renderResetForm($token, [], '');
            return;
        }

        $password = is_scalar($data['nouveau_mot_de_passe'] ?? null) ? (string) $data['nouveau_mot_de_passe'] : '';
        $confirmation = is_scalar($data['confirmation_mot_de_passe'] ?? null) ? (string) $data['confirmation_mot_de_passe'] : '';
        $errors = [];
        if (strlen($password) < 12) { $errors['nouveau_mot_de_passe'] = 'Choisissez au moins 12 caractères.'; }
        if ($confirmation !== $password) { $errors['confirmation_mot_de_passe'] = 'Les mots de passe ne correspondent pas.'; }
        if ($errors) {
            $this->renderResetForm($token, $errors, '');
            return;
        }

        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $tokenHash = hash('sha256', $token);
            $this->db->beginTransaction();
            $current = $this->findValidReset($token);
            if (!$current) {
                $this->db->rollBack();
                $this->app->response()->status(410);
                $this->renderResetForm('', [], 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.');
                return;
            }
            $updated = $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe_hash=? WHERE id=? AND actif=1',
                [$passwordHash, (int) $current['utilisateur_id']]
            );
            $deleted = $this->db->runQuery(
                'DELETE FROM reinitialisations_mot_de_passe WHERE utilisateur_id=? AND jeton_hash=?',
                [(int) $current['utilisateur_id'], $tokenHash]
            );
            if ($updated->rowCount() !== 1 || $deleted->rowCount() !== 1) {
                throw new \RuntimeException('Jeton déjà consommé ou compte indisponible.');
            }
            $this->db->commit();
            $this->auditLogger->record((int) $current['utilisateur_id'], 'security.password_reset', 'utilisateur', (int) $current['utilisateur_id'], 'Mot de passe réinitialisé');
            $this->app->redirect($this->config->baseUrl() . 'connexion?reinitialisation=ok');
            return;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $this->logResetError('Validation du jeton', $exception);
            $this->app->response()->status(500);
            $this->renderResetForm($token, [], 'La modification du mot de passe a échoué. Réessayez avec ce lien.');
        }
    }

    public function deconnexion(): void
    {
        if ($this->app->request()->method !== 'POST' || !$this->csrfValid()) { $this->app->response()->status(400); return; }
        $this->session->clear()->regenerate(true);
        $this->app->redirect($this->config->baseUrl() . 'connexion');
    }

    public function utilisateurs(): void
    {
        if ($this->app->request()->method === 'POST') {
            if (!$this->csrfValid()) { $this->app->response()->status(400); return; }
            $post = $this->app->request()->data->getData();
            $id = (int) ($post['id'] ?? 0);
            $op = (string) ($post['action'] ?? '');
            $current = $this->session->get('auth_user');
            $target = $this->db->fetchRow('SELECT u.id, u.role_id, r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$id]);
            if (!$target) { $this->app->response()->status(404); }
            elseif ($id === (int) $current['id'] && ($op === 'desactiver' || $op === 'role')) { $this->app->response()->status(400); }
            elseif ($op === 'role') {
                $newRole = (int) ($post['role_id'] ?? 0);
                $role = $this->db->fetchRow('SELECT id FROM roles WHERE id=?', [$newRole]);
                $newRoleRow = $role ? $this->db->fetchRow('SELECT libelle FROM roles WHERE id=?', [$newRole]) : null;
                $newRoleLabel = strtolower((string) ($newRoleRow['libelle'] ?? ''));
                if ($role && strtolower((string) $target['role']) === 'administrateur' && $newRoleLabel !== 'administrateur') {
                    $admins = $this->db->fetchRow("SELECT COUNT(*) AS n FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE r.libelle='Administrateur' COLLATE NOCASE AND u.actif=1");
                    if ((int) ($admins['n'] ?? 0) <= 1) { $this->app->response()->status(400); }
                    else {
                        $this->db->runQuery('UPDATE utilisateurs SET role_id=? WHERE id=?', [$newRole, $id]);
                        $this->auditLogger->record((int) $current['id'], 'account.role_changed', 'utilisateur', $id, 'Rôle modifié de ' . (string) $target['role'] . ' à ' . ucfirst($newRoleLabel));
                    }
                } elseif ($role) {
                    $this->db->runQuery('UPDATE utilisateurs SET role_id=? WHERE id=?', [$newRole, $id]);
                    if ((int) $role['id'] !== (int) $target['role_id']) {
                        $this->auditLogger->record((int) $current['id'], 'account.role_changed', 'utilisateur', $id, 'Rôle modifié de ' . (string) $target['role'] . ' à ' . ucfirst($newRoleLabel));
                    }
                }
            } elseif (in_array($op, ['activer', 'desactiver'], true)) {
                if ($op === 'desactiver' && strtolower((string) $target['role']) === 'administrateur') {
                    $admins = $this->db->fetchRow("SELECT COUNT(*) AS n FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE r.libelle='Administrateur' COLLATE NOCASE AND u.actif=1");
                    if ((int) ($admins['n'] ?? 0) <= 1) { $this->app->response()->status(400); }
                    else { $this->db->runQuery('UPDATE utilisateurs SET actif=0 WHERE id=?', [$id]); }
                } else { $this->db->runQuery('UPDATE utilisateurs SET actif=? WHERE id=?', [$op === 'activer' ? 1 : 0, $id]); }
            }
        }
        $users = $this->db->fetchAll('SELECT u.id,u.prenom,u.nom,u.adresse_email,u.actif,r.libelle AS role,r.id AS role_id FROM utilisateurs u JOIN roles r ON r.id=u.role_id ORDER BY u.nom,u.prenom');
        $roles = $this->db->fetchAll('SELECT id,libelle FROM roles ORDER BY id');
        $this->render('auth/utilisateurs.php', 'Comptes utilisateurs', 'utilisateurs', ['users' => $users, 'roles' => $roles]);
    }

    /** @param string|int $id */
    public function utilisateur($id): void
    {
        $account = $this->db->fetchRow('SELECT u.id,u.prenom,u.nom,u.adresse_email,u.actif,u.date_creation,r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [(int) $id]);
        if (!$account) { $this->app->response()->status(404); $this->app->render('errors/404.php', ['base_url'=>$this->config->baseUrl(), 'csp_nonce'=>(string)$this->app->get('csp_nonce')]); return; }
        $this->render('auth/utilisateur.php', 'Compte utilisateur', 'utilisateurs', ['account'=>$account]);
    }

    /** @param array<string,string> $d
     *  @return array<string,string>
     */
    private function validatePerson(array $d, bool $email): array
    {
        $e = [];
        foreach (['prenom' => 'Prénom', 'nom' => 'Nom'] as $key => $label) { if ($d[$key] === '' || mb_strlen($d[$key]) > 100) { $e[$key] = "$label obligatoire (100 caractères maximum)."; } }
        if ($email && !filter_var($d['adresse_email'], FILTER_VALIDATE_EMAIL)) { $e['adresse_email'] = 'Saisissez une adresse e-mail valide.'; }
        if ($email && strlen($d['adresse_email']) > 254) { $e['adresse_email'] = 'Adresse e-mail trop longue.'; }
        if ($d['mot_de_passe'] === '') { $e['mot_de_passe'] = 'Mot de passe obligatoire.'; }
        return $e;
    }

    /** @param array<string,string> $values
     *  @param array<string,string> $errors
     */
    private function form(string $type, array $values = [], array $errors = [], string $notice = '', string $returnTo = ''): void
    {
        $view = $type === 'inscription' ? 'auth/register.php' : 'auth/connexion.php';
        $title = $type === 'inscription' ? 'Créer un compte' : 'Connexion';
        $this->render($view, $title, $type, compact('values', 'errors', 'notice') + ['return_to' => $returnTo]);
    }

    private function signIn(Collection $user, string $returnTo = ''): void
    {
        $this->session->regenerate(true);
        try {
            $preferences = $this->db->fetchRow('SELECT langue,notifications_actives FROM preferences_utilisateur WHERE utilisateur_id=?', [(int) $user['id']]);
        } catch (Throwable $exception) {
            $preferences = null;
        }
        $this->session->set('auth_user', ['id' => (int) $user['id'], 'prenom' => (string) $user['prenom'], 'nom' => (string) $user['nom'], 'adresse_email' => (string) $user['adresse_email'], 'role' => (string) $user['role'], 'langue' => (string) ($preferences['langue'] ?? 'fr'), 'notifications_actives' => (int) ($preferences['notifications_actives'] ?? 0)]);
        $this->session->set('auth_last_activity', time());
        $verified = isset($user['verifie_le']) && $user['verifie_le'] !== null;
        $this->session->set('auth_notice', $verified
            ? 'Connexion réussie. Bienvenue dans votre espace ElectroBoutique.'
            : 'Confirmez votre adresse e-mail depuis votre profil pour accéder aux fonctions privées.');
        if (!$verified) { $this->app->redirect($this->config->baseUrl() . 'profil'); return; }
        $destination = $returnTo !== '' ? $returnTo : (in_array(strtolower((string) $user['role']), ['gestionnaire', 'administrateur'], true)
            ? $this->config->baseUrl() . 'dashboard'
            : $this->config->baseUrl());
        $this->app->redirect($destination);
    }

    private function safeReturnTarget(string $target): string
    {
        if ($target === '' || strlen($target) > 2048 || preg_match('/[\x00-\x1F\\\\]/', $target)) { return ''; }
        $parts = parse_url($target);
        if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) { return ''; }
        $path = (string) ($parts['path'] ?? '');
        if ($path === '' || $path[0] !== '/' || strpos($path, '//') === 0) { return ''; }
        $basePath = rtrim($this->config->baseUrl(), '/');
        if ($basePath !== '' && $path !== $basePath && strpos($path, $basePath . '/') !== 0) { return ''; }
        return $target;
    }

    private function resetRequestIsLimited(string $email, string $ip, int $now): bool
    {
        $this->db->runQuery('DELETE FROM limites_reinitialisation WHERE fenetre_debut < ?', [$now - 86400]);
        $subjects = [];
        if ($email !== '') {
            $subjects[] = ['hash' => hash('sha256', "email\0" . strtolower($email)), 'limit' => 3];
        }
        $subjects[] = ['hash' => hash('sha256', "ip\0" . $ip), 'limit' => 10];
        $next = [];

        foreach ($subjects as $subject) {
            $row = $this->db->fetchRow('SELECT nombre,fenetre_debut,dernier_envoi,bloque_jusqua FROM limites_reinitialisation WHERE cle_hash=?', [$subject['hash']]);
            $windowStart = $row ? (int) $row['fenetre_debut'] : $now;
            $count = $row ? (int) $row['nombre'] : 0;
            $lastSent = $row ? (int) $row['dernier_envoi'] : 0;
            if (!$row || $now - $windowStart >= 3600) {
                $windowStart = $now;
                $count = 0;
                $lastSent = 0;
            } elseif ((int) ($row['bloque_jusqua'] ?? 0) > $now) {
                return true;
            }

            if ($lastSent > 0 && $now - $lastSent < 60) {
                $this->db->runQuery('UPDATE limites_reinitialisation SET bloque_jusqua=? WHERE cle_hash=?', [$lastSent + 60, $subject['hash']]);
                return true;
            }
            if ($count >= $subject['limit']) {
                $this->db->runQuery('UPDATE limites_reinitialisation SET bloque_jusqua=? WHERE cle_hash=?', [$windowStart + 3600, $subject['hash']]);
                return true;
            }
            $next[] = ['hash' => $subject['hash'], 'count' => $count + 1, 'window' => $windowStart, 'exists' => $row !== null];
        }

        foreach ($next as $entry) {
            if ($entry['exists']) {
                $this->db->runQuery(
                    'UPDATE limites_reinitialisation SET nombre=?,fenetre_debut=?,dernier_envoi=?,bloque_jusqua=NULL WHERE cle_hash=?',
                    [$entry['count'], $entry['window'], $now, $entry['hash']]
                );
            } else {
                $this->db->runQuery(
                    'INSERT INTO limites_reinitialisation (cle_hash,nombre,fenetre_debut,dernier_envoi,bloque_jusqua) VALUES (?,?,?,?,NULL)',
                    [$entry['hash'], $entry['count'], $entry['window'], $now]
                );
            }
        }
        return false;
    }

    private function findValidReset(string $token): ?Collection
    {
        if ($token === '') { return null; }
        return $this->db->fetchRow(
            'SELECT r.utilisateur_id FROM reinitialisations_mot_de_passe r
             JOIN utilisateurs u ON u.id=r.utilisateur_id
             WHERE r.jeton_hash=? AND r.expire_le>? AND u.actif=1',
            [hash('sha256', $token), gmdate('Y-m-d H:i:s')]
        );
    }

    /** @param array<string,string> $errors */
    private function renderResetForm(string $token, array $errors, string $notice): void
    {
        $this->render('auth/password-reset-form.php', 'Choisir un nouveau mot de passe', 'connexion', [
            'token' => $token,
            'errors' => $errors,
            'notice' => $notice,
            'valid' => $token !== '' && $this->findValidReset($token) !== null,
        ]);
    }

    private function logResetError(string $context, Throwable $exception): void
    {
        if ($this->config->isDebug()) {
            // Do not write the email address, token, or database error message to logs.
            error_log('[ElectroBoutique][Réinitialisation][' . $context . '] ' . get_class($exception));
        }
    }

    /** @param array<string,mixed> $extra */
    private function render(string $view, string $title, string $active, array $extra = []): void
    {
        $user = $this->session->get('auth_user');
        $user = is_array($user) ? $user : null;
        $role = strtolower((string) ($user['role'] ?? ''));
        $links = [['Accueil', '']];
        if ($user === null) {
            $links[] = ['Produits', '#catalogue'];
            $links[] = ['Connexion', 'connexion'];
            $links[] = ['Inscription', 'inscription'];
        } else {
            if ($role === 'utilisateur') {
                $links[] = ['Catalogue', '#catalogue'];
                $links[] = ['Mon profil', 'profil'];
            } else {
                $links[] = ['Clients', 'clients'];
                $links[] = ['Produits', 'produits'];
                $links[] = ['Commandes', 'commandes'];
                $links[] = ['Dashboard', 'dashboard'];
                $links[] = ['Catégories', 'categories'];
                if ($role === 'administrateur') { $links[] = ['Utilisateurs', 'utilisateurs']; }
                $links[] = ['Mon profil', 'profil'];
            }
        }
        $nav=[];
        foreach ($links as $link) { $nav[]=['label'=>$link[0],'url'=>$link[1] === '#catalogue' ? $this->config->baseUrl() . $link[1] : $this->config->baseUrl().$link[1],'active'=>$active===$link[1]]; }
        $token = $this->csrfToken();
        $this->app->render($view, array_merge($extra, ['page_title'=>$title,'navigation'=>$nav,'user'=>$user,'csrf_token'=>$token,'base_url'=>$this->config->baseUrl(),'csp_nonce'=>(string)$this->app->get('csp_nonce'),'demo_credentials'=>$active==='connexion' && $this->config->isDebug()]));
    }

    private function logTechnicalError(string $context, Throwable $exception): void
    {
        if ($this->config->isDebug()) {
            error_log('[ElectroBoutique][' . $context . '] ' . get_class($exception) . ': ' . $exception->getMessage());
        }
    }

    private function csrfToken(): string
    {
        $token=$this->session->get('csrf_token'); if (!is_string($token)||$token==='') { $token=bin2hex(random_bytes(32)); $this->session->set('csrf_token',$token); } return $token;
    }
    private function csrfValid(): bool { $data=$this->app->request()->data->getData(); $sent=(string)($data['csrf_token']??''); $known=$this->session->get('csrf_token'); return is_string($known)&&$sent!==''&&hash_equals($known,$sent); }
    /** @return array<string,string> */
    private function postData(): array { $d=$this->app->request()->data->getData(); return ['prenom'=>trim((string)($d['prenom']??'')),'nom'=>trim((string)($d['nom']??'')),'adresse_email'=>strtolower(trim((string)($d['adresse_email']??''))),'identifiant'=>strtolower(trim((string)($d['identifiant']??$d['adresse_email']??''))),'return_to'=>(string)($d['return_to']??''),'mot_de_passe'=>(string)($d['mot_de_passe']??''),'mot_de_passe_confirmation'=>(string)($d['mot_de_passe_confirmation']??'')]; }
}
