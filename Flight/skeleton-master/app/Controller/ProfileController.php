<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\EmailVerification;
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
    /** @var EmailVerification */ private $emailVerification;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config, EmailVerification $emailVerification)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->emailVerification = $emailVerification;
    }

    public function show(): void
    {
        $account = $this->currentAccount();
        if (!$account) { $this->notFound(); return; }
        $this->render($account, $this->accountValues($account), [], [], $this->takeFlash('profile_notice'), $this->takeFlash('password_notice'));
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
        $verificationToken = $emailChanged ? bin2hex(random_bytes(32)) : '';
        try {
            $this->db->beginTransaction();
            $this->db->runQuery(
                'UPDATE utilisateurs SET prenom=?,nom=?,adresse_email=? WHERE id=?',
                [$values['prenom'], $values['nom'], $values['adresse_email'], (int) $account['id']]
            );
            if ($emailChanged) {
                $this->db->runQuery(
                    'UPDATE verifications_email SET adresse_email=?, verifie_le=NULL, jeton_hash=?, expire_le=? WHERE utilisateur_id=?',
                    [$values['adresse_email'], hash('sha256', $verificationToken), gmdate('Y-m-d H:i:s', time() + 86400), (int) $account['id']]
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
        if ($emailChanged) {
            $sent = $this->emailVerification->send($values['adresse_email'], $verificationToken);
            $this->session->clear()->regenerate(true);
            $this->session->set('auth_notice', $sent
                ? 'Votre nouvelle adresse doit être confirmée avant de pouvoir accéder à nouveau à votre compte.'
                : ($this->config->isDebug()
                    ? 'Votre nouvelle adresse doit être confirmée. Utilisez le lien de test affiché ci-dessous.'
                    : 'Votre nouvelle adresse doit être confirmée. L’envoi du lien a échoué ; contactez un administrateur.'));
            if ($this->config->isDebug()) {
                $this->session->set('auth_verification_url', $this->emailVerification->localUrl($verificationToken));
            }
            $this->app->redirect($this->config->baseUrl());
            return;
        }
        $user = $this->session->get('auth_user');
        if (is_array($user)) {
            $user['prenom'] = $values['prenom']; $user['nom'] = $values['nom']; $user['adresse_email'] = $values['adresse_email'];
            $this->session->set('auth_user', $user);
        }
        $this->flash('profile_notice', 'Vos informations personnelles ont été mises à jour.');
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
        return $this->db->fetchRow('SELECT u.id,u.prenom,u.nom,u.adresse_email,u.mot_de_passe_hash,u.date_creation,v.verifie_le,r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id=u.role_id LEFT JOIN verifications_email v ON v.utilisateur_id=u.id AND v.adresse_email=u.adresse_email WHERE u.id=? AND u.actif=1', [$id]);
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
        } elseif ($this->db->fetchRow('SELECT id FROM utilisateurs WHERE adresse_email=? COLLATE NOCASE AND id<>?', [$values['adresse_email'], $userId])) {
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
    private function flash(string $key,string $message): void { $this->session->set($key,$message); }
    private function takeFlash(string $key): string { $message=$this->session->get($key); $this->session->delete($key); return is_string($message)?$message:''; }
    private function notFound(): void { $this->app->response()->status(404); $this->render(null, [], [], [], '', ''); }

    /**
     * @param array<string,string> $values
     * @param array<string,string> $profileErrors
     * @param array<string,string> $passwordErrors
     */
    private function render(?Collection $account, array $values, array $profileErrors, array $passwordErrors, string $profileNotice, string $passwordNotice): void
    {
        $user=$this->session->get('auth_user'); $user=is_array($user)?$user:null;
        $role=strtolower((string)($user['role']??''));
        $links=[['Accueil',''],['Clients','clients'],['Produits','produits'],['Commandes','commandes']];
        if (in_array($role,['gestionnaire','administrateur'],true)) { $links[]=['Dashboard','dashboard']; $links[]=['Catégories','categories']; }
        if ($role==='administrateur') { $links[]=['Utilisateurs','utilisateurs']; }
        $links[]=['Mon profil','profil'];
        $navigation=[]; foreach($links as $link){$navigation[]=['label'=>$link[0],'url'=>$this->config->baseUrl().$link[1],'active'=>$link[1]==='profil'];}
        $this->app->render($account?'profile/show.php':'errors/404.php',[
            'page_title'=>$account?'Mon profil':'Compte introuvable','account'=>$account,'values'=>$values,
            'profile_errors'=>$profileErrors,'password_errors'=>$passwordErrors,'profile_notice'=>$profileNotice,'password_notice'=>$passwordNotice,
            'profile_form_token'=>$this->newToken('profile_form_token'),'password_form_token'=>$this->newToken('password_form_token'),
            'navigation'=>$navigation,'user'=>$user,'csrf_token'=>$this->csrfToken(),'base_url'=>$this->config->baseUrl(),'csp_nonce'=>(string)$this->app->get('csp_nonce'),
        ]);
    }

    private function newToken(string $key): string { $token=bin2hex(random_bytes(32)); $this->session->set($key,$token); return $token; }
}
