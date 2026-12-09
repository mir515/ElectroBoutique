<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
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
    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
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
                $this->db->commit();
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) { $this->db->rollBack(); }
                $this->logTechnicalError('Inscription', $exception);
                $this->form('inscription', $data, [], 'Impossible de créer le compte pour le moment. Réessayez dans quelques instants.', $returnTo);
                return;
            }
            $this->session->regenerate(true);
            $this->session->set('auth_notice', 'Votre compte est créé. Vous êtes connecté à votre espace ElectroBoutique.');
            $this->session->set('auth_user', [
                'id' => $createdUserId,
                'prenom' => $data['prenom'],
                'nom' => $data['nom'],
                'adresse_email' => $data['adresse_email'],
                'role' => 'Utilisateur',
            ]);
            $this->session->set('auth_last_activity', time());
            $this->app->redirect($returnTo !== '' ? $returnTo : $this->config->baseUrl());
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
            $email = $login === 'admin' ? 'admin@electroboutique.local' : $login;
            $returnTo = $this->safeReturnTarget($data['return_to']);
            $ip = (string) $this->app->request()->ip;
            $key = hash('sha256', $login . '|' . $ip);
            $now = time();
            try {
            $attempt = $this->db->fetchRow('SELECT nombre, fenetre_debut, bloque_jusqua FROM tentatives_connexion WHERE cle = ?', [$key]);
            if ($attempt && (int) ($attempt['bloque_jusqua'] ?? 0) > $now) { $this->form('connexion', ['identifiant' => $login], [], 'Connexion temporairement indisponible. Réessayez plus tard.', $returnTo); return; }

            $user = $this->db->fetchRow('SELECT u.id, u.prenom, u.nom, u.adresse_email, u.mot_de_passe_hash, u.actif, r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id = u.role_id WHERE u.adresse_email = ?', [$email]);
            if (!$user || !password_verify($data['mot_de_passe'], (string) $user['mot_de_passe_hash']) || (int) $user['actif'] !== 1) {
                $window = !$attempt || $now - (int) $attempt['fenetre_debut'] > 900 ? $now : (int) $attempt['fenetre_debut'];
                $count = !$attempt || $window === $now ? 1 : (int) $attempt['nombre'] + 1;
                $blocked = $count >= 5 ? $now + 900 : null;
                $this->db->runQuery('INSERT INTO tentatives_connexion (cle,nombre,fenetre_debut,bloque_jusqua) VALUES (?,?,?,?) ON CONFLICT(cle) DO UPDATE SET nombre=excluded.nombre,fenetre_debut=excluded.fenetre_debut,bloque_jusqua=excluded.bloque_jusqua', [$key, $count, $window, $blocked]);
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
        $notice = isset($query['expiree']) ? 'Votre session a expiré. Veuillez vous reconnecter.' : '';
        $this->form('connexion', [], [], $notice, $this->safeReturnTarget((string) ($query['retour'] ?? '')));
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
            $target = $this->db->fetchRow('SELECT u.id, r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$id]);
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
                    else { $this->db->runQuery('UPDATE utilisateurs SET role_id=? WHERE id=?', [$newRole, $id]); }
                } elseif ($role) { $this->db->runQuery('UPDATE utilisateurs SET role_id=? WHERE id=?', [$newRole, $id]); }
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
        $this->session->set('auth_user', ['id' => (int) $user['id'], 'prenom' => (string) $user['prenom'], 'nom' => (string) $user['nom'], 'adresse_email' => (string) $user['adresse_email'], 'role' => (string) $user['role']]);
        $this->session->set('auth_last_activity', time());
        $this->session->set('auth_notice', 'Connexion réussie. Bienvenue dans votre espace ElectroBoutique.');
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
