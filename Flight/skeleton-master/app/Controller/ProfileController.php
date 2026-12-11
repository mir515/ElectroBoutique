<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\EmailLinkOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

/** The current user's own account settings. Role changes remain admin-only. */
class ProfileController
{
    /** @var Engine */ private $app;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var Config */ private $config;
    /** @var EmailLinkOutbox */ private $emailOutbox;
    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config, EmailLinkOutbox $emailOutbox)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->emailOutbox = $emailOutbox;
    }

    public function show(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        $profileNotice = $this->takeFlash('profile_notice');
        $authNotice = $this->takeFlash('auth_notice');
        if ($profileNotice === '') { $profileNotice = $authNotice; }
        $preferences = $this->loadPreferences((int) $account['id']);
        $this->storePreferencesInSession($preferences);
        $this->render($account, $this->accountValues($account), [], [], $profileNotice, $this->takeFlash('password_notice'), $preferences, $this->takeFlash('preferences_notice'));
    }

    public function updatePreferences(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        $preferences = $this->loadPreferences((int) $account['id']);
        if (!$this->validPost()) {
            $this->render($account, $this->accountValues($account), [], [], '', '', $preferences, 'La session du formulaire a expiré. Réessayez.');
            return;
        }

        $data = $this->postData();
        $language = $this->scalar($data['langue'] ?? '');
        $notifications = array_key_exists('notifications_actives', $data) ? $this->scalar($data['notifications_actives']) : '0';
        $errors = [];
        if (!in_array($language, ['fr', 'en'], true)) { $errors['langue'] = 'Choisissez le français ou l’anglais.'; }
        if (!in_array($notifications, ['0', '1', 'on'], true)) { $errors['notifications_actives'] = 'Choisissez une valeur valide pour les notifications.'; }
        if ($errors) {
            $this->render($account, $this->accountValues($account), [], [], '', '', [
                'langue' => $language,
                'notifications_actives' => $notifications === '1' || $notifications === 'on' ? 1 : 0,
            ], 'Vérifiez les préférences indiquées.', $errors);
            return;
        }

        try {
            $this->db->runQuery(
                'INSERT INTO preferences_utilisateur (utilisateur_id,langue,notifications_actives) VALUES (?,?,?) ON CONFLICT(utilisateur_id) DO UPDATE SET langue=excluded.langue,notifications_actives=excluded.notifications_actives',
                [(int) $account['id'], $language, $notifications === '1' || $notifications === 'on' ? 1 : 0]
            );
        } catch (\Throwable $exception) {
            if ($this->config->isDebug()) { error_log('[ElectroBoutique][Préférences du profil] ' . get_class($exception) . ': ' . $exception->getMessage()); }
            $this->render($account, $this->accountValues($account), [], [], '', '', $preferences, 'Impossible d’enregistrer les préférences pour le moment.');
            return;
        }

        $this->storePreferencesInSession([
            'langue' => $language,
            'notifications_actives' => $notifications === '1' || $notifications === 'on' ? 1 : 0,
        ]);

        $this->flash('preferences_notice', 'Vos préférences ont été enregistrées.');
        $this->app->redirect($this->config->baseUrl() . 'profil#preferences');
    }

    public function update(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        $values = $this->profileInput();
        if (!$this->validPost()) { $this->render($account, $values, [], [], 'La session du formulaire a expiré. Réessayez.', ''); return; }
        $errors = $this->validateProfile($values, (int) $account['id']);
        if ($errors) { $this->render($account, $values, $errors, [], '', ''); return; }
        if (!$this->consumeToken('profile_form_token', $this->scalar($this->postData()['form_token'] ?? ''))) {
            $this->flash('profile_notice', 'Ce formulaire a déjà été envoyé.');
            $this->app->redirect($this->config->baseUrl() . 'profil');
            return;
        }
        $emailChanged = strcasecmp((string) $account['adresse_email'], $values['adresse_email']) !== 0;
        if ($emailChanged && $this->verificationRateLimited($values['adresse_email'])) {
            $this->render($account, $values, ['adresse_email' => 'Un lien vient d’être envoyé. Attendez une minute avant de demander un nouvel envoi.'], [], '', '');
            return;
        }
        try {
            $verificationToken = '';
            $this->db->beginTransaction();
            $this->db->runQuery('UPDATE utilisateurs SET prenom=?,nom=? WHERE id=?', [$values['prenom'], $values['nom'], (int) $account['id']]);
            if ($emailChanged) {
                $verificationToken = bin2hex(random_bytes(32));
                $expires = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+24 hours')->format('Y-m-d H:i:s');
                $this->db->runQuery(
                    'UPDATE verifications_email SET nouvelle_adresse_email=?,jeton_hash=?,expire_le=? WHERE utilisateur_id=?',
                    [$values['adresse_email'], hash('sha256', $verificationToken), $expires, (int) $account['id']]
                );
            }
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $this->render($account, $values, ['adresse_email' => 'Cette adresse e-mail est déjà utilisée par un autre compte.'], [], '', '');
            return;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            if ($this->config->isDebug()) { error_log('[ElectroBoutique][Mise à jour du profil] ' . get_class($exception) . ': ' . $exception->getMessage()); }
            $this->render($account, $values, [], [], 'Impossible d’enregistrer les modifications pour le moment.', '');
            return;
        }
        $user = $this->session->get('auth_user');
        if (is_array($user)) {
            $user['prenom'] = $values['prenom']; $user['nom'] = $values['nom'];
            $this->session->set('auth_user', $user);
        }
        if ($emailChanged) {
            try {
                $url = $this->config->baseUrl() . 'verifier-adresse?jeton=' . rawurlencode($verificationToken);
                $this->emailOutbox->write('verification-nouvelle-adresse', $values['adresse_email'], $url);
                $this->flash('profile_notice', 'Vos informations ont été mises à jour. L’adresse actuelle reste active jusqu’à la confirmation de la nouvelle adresse.');
            } catch (\Throwable $exception) {
                if ($this->config->isDebug()) { error_log('[ElectroBoutique][Vérification e-mail] ' . get_class($exception)); }
                $this->flash('profile_notice', 'La nouvelle adresse est en attente, mais le lien n’a pas pu être préparé. Renvoyez-le depuis cette page.');
            }
        } else {
            $this->flash('profile_notice', 'Vos informations personnelles ont été mises à jour.');
        }
        $this->app->redirect($this->config->baseUrl() . 'profil');
    }

    public function resendVerification(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        if (!$this->validPost()) { $this->flash('profile_notice', 'La session du formulaire a expiré. Réessayez.'); $this->app->redirect($this->config->baseUrl() . 'profil'); return; }
        if ($account['verifie_le'] !== null && (string) ($account['nouvelle_adresse_email'] ?? '') === '') {
            $this->flash('profile_notice', 'Cette adresse e-mail est déjà vérifiée.');
            $this->app->redirect($this->config->baseUrl() . 'profil'); return;
        }
        $target = (string) ($account['nouvelle_adresse_email'] ?: $account['adresse_email']);
        if ($this->verificationRateLimited($target)) {
            $this->flash('profile_notice', 'Un lien vient d’être envoyé. Attendez une minute avant de demander un nouvel envoi.');
            $this->app->redirect($this->config->baseUrl() . 'profil'); return;
        }
        $token = bin2hex(random_bytes(32));
        $expires = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+24 hours')->format('Y-m-d H:i:s');
        try {
            $this->db->beginTransaction();
            $this->db->runQuery('UPDATE verifications_email SET jeton_hash=?,expire_le=? WHERE utilisateur_id=?', [hash('sha256', $token), $expires, (int) $account['id']]);
            $this->db->commit();
            $this->emailOutbox->write('verification', $target, $this->config->baseUrl() . 'verifier-adresse?jeton=' . rawurlencode($token));
            $this->flash('profile_notice', 'Un nouveau lien de vérification a été préparé pour ' . $target . '.');
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            if ($this->config->isDebug()) { error_log('[ElectroBoutique][Renvoi vérification] ' . get_class($exception)); }
            $this->flash('profile_notice', 'Impossible de préparer le lien pour le moment. Réessayez plus tard.');
        }
        $this->app->redirect($this->config->baseUrl() . 'profil');
    }

    public function changePassword(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        $data = $this->postData();
        if (!$this->validPost()) { $this->render($account, $this->accountValues($account), [], [], '', 'La session du formulaire a expiré. Réessayez.'); return; }
        $old = $this->scalar($data['ancien_mot_de_passe'] ?? '');
        $new = $this->scalar($data['nouveau_mot_de_passe'] ?? '');
        $confirmation = $this->scalar($data['confirmation_mot_de_passe'] ?? '');
        $errors = [];
        if ($old === '' || !password_verify($old, (string) $account['mot_de_passe_hash'])) { $errors['ancien_mot_de_passe'] = 'Le mot de passe actuel est incorrect.'; }
        if (strlen($new) < 12 || strlen($new) > 4096) { $errors['nouveau_mot_de_passe'] = 'Choisissez un mot de passe de 12 à 4 096 caractères.'; }
        if ($new !== $confirmation) { $errors['confirmation_mot_de_passe'] = 'Les mots de passe ne correspondent pas.'; }
        if ($errors) { $this->render($account, $this->accountValues($account), [], $errors, '', ''); return; }
        if (!$this->consumeToken('password_form_token', $this->scalar($data['form_token'] ?? ''))) {
            $this->flash('password_notice', 'Ce formulaire a déjà été envoyé.');
            $this->app->redirect($this->config->baseUrl() . 'profil#mot-de-passe');
            return;
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $this->db->runQuery('UPDATE utilisateurs SET mot_de_passe_hash=? WHERE id=?', [$hash, (int) $account['id']]);
        $this->session->regenerate(true);
        $this->session->set('auth_last_activity', time());
        $this->flash('password_notice', 'Votre mot de passe a été changé.');
        $this->app->redirect($this->config->baseUrl() . 'profil#mot-de-passe');
    }

    private function currentAccount(): ?Collection
    {
        $user = $this->session->get('auth_user');
        $id = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        if ($id < 1) { return null; }
        return $this->db->fetchRow('SELECT u.id,u.prenom,u.nom,u.adresse_email,u.mot_de_passe_hash,u.date_creation,r.libelle AS role,v.nouvelle_adresse_email,v.verifie_le FROM utilisateurs u JOIN roles r ON r.id=u.role_id LEFT JOIN verifications_email v ON v.utilisateur_id=u.id WHERE u.id=? AND u.actif=1', [$id]);
    }

    /** @return array<string,string> */
    private function accountValues(Collection $account): array
    {
        return ['prenom' => (string) $account['prenom'], 'nom' => (string) $account['nom'], 'adresse_email' => (string) $account['adresse_email']];
    }

    /** @return array<string,string> */
    private function profileInput(): array
    {
        $data = $this->postData();
        return ['prenom' => trim($this->scalar($data['prenom'] ?? '')), 'nom' => trim($this->scalar($data['nom'] ?? '')), 'adresse_email' => strtolower(trim($this->scalar($data['adresse_email'] ?? '')))];
    }

    /**
     * @param array<string,string> $values
     * @return array<string,string>
     */
    private function validateProfile(array $values, int $userId): array
    {
        $errors = [];
        foreach (['prenom' => 'Le prénom', 'nom' => 'Le nom'] as $field => $label) {
            if ($values[$field] === '') { $errors[$field] = $label . ' est obligatoire.'; }
            elseif (mb_strlen($values[$field]) > 100) { $errors[$field] = $label . ' ne peut pas dépasser 100 caractères.'; }
        }
        if (!filter_var($values['adresse_email'], FILTER_VALIDATE_EMAIL) || strlen($values['adresse_email']) > 254) {
            $errors['adresse_email'] = 'Saisissez une adresse e-mail valide de 254 caractères maximum.';
        } elseif ($this->db->fetchRow('SELECT id FROM utilisateurs WHERE adresse_email=? COLLATE NOCASE AND id<>?', [$values['adresse_email'], $userId]) || $this->db->fetchRow('SELECT utilisateur_id FROM verifications_email WHERE nouvelle_adresse_email=? COLLATE NOCASE AND utilisateur_id<>?', [$values['adresse_email'], $userId])) {
            $errors['adresse_email'] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
        return $errors;
    }

    /** @return array<string,mixed> */ private function postData(): array { return $this->app->request()->data->getData(); }
    /** @param mixed $value */
    private function scalar($value): string { return is_scalar($value) ? (string) $value : ''; }
    private function validPost(): bool { $data=$this->postData(); $known=$this->session->get('csrf_token'); $sent=$this->scalar($data['csrf_token']??''); return $this->app->request()->method==='POST' && is_string($known) && $sent!=='' && hash_equals($known,$sent); }
    private function consumeToken(string $key, string $sent): bool { $known=$this->session->get($key); if (!is_string($known)||$sent===''||!hash_equals($known,$sent)) { return false; } $this->session->delete($key); return true; }
    private function csrfToken(): string { $token=$this->session->get('csrf_token'); if (!is_string($token)||$token==='') { $token=bin2hex(random_bytes(32)); $this->session->set('csrf_token',$token); } return $token; }
    private function verificationRateLimited(string $email): bool
    {
        $hash = hash('sha256', "email-verification\0" . strtolower($email));
        $now = time();
        $this->db->beginTransaction();
        try {
            $row = $this->db->fetchRow('SELECT nombre,fenetre_debut,dernier_envoi FROM limites_reinitialisation WHERE cle_hash=?', [$hash]);
            if ($row && $now - (int) $row['dernier_envoi'] < 60) { $this->db->commit(); return true; }
            $window = !$row || $now - (int) $row['fenetre_debut'] >= 3600 ? $now : (int) $row['fenetre_debut'];
            $count = !$row || $window === $now ? 1 : (int) $row['nombre'] + 1;
            if ($count > 3) { $this->db->commit(); return true; }
            if ($row) {
                $this->db->runQuery('UPDATE limites_reinitialisation SET nombre=?,fenetre_debut=?,dernier_envoi=?,bloque_jusqua=NULL WHERE cle_hash=?', [$count,$window,$now,$hash]);
            } else {
                $this->db->runQuery('INSERT INTO limites_reinitialisation (cle_hash,nombre,fenetre_debut,dernier_envoi,bloque_jusqua) VALUES (?,?,?,?,NULL)', [$hash,$count,$window,$now]);
            }
            $this->db->commit(); return false;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            return true;
        }
    }
    private function flash(string $key,string $message): void { $this->session->set($key,$message); }
    private function takeFlash(string $key): string { $message=$this->session->get($key); $this->session->delete($key); return is_string($message)?$message:''; }
    private function notFound(): void { $this->app->response()->status(404); $this->render(null, [], [], [], '', ''); }

    /**
     * @param array<string,string> $values
     * @param array<string,string> $profileErrors
     * @param array<string,string> $passwordErrors
     * @param array<string,int|string> $preferences
     * @param array<string,string> $preferencesErrors
     */
    private function render(?Collection $account, array $values, array $profileErrors, array $passwordErrors, string $profileNotice, string $passwordNotice, array $preferences = [], string $preferencesNotice = '', array $preferencesErrors = []): void
    {
        $user=$this->session->get('auth_user'); $user=is_array($user)?$user:null;
        $role=strtolower((string)($user['role']??''));
        if ($role === 'utilisateur') {
            $links=[['Accueil',''],['Catalogue','#catalogue'],['Mes commandes','commandes'],['Mon profil','profil']];
        } else {
            $links=[['Accueil',''],['Clients','clients'],['Produits','produits'],['Commandes','commandes'],['Dashboard','dashboard'],['Catégories','categories']];
            if ($role==='administrateur') { $links[]=['Utilisateurs','utilisateurs']; }
            $links[]=['Mon profil','profil'];
        }
        $navigation=[]; foreach($links as $link){$navigation[]=['label'=>$link[0],'url'=>$this->config->baseUrl().$link[1],'active'=>$link[1]==='profil'];}
        $this->app->render($account?'profile/show.php':'errors/404.php',[
            'page_title'=>$account?'Mon profil':'Compte introuvable','account'=>$account,'values'=>$values,
            'profile_errors'=>$profileErrors,'password_errors'=>$passwordErrors,'profile_notice'=>$profileNotice,'password_notice'=>$passwordNotice,
            'preferences'=>$account ? ($preferences ?: $this->loadPreferences((int) $account['id'])) : ['langue' => 'fr', 'notifications_actives' => 0],
            'language'=>$preferences['langue'] ?? 'fr',
            'preferences_notice'=>$preferencesNotice,'preferences_errors'=>$preferencesErrors,
            'profile_form_token'=>$this->newToken('profile_form_token'),'password_form_token'=>$this->newToken('password_form_token'),
            'email_verified'=>$account !== null && $account['verifie_le'] !== null,'pending_email'=>$account ? (string)($account['nouvelle_adresse_email'] ?? '') : '',
            'navigation'=>$navigation,'user'=>$user,'csrf_token'=>$this->csrfToken(),'base_url'=>$this->config->baseUrl(),'csp_nonce'=>(string)$this->app->get('csp_nonce'),
        ]);
    }

    private function newToken(string $key): string { $token=bin2hex(random_bytes(32)); $this->session->set($key,$token); return $token; }

    /** @return array{langue:string,notifications_actives:int} */
    private function loadPreferences(int $userId): array
    {
        $row = $this->db->fetchRow('SELECT langue,notifications_actives FROM preferences_utilisateur WHERE utilisateur_id=?', [$userId]);
        return [
            'langue' => $row ? (string) $row['langue'] : 'fr',
            'notifications_actives' => $row ? (int) $row['notifications_actives'] : 0,
        ];
    }

    /** @param array{langue:string,notifications_actives:int|string} $preferences */
    private function storePreferencesInSession(array $preferences): void
    {
        $user = $this->session->get('auth_user');
        if (!is_array($user)) { return; }
        $user['langue'] = $preferences['langue'];
        $user['notifications_actives'] = (int) $preferences['notifications_actives'];
        $this->session->set('auth_user', $user);
    }
}
