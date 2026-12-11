<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

/**
 * Client directory and client records.
 * @phpstan-type ClientListState array{q:string,ville:string,tri:string,sens:string,page:int}
 */
class ClientController
{
    /** @var Engine */
    private $app;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;
    /** @var Config */
    private $config;
    /** @var AuditLogger */
    private $auditLogger;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->auditLogger = new AuditLogger($db, $config);
    }

    public function index(): void
    {
        $state = $this->listState($this->queryData());
        $where = [];
        $params = [];
        if ($state['q'] !== '') {
            $where[] = '(prenom LIKE ? OR nom LIKE ? OR adresse_email LIKE ? OR telephone LIKE ? OR adresse LIKE ? OR ville LIKE ?)';
            $term = '%' . $state['q'] . '%';
            array_push($params, $term, $term, $term, $term, $term, $term);
        }
        if ($state['ville'] !== '') {
            $where[] = 'ville LIKE ?';
            $params[] = '%' . $state['ville'] . '%';
        }
        $whereSql = ' WHERE deleted_at IS NULL' . ($where ? ' AND ' . implode(' AND ', $where) : '');
        $count = $this->db->fetchRow('SELECT COUNT(*) AS total FROM clients' . $whereSql, $params);
        $total = (int) ($count['total'] ?? 0);
        $perPage = 10;
        $pages = max(1, (int) ceil($total / $perPage));
        $state['page'] = min($state['page'], $pages);
        $sortColumns = [
            'nom' => 'nom',
            'email' => 'adresse_email',
            'ville' => 'ville',
            'creation' => 'date_creation',
        ];
        $direction = $state['sens'] === 'desc' ? 'DESC' : 'ASC';
        $offset = ($state['page'] - 1) * $perPage;
        $clients = $this->db->fetchAll(
            'SELECT id, prenom, nom, adresse_email, telephone, ville, date_creation FROM clients'
            . $whereSql . ' ORDER BY ' . $sortColumns[$state['tri']] . ' ' . $direction . ', id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        $this->render('clients/index.php', 'Clients', [
            'clients' => $clients,
            'filters' => $state,
            'total' => $total,
            'pages' => $pages,
            'notice' => $this->takeFlash(),
            'list_url' => $this->listUrl($state),
            'new_url' => $this->urlWithState('clients/nouveau', $state),
            'page_urls' => $this->pageUrls($state, $pages),
        ]);
    }

    public function nouveau(): void
    {
        $this->form(null, $this->emptyClient(), [], null, $this->listState($this->queryData()));
    }

    public function creer(): void
    {
        $data = $this->clientInput();
        $state = $this->listState($this->postState());
        if (!$this->validPost()) {
            $this->form(null, $data, [], 'La session du formulaire a expiré. Réessayez.', $state);
            return;
        }
        $submissionKey = $data['cle_soumission'];
        if (!$this->validSubmissionKey($submissionKey)) {
            $data['cle_soumission'] = '';
            $this->form(null, $data, [], 'Le formulaire a expiré. Vérifiez les informations puis réessayez.', $state);
            return;
        }
        $existing = $this->findClientBySubmissionKey($submissionKey);
        if ($existing) {
            $this->flash('Ce client avait déjà été enregistré.');
            $this->app->redirect($existing['deleted_at'] === null
                ? $this->urlWithState('clients/' . (int) $existing['id'], $state)
                : $this->listUrl($state));
            return;
        }
        $errors = $this->validateClient($data);
        if ($errors) {
            $this->form(null, $data, $errors, null, $state);
            return;
        }
        if (!$this->consumeSubmissionToken('client_form_token', $this->postedToken())) {
            $this->flash('Ce formulaire a déjà été envoyé. Vérifiez la liste des clients.');
            $this->app->redirect($this->listUrl($state));
            return;
        }
        try {
            $this->db->runQuery(
                'INSERT INTO clients (prenom, nom, adresse_email, telephone, adresse, ville, cle_soumission) VALUES (?, ?, ?, ?, ?, ?, ?)',
                array_merge($this->clientValues($data), [$submissionKey])
            );
        } catch (PDOException $exception) {
            $existing = $this->findClientBySubmissionKey($submissionKey);
            if ($existing) {
                $this->flash('Ce client avait déjà été enregistré.');
                $this->app->redirect($existing['deleted_at'] === null
                    ? $this->urlWithState('clients/' . (int) $existing['id'], $state)
                    : $this->listUrl($state));
                return;
            }
            $this->logTechnicalError('Création client', $exception);
            $this->form(null, $data, [], 'Impossible d’enregistrer le client pour le moment. Vérifiez les informations puis réessayez.', $state);
            return;
        }
        $this->flash('Le client a été ajouté.');
        $this->app->redirect($this->listUrl($state));
    }

    /** @param string|int $id */
    public function afficher($id): void
    {
        $client = $this->findClient((int) $id);
        if (!$client) { $this->notFound(); return; }
        $state = $this->listState($this->queryData());
        $orders = $this->db->fetchAll(
            'SELECT c.id, c.numero, c.date_commande, s.libelle AS statut,
                    COALESCE((SELECT SUM(l.quantite * l.prix_unitaire) FROM lignes_commande l WHERE l.commande_id = c.id), 0) AS total
             FROM commandes c JOIN statuts_commande s ON s.id = c.statut_id
             WHERE c.client_id = ? ORDER BY c.date_commande DESC, c.id DESC',
            [(int) $id]
        );
        $this->render('clients/show.php', 'Fiche client', [
            'client' => $client,
            'orders' => $orders,
            'list_url' => $this->listUrl($state),
            'edit_url' => $this->urlWithState('clients/' . (int) $id . '/modifier', $state),
            'delete_url' => $this->urlWithState('clients/' . (int) $id . '/supprimer', $state),
            'can_delete' => $this->canDelete(),
            'new_order_url' => $this->config->baseUrl() . 'commandes/nouvelle?client=' . (int) $id,
            'notice' => $this->takeFlash(),
        ]);
    }

    /** @param string|int $id */
    public function modifier($id): void
    {
        $client = $this->findClient((int) $id);
        if (!$client) { $this->notFound(); return; }
        $state = $this->listState($this->queryData());
        $values = [];
        foreach ($this->emptyClient() as $key => $default) { $values[$key] = (string) ($client[$key] ?? $default); }
        $this->form($client, $values, [], null, $state);
    }

    /** @param string|int $id */
    public function mettreAJour($id): void
    {
        $client = $this->findClient((int) $id);
        if (!$client) { $this->notFound(); return; }
        $data = $this->clientInput();
        $state = $this->listState($this->postState());
        if (!$this->validPost()) {
            $this->form($client, $data, [], 'La session du formulaire a expiré. Réessayez.', $state);
            return;
        }
        $errors = $this->validateClient($data, (int) $id);
        if ($errors) {
            $this->form($client, $data, $errors, null, $state);
            return;
        }
        if (!$this->consumeSubmissionToken('client_form_token', $this->postedToken())) {
            $this->flash('Ce formulaire a déjà été envoyé.');
            $this->app->redirect($this->urlWithState('clients/' . (int) $id, $state));
            return;
        }
        try {
            $values = $this->clientValues($data);
            $values[] = (int) $id;
            $this->db->runQuery('UPDATE clients SET prenom=?, nom=?, adresse_email=?, telephone=?, adresse=?, ville=? WHERE id=?', $values);
        } catch (PDOException $exception) {
            $this->logTechnicalError('Modification client', $exception);
            $this->form($client, $data, [], 'Impossible d’enregistrer les modifications pour le moment. Réessayez.', $state);
            return;
        }
        $this->flash('Les coordonnées du client ont été mises à jour.');
        $this->app->redirect($this->urlWithState('clients/' . (int) $id, $state));
    }

    /** @param string|int $id */
    public function confirmerSuppression($id): void
    {
        $client = $this->findClient((int) $id);
        if (!$client) { $this->notFound(); return; }
        $state = $this->listState($this->queryData());
        $hasOrders = $this->hasOrders((int) $id);
        $this->session->set('client_delete_token', bin2hex(random_bytes(32)));
        $this->render('clients/delete.php', 'Suppression du client', [
            'client' => $client,
            'has_orders' => $hasOrders,
            'delete_token' => $this->session->get('client_delete_token'),
            'return' => $state,
            'list_url' => $this->listUrl($state),
            'detail_url' => $this->urlWithState('clients/' . (int) $id, $state),
        ]);
    }

    /** @param string|int $id */
    public function supprimer($id): void
    {
        $client = $this->findClient((int) $id);
        if (!$client) { $this->notFound(); return; }
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        $state = $this->listState($this->postState());
        if (!$this->consumeSubmissionToken('client_delete_token', $this->postedToken())) {
            $this->flash('La confirmation de suppression a expiré. Le client est conservé.');
            $this->app->redirect($this->urlWithState('clients/' . (int) $id, $state));
            return;
        }
        if ($this->hasOrders((int) $id)) {
            $this->flash('Ce client ne peut pas être supprimé : des commandes lui sont associées.');
            $this->app->redirect($this->urlWithState('clients/' . (int) $id, $state));
            return;
        }
        try {
            $this->db->runQuery("UPDATE clients SET deleted_at=datetime('now') WHERE id=? AND deleted_at IS NULL", [(int) $id]);
            $actor = $this->session->get('auth_user');
            $this->auditLogger->record(is_array($actor) ? (int) ($actor['id'] ?? 0) : null, 'client.deleted', 'client', (int) $id, 'Client placé dans la corbeille');
        } catch (PDOException $exception) {
            $this->logTechnicalError('Suppression client', $exception);
            $this->flash('Impossible de supprimer ce client pour le moment. Il a été conservé.');
            $this->app->redirect($this->urlWithState('clients/' . (int) $id, $state));
            return;
        }
        $this->flash('Le client a été placé dans la corbeille.');
        $this->app->redirect($this->listUrl($state));
    }

    /** @param Collection|null $client
     *  @param array<string,string> $values
     *  @param array<string,string> $errors
     *  @param ClientListState $state
     */
    private function form(?Collection $client, array $values, array $errors, ?string $message, array $state): void
    {
        $this->session->set('client_form_token', bin2hex(random_bytes(32)));
        if (!$client && !$this->validSubmissionKey($values['cle_soumission'] ?? '')) { $values['cle_soumission'] = bin2hex(random_bytes(32)); }
        $action = $client ? 'clients/' . (int) $client['id'] . '/modifier' : 'clients/nouveau';
        $this->render('clients/form.php', $client ? 'Modifier un client' : 'Nouveau client', [
            'client' => $client,
            'values' => $values,
            'errors' => $errors,
            'message' => $message,
            'form_token' => $this->session->get('client_form_token'),
            'cle_soumission' => $client ? '' : $values['cle_soumission'],
            'return' => $state,
            'action_url' => $this->urlWithState($action, $state),
            'cancel_url' => $client ? $this->urlWithState('clients/' . (int) $client['id'], $state) : $this->listUrl($state),
        ]);
    }

    /** @return array<string,string> */
    private function clientInput(): array
    {
        $data = $this->postData();
        $values = [];
        foreach (array_keys($this->emptyClient()) as $key) { $values[$key] = trim($this->scalarString($data[$key] ?? '')); }
        $values['cle_soumission'] = trim($this->scalarString($data['cle_soumission'] ?? ''));
        return $values;
    }

    /** @return array<string,string> */
    private function emptyClient(): array
    {
        return ['prenom' => '', 'nom' => '', 'adresse_email' => '', 'telephone' => '', 'adresse' => '', 'ville' => ''];
    }

    /**
     * @param array<string,string> $data
     * @return array<string,string>
     */
    private function validateClient(array $data, int $exceptId = 0): array
    {
        $errors = [];
        foreach (['prenom' => 'Le prénom', 'nom' => 'Le nom'] as $field => $label) {
            if ($data[$field] === '') { $errors[$field] = $label . ' est obligatoire.'; }
            elseif (strlen($data[$field]) > 100) { $errors[$field] = $label . ' ne peut pas dépasser 100 caractères.'; }
        }
        if ($data['adresse_email'] !== '') {
            if (strlen($data['adresse_email']) > 254 || filter_var($data['adresse_email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors['adresse_email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
            } elseif ($this->db->fetchRow('SELECT id FROM clients WHERE adresse_email=? COLLATE NOCASE AND id<>?', [$data['adresse_email'], $exceptId])) {
                $errors['adresse_email'] = 'Cette adresse e-mail est déjà associée à un client.';
            }
        }
        if ($data['telephone'] !== '' && (strlen($data['telephone']) > 30 || !preg_match('/^[+0-9(). -]{5,30}$/', $data['telephone']))) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide (30 caractères maximum).';
        }
        if (strlen($data['adresse']) > 255) { $errors['adresse'] = 'L’adresse ne peut pas dépasser 255 caractères.'; }
        if (strlen($data['ville']) > 100) { $errors['ville'] = 'La ville ne peut pas dépasser 100 caractères.'; }
        return $errors;
    }

    /**
     * @param array<string,string> $data
     * @return array<int,mixed>
     */
    private function clientValues(array $data): array
    {
        return [$data['prenom'], $data['nom'], $data['adresse_email'] ?: null, $data['telephone'] ?: null, $data['adresse'] ?: null, $data['ville'] ?: null];
    }

    /** @param array<string,mixed> $query
     *  @return ClientListState
     */
    private function listState(array $query): array
    {
        $sorts = ['nom', 'email', 'ville', 'creation'];
        $sort = $this->scalarString($query['tri'] ?? 'nom');
        $q = trim(substr($this->scalarString($query['q'] ?? ''), 0, 150));
        $ville = trim(substr($this->scalarString($query['ville'] ?? ''), 0, 100));
        $direction = strtolower($this->scalarString($query['sens'] ?? 'asc'));
        $page = $query['page'] ?? 1;
        return [
            'q' => $q,
            'ville' => $ville,
            'tri' => in_array($sort, $sorts, true) ? $sort : 'nom',
            'sens' => $direction === 'desc' ? 'desc' : 'asc',
            'page' => max(1, is_scalar($page) ? (int) $page : 1),
        ];
    }

    /** @return array<string,mixed> */
    private function queryData(): array { return $this->app->request()->query->getData(); }
    /** @return array<string,mixed> */
    private function postData(): array { return $this->app->request()->data->getData(); }

    /** @return array<string,mixed> */
    private function postState(): array
    {
        $data = $this->postData();
        return ['q' => $data['retour_q'] ?? '', 'ville' => $data['retour_ville'] ?? '', 'tri' => $data['retour_tri'] ?? 'nom', 'sens' => $data['retour_sens'] ?? 'asc', 'page' => $data['retour_page'] ?? 1];
    }

    /** @param ClientListState $state */
    private function listUrl(array $state): string { return $this->urlWithState('clients', $state); }
    /** @param ClientListState $state */
    private function urlWithState(string $path, array $state): string
    {
        $query = [];
        foreach (['q', 'ville', 'tri', 'sens', 'page'] as $key) {
            $value = $state[$key] ?? null;
            if ($value !== null && $value !== '' && !($key === 'page' && (int) $value === 1) && !(in_array($key, ['tri', 'sens'], true) && $value === ($key === 'tri' ? 'nom' : 'asc'))) { $query[$key] = $value; }
        }
        return $this->config->baseUrl() . $path . ($query ? '?' . http_build_query($query) : '');
    }

    /**
     * @param ClientListState $state
     * @return array<int,string>
     */
    private function pageUrls(array $state, int $pages): array
    {
        $urls = [];
        for ($i = 1; $i <= $pages; $i++) { $state['page'] = $i; $urls[$i] = $this->listUrl($state); }
        return $urls;
    }

    private function findClient(int $id): ?Collection { return $id > 0 ? $this->db->fetchRow('SELECT * FROM clients WHERE id=? AND deleted_at IS NULL', [$id]) : null; }
    private function findClientBySubmissionKey(string $key): ?Collection
    {
        if (!$this->validSubmissionKey($key)) { return null; }
        return $this->db->fetchRow('SELECT id,deleted_at FROM clients WHERE cle_soumission=?', [$key]);
    }
    private function validSubmissionKey(string $key): bool { return preg_match('/^[a-f0-9]{64}$/D', $key) === 1; }
    private function hasOrders(int $id): bool { return $this->db->fetchRow('SELECT id FROM commandes WHERE client_id=? LIMIT 1', [$id]) !== null; }
    private function canDelete(): bool { $user = $this->session->get('auth_user'); return is_array($user) && in_array(strtolower((string) ($user['role'] ?? '')), ['gestionnaire', 'administrateur'], true); }
    private function notFound(): void { $this->app->response()->status(404); $this->render('errors/404.php', 'Client introuvable', []); }
    private function csrfToken(): string { $token = $this->session->get('csrf_token'); if (!is_string($token) || $token === '') { $token = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $token); } return $token; }
    private function validPost(): bool { $d = $this->postData(); $sent = $this->scalarString($d['csrf_token'] ?? ''); $known = $this->session->get('csrf_token'); return $this->app->request()->method === 'POST' && is_string($known) && $sent !== '' && hash_equals($known, $sent); }
    private function postedToken(): string { return $this->scalarString($this->postData()['form_token'] ?? ''); }
    private function consumeSubmissionToken(string $key, string $sent): bool
    {
        $known = $this->session->get($key);
        if (!is_string($known) || $sent === '' || !hash_equals($known, $sent)) { return false; }
        $this->session->delete($key);
        return true;
    }
    /** @param mixed $value */
    private function scalarString($value): string { return is_scalar($value) ? (string) $value : ''; }
    private function flash(string $message): void { $this->session->set('client_notice', $message); }

    private function logTechnicalError(string $context, \Throwable $exception): void
    {
        if ($this->config->isDebug()) {
            error_log('[ElectroBoutique][' . $context . '] ' . get_class($exception) . ': ' . $exception->getMessage());
        }
    }
    private function takeFlash(): string { $message = $this->session->get('client_notice'); $this->session->delete('client_notice'); return is_string($message) ? $message : ''; }

    /** @param array<string,mixed> $extra */
    private function render(string $view, string $title, array $extra): void
    {
        $user = $this->session->get('auth_user');
        $user = is_array($user) ? $user : null;
        $role = strtolower((string) ($user['role'] ?? ''));
        $links = [['Accueil', '']];
        if ($user !== null) {
            $links[] = ['Clients', 'clients']; $links[] = ['Produits', 'produits']; $links[] = ['Commandes', 'commandes'];
            if (in_array($role, ['gestionnaire', 'administrateur'], true)) { $links[] = ['Dashboard', 'dashboard']; $links[] = ['Catégories', 'categories']; }
            if ($role === 'administrateur') { $links[] = ['Corbeille', 'corbeille']; $links[] = ['Utilisateurs', 'utilisateurs']; }
            $links[] = ['Mon profil', 'profil'];
        }
        $navigation = [];
        foreach ($links as $item) { $navigation[] = ['label' => $item[0], 'url' => $this->config->baseUrl() . $item[1], 'active' => $item[1] === 'clients']; }
        $this->app->render($view, array_merge($extra, [
            'page_title' => $title,
            'navigation' => $navigation,
            'user' => $user,
            'csrf_token' => $this->csrfToken(),
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]));
    }
}
