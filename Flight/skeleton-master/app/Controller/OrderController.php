<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CommandeModel;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/** Order creation, history, and controlled status transitions. */
class OrderController
{
    /** @var Engine */ private $app;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var Config */ private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $state = $this->listState($this->queryData());
        $where = [];
        $params = [];
        if ($state['q'] !== '') { $where[] = '(c.numero LIKE ? OR cl.nom LIKE ? OR cl.prenom LIKE ?)'; $term = '%' . $state['q'] . '%'; array_push($params, $term, $term, $term); }
        if ($state['client'] > 0) { $where[] = 'c.client_id=?'; $params[] = $state['client']; }
        if ($state['status'] > 0) { $where[] = 'c.statut_id=?'; $params[] = $state['status']; }
        if ($state['from'] !== '') { $where[] = 'date(c.date_commande)>=date(?)'; $params[] = $state['from']; }
        if ($state['to'] !== '') { $where[] = 'date(c.date_commande)<=date(?)'; $params[] = $state['to']; }
        if ($state['overdue']) {
            $where[] = 'c.date_echeance IS NOT NULL AND c.date_echeance<? AND s.libelle NOT IN (?,?)';
            $today = (new \DateTimeImmutable('now'))->format('Y-m-d');
            array_push($params, $today, 'Terminée', 'Annulée');
        }
        if (!$this->canManage()) { $where[] = 'c.utilisateur_id=?'; $params[] = $this->currentUserId(); }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->fetchRow('SELECT COUNT(*) AS total FROM commandes c JOIN clients cl ON cl.id=c.client_id JOIN statuts_commande s ON s.id=c.statut_id' . $whereSql, $params);
        $total = (int) ($count['total'] ?? 0);
        $perPage = 10;
        $pages = max(1, (int) ceil($total / $perPage));
        $state['page'] = min($state['page'], $pages);
        $sorts = ['numero' => 'c.numero', 'client' => 'cl.nom', 'date' => 'c.date_commande', 'total' => 'montant'];
        $direction = $state['sens'] === 'desc' ? 'DESC' : 'ASC';
        $offset = ($state['page'] - 1) * $perPage;
        $orders = $this->db->fetchAll(
            'SELECT c.id,c.numero,c.date_commande,c.date_echeance,cl.prenom,cl.nom,s.libelle AS statut,
                    COALESCE(SUM(l.quantite*l.prix_unitaire),0) AS montant
             FROM commandes c JOIN clients cl ON cl.id=c.client_id JOIN statuts_commande s ON s.id=c.statut_id
             LEFT JOIN lignes_commande l ON l.commande_id=c.id' . $whereSql .
             ' GROUP BY c.id ORDER BY ' . $sorts[$state['tri']] . ' ' . $direction . ', c.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        $this->render('orders/index.php', 'Commandes', [
            'orders' => $orders, 'filters' => $state, 'total' => $total, 'pages' => $pages,
            'can_manage' => $this->canManage(),
            'clients' => $this->db->fetchAll('SELECT id,prenom,nom FROM clients WHERE deleted_at IS NULL ORDER BY nom,prenom'),
            'statuses' => $this->db->fetchAll('SELECT id,libelle FROM statuts_commande ORDER BY id'),
            'notice' => $this->takeFlash(), 'list_url' => $this->listUrl($state), 'page_urls' => $this->pageUrls($state, $pages),
        ]);
    }

    public function newOrder(): void
    {
        $values = $this->emptyOrder();
        $query = $this->queryData();
        $clientId = $this->scalar($query['client'] ?? '');
        if (ctype_digit($clientId) && $this->db->fetchRow('SELECT id FROM clients WHERE id=? AND deleted_at IS NULL', [(int) $clientId])) {
            $values['client_id'] = $clientId;
        }
        $productId = $this->scalar($query['produit'] ?? '');
        if (ctype_digit($productId) && $this->db->fetchRow('SELECT id FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL AND quantite_en_stock>0', [(int) $productId])) {
            $values['lines'][0]['product_id'] = $productId;
        }
        $this->form($values, [], null);
    }

    public function createOrder(): void
    {
        $data = $this->orderInput();
        if (!$this->validPost()) { $this->form($data, [], 'La session du formulaire a expiré. Réessayez.'); return; }
        $submissionKey = (string) $data['cle_soumission'];
        if (!$this->validSubmissionKey($submissionKey)) {
            $data['cle_soumission'] = '';
            $this->form($data, [], 'Le formulaire a expiré. Vérifiez les informations puis réessayez.');
            return;
        }
        $existing = $this->findOrderBySubmissionKey($submissionKey);
        if ($existing) { $this->redirectToExistingSubmission($existing); return; }
        $errors = $this->validateOrder($data);
        if ($errors) { $this->form($data, $errors, null); return; }
        if (!$this->consumeToken('order_form_token', $this->scalar($data['form_token'] ?? ''))) {
            $this->flash('Ce formulaire a déjà été envoyé. Vérifiez la liste des commandes.');
            $this->app->redirect($this->config->baseUrl() . 'commandes');
            return;
        }

        $user = $this->session->get('auth_user');
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $this->db->beginTransaction();
        try {
            $pending = $this->status('En attente');
            if (!$pending) { throw new \RuntimeException('Le statut initial est introuvable.'); }
            $number = 'CMD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $orderId = CommandeModel::creer([
                'numero' => $number,
                'client_id' => (int) $data['client_id'],
                'utilisateur_id' => $userId ?: null,
                'statut_id' => (int) $pending['id'],
                'notes' => $data['notes'],
                'cle_soumission' => $submissionKey,
                'date_echeance' => $data['date_echeance'],
            ]);
            $this->db->runQuery('INSERT INTO historique_statuts_commande (commande_id,ancien_statut_id,nouveau_statut_id,utilisateur_id) VALUES (?,NULL,?,?)', [$orderId, (int) $pending['id'], $userId ?: null]);
            foreach ($data['lines'] as $line) {
                $productId = (int) $line['product_id'];
                $quantity = (int) $line['quantity'];
                $product = $this->db->fetchRow('SELECT id,reference,nom,prix,quantite_en_stock FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [$productId]);
                if (!$product || (int) $product['quantite_en_stock'] < $quantity) { throw new \DomainException('Stock insuffisant pour le produit sélectionné.'); }
                $updated = $this->db->runQuery('UPDATE produits SET quantite_en_stock=quantite_en_stock-? WHERE id=? AND actif=1 AND deleted_at IS NULL AND quantite_en_stock>=?', [$quantity, $productId, $quantity]);
                if ($updated->rowCount() !== 1) { throw new \DomainException('Le stock a changé pendant la commande. Réessayez.'); }
                $this->db->runQuery('INSERT INTO lignes_commande (commande_id,produit_id,reference_produit,nom_produit,quantite,prix_unitaire) VALUES (?,?,?,?,?,?)', [$orderId, $productId, (string) $product['reference'], (string) $product['nom'], $quantity, (int) $product['prix']]);
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $existing = $this->findOrderBySubmissionKey($submissionKey);
            if ($existing) { $this->redirectToExistingSubmission($existing); return; }
            $message = $exception instanceof \DomainException ? $exception->getMessage() : 'La commande n’a pas pu être enregistrée. Vérifiez les données et réessayez.';
            $this->form($data, ['lines' => $message], null);
            return;
        }
        $this->flash('Commande créée. Le stock a été réservé et les prix enregistrés dans les lignes.');
        $this->app->redirect($this->config->baseUrl() . 'commandes/' . $orderId);
    }

    /** @param string|int $id */
    public function show($id): void
    {
        $order = $this->findVisibleOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        $lines = $this->db->fetchAll('SELECT * FROM lignes_commande WHERE commande_id=? ORDER BY id', [(int) $id]);
        $statusHistory = $this->db->fetchAll(
            'SELECT h.date_changement, ancien.libelle AS ancien_statut, nouveau.libelle AS nouveau_statut,
                    u.prenom, u.nom
             FROM historique_statuts_commande h
             LEFT JOIN statuts_commande ancien ON ancien.id=h.ancien_statut_id
             JOIN statuts_commande nouveau ON nouveau.id=h.nouveau_statut_id
             LEFT JOIN utilisateurs u ON u.id=h.utilisateur_id
             WHERE h.commande_id=? ORDER BY h.date_changement ASC,h.id ASC',
            [(int) $id]
        );
        $total = 0;
        foreach ($lines as $line) { $total += (int) $line['quantite'] * (int) $line['prix_unitaire']; }
        $state = $this->listState($this->queryData());
        $transitions = $this->transitions((string) $order['statut']);
        $this->render('orders/show.php', 'Détail de la commande', [
            'order' => $order, 'lines' => $lines, 'total' => $total, 'transitions' => $transitions, 'status_history' => $statusHistory,
            'can_manage' => $this->canManage(), 'list_url' => $this->listUrl($state), 'notice' => $this->takeFlash(),
        ]);
    }

    /** @param string|int $id */
    public function changeStatus($id): void
    {
        $order = $this->findOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        $data = $this->postData();
        $target = $this->scalar($data['statut'] ?? '');
        $allowed = $this->transitions((string) $order['statut']);
        if ($target === 'Annulée') {
            $this->flash('Pour annuler, confirmez cette action sur la page dédiée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id . '/annuler');
            return;
        }
        if (!in_array($target, $allowed, true)) {
            $this->flash('Cette transition de statut n’est pas autorisée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $status = $this->status($target);
        if (!$status) { $this->app->response()->status(409); return; }
        $currentStatus = $this->status((string) $order['statut']);
        $this->db->beginTransaction();
        try {
            $statement = $currentStatus ? $this->db->runQuery('UPDATE commandes SET statut_id=? WHERE id=? AND statut_id=?', [(int) $status['id'], (int) $id, (int) $currentStatus['id']]) : null;
            if (!$statement || $statement->rowCount() !== 1) { throw new \DomainException('Le statut a changé entre-temps. Rechargez la commande avant de réessayer.'); }
            $this->db->runQuery('INSERT INTO historique_statuts_commande (commande_id,ancien_statut_id,nouveau_statut_id,utilisateur_id) VALUES (?,?,?,?)', [(int) $id, (int) $currentStatus['id'], (int) $status['id'], $this->currentUserId() ?: null]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $this->flash($exception instanceof \DomainException ? $exception->getMessage() : 'Le statut n’a pas pu être enregistré. Réessayez.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $this->flash('Le statut de la commande a été mis à jour.');
        $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
    }

    /** @param string|int $id */
    public function confirmCancel($id): void
    {
        $order = $this->findOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        if (!in_array((string) $order['statut'], ['En attente', 'Confirmée'], true)) {
            $this->flash('Cette commande ne peut plus être annulée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $token = bin2hex(random_bytes(32));
        $this->session->set('cancel_order_' . (int) $id, $token);
        $this->render('orders/cancel.php', 'Annuler une commande', ['order' => $order, 'cancel_token' => $token]);
    }

    /** @param string|int $id */
    public function cancel($id): void
    {
        $order = $this->findOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        $data = $this->postData();
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        if (!$this->consumeToken('cancel_order_' . (int) $id, $this->scalar($data['cancel_token'] ?? ''))) {
            $this->flash('La confirmation a expiré. La commande est conservée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        if (!in_array((string) $order['statut'], ['En attente', 'Confirmée'], true)) {
            $this->flash('Cette commande ne peut plus être annulée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $cancelled = $this->status('Annulée');
        if (!$cancelled) { $this->app->response()->status(409); return; }
        $this->db->beginTransaction();
        try {
            $current = $this->findOrder((int) $id);
            if (!$current || !in_array((string) $current['statut'], ['En attente', 'Confirmée'], true)) {
                throw new \DomainException('La commande a déjà changé d’état et ne peut plus être annulée.');
            }
            $currentStatus = $this->status((string) $current['statut']);
            $changed = $currentStatus ? $this->db->runQuery('UPDATE commandes SET statut_id=? WHERE id=? AND statut_id=?', [(int) $cancelled['id'], (int) $id, (int) $currentStatus['id']]) : null;
            if (!$changed || $changed->rowCount() !== 1) { throw new \DomainException('La commande a déjà été modifiée.'); }
            $this->db->runQuery('INSERT INTO historique_statuts_commande (commande_id,ancien_statut_id,nouveau_statut_id,utilisateur_id) VALUES (?,?,?,?)', [(int) $id, (int) $currentStatus['id'], (int) $cancelled['id'], $this->currentUserId() ?: null]);
            $lines = $this->db->fetchAll('SELECT produit_id,quantite FROM lignes_commande WHERE commande_id=?', [(int) $id]);
            foreach ($lines as $line) {
                if ($line['produit_id'] !== null) { $this->db->runQuery('UPDATE produits SET quantite_en_stock=quantite_en_stock+? WHERE id=?', [(int) $line['quantite'], (int) $line['produit_id']]); }
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $this->flash($exception instanceof \DomainException ? $exception->getMessage() : 'La commande n’a pas pu être annulée. Aucune modification n’a été conservée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $this->flash('Commande annulée. Le stock des produits encore au catalogue a été rétabli.');
        $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
    }

    /**
     * @param array<string,mixed> $values
     * @param array<string,string> $errors
     */
    private function form(array $values, array $errors, ?string $message, ?Collection $order = null): void
    {
        if (!$order && !$this->validSubmissionKey($values['cle_soumission'] ?? '')) { $values['cle_soumission'] = bin2hex(random_bytes(32)); }
        $token = bin2hex(random_bytes(32));
        $this->session->set('order_form_token', $token);
        $title = $order ? 'Modifier les articles de la commande ' . $order['numero'] : 'Nouvelle commande';
        $this->render('orders/form.php', $title, [
            'values' => $values, 'errors' => $errors, 'message' => $message, 'form_token' => $token,
            'cle_soumission' => $order ? '' : (string) $values['cle_soumission'],
            'order' => $order,
            'clients' => $this->db->fetchAll('SELECT id,prenom,nom FROM clients WHERE deleted_at IS NULL ORDER BY nom,prenom'),
            'products' => $this->db->fetchAll('SELECT id,reference,nom,prix,quantite_en_stock FROM produits WHERE actif=1 AND deleted_at IS NULL ORDER BY nom'),
        ]);
    }

    /** @param string|int $id */
    public function editOrder($id): void
    {
        $order = $this->findOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        if (!in_array((string) $order['statut'], ['En attente', 'Confirmée'], true)) {
            $this->flash('Les articles ne peuvent être modifiés que pour une commande en attente ou confirmée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $lines = $this->db->fetchAll('SELECT produit_id,quantite FROM lignes_commande WHERE commande_id=? ORDER BY id', [(int) $id]);
        foreach ($lines as $line) {
            if ($line['produit_id'] === null || !$this->db->fetchRow('SELECT id FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [(int) $line['produit_id']])) {
                $this->flash('Cette commande contient un produit retiré du catalogue ; ses articles historiques ne peuvent pas être modifiés.');
                $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
                return;
            }
        }
        $this->form(['client_id' => (string) $order['client_id'], 'notes' => (string) ($order['notes'] ?? ''), 'date_echeance' => (string) ($order['date_echeance'] ?? ''), 'lines' => array_map(static function ($line): array { return ['product_id' => (string) $line['produit_id'], 'quantity' => (string) $line['quantite']]; }, $lines)], [], null, $order);
    }

    /** @param string|int $id */
    public function updateOrder($id): void
    {
        $order = $this->findOrder((int) $id);
        if (!$order) { $this->notFound(); return; }
        $data = $this->orderInput();
        $data['client_id'] = (string) $order['client_id'];
        if (!$this->validPost()) { $this->form($data, [], 'La session du formulaire a expiré. Réessayez.', $order); return; }
        if (!in_array((string) $order['statut'], ['En attente', 'Confirmée'], true)) {
            $this->flash('Les articles ne peuvent plus être modifiés pour cette commande.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }
        $errors = $this->validateEditedLines($data['lines']);
        $errors = array_merge($errors, $this->validateDueDate((string) $data['date_echeance']));
        if (strlen((string) $data['notes']) > 2000) { $errors['notes'] = 'Les notes ne peuvent pas dépasser 2 000 caractères.'; }
        if ($errors) { $this->form($data, $errors, null, $order); return; }
        if (!$this->consumeToken('order_form_token', $this->scalar($data['form_token'] ?? ''))) {
            $this->flash('Ce formulaire a déjà été envoyé. Vérifiez la commande.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
            return;
        }

        $this->db->beginTransaction();
        try {
            $current = $this->findOrder((int) $id);
            if (!$current || !in_array((string) $current['statut'], ['En attente', 'Confirmée'], true)) { throw new \DomainException('La commande n’est plus modifiable.'); }
            $oldLines = $this->db->fetchAll('SELECT produit_id,quantite FROM lignes_commande WHERE commande_id=? ORDER BY id', [(int) $id]);
            $oldQuantities = [];
            foreach ($oldLines as $line) {
                if ($line['produit_id'] === null) { throw new \DomainException('Un ancien article n’est plus lié au catalogue ; la commande ne peut pas être modifiée.'); }
                $productId = (int) $line['produit_id'];
                if (!$this->db->fetchRow('SELECT id FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [$productId])) { throw new \DomainException('Un ancien produit a été retiré du catalogue ; la commande ne peut pas être modifiée.'); }
                $oldQuantities[$productId] = ($oldQuantities[$productId] ?? 0) + (int) $line['quantite'];
            }
            $newQuantities = [];
            foreach ($data['lines'] as $line) { $productId = (int) $line['product_id']; $newQuantities[$productId] = ($newQuantities[$productId] ?? 0) + (int) $line['quantity']; }
            foreach (array_unique(array_merge(array_keys($oldQuantities), array_keys($newQuantities))) as $productId) {
                $delta = ($newQuantities[$productId] ?? 0) - ($oldQuantities[$productId] ?? 0);
                if ($delta > 0) {
                    $reserved = $this->db->runQuery('UPDATE produits SET quantite_en_stock=quantite_en_stock-? WHERE id=? AND actif=1 AND deleted_at IS NULL AND quantite_en_stock>=?', [$delta, $productId, $delta]);
                    if ($reserved->rowCount() !== 1) { throw new \DomainException('Stock insuffisant pour un des produits sélectionnés.'); }
                } elseif ($delta < 0) {
                    $this->db->runQuery('UPDATE produits SET quantite_en_stock=quantite_en_stock+? WHERE id=?', [abs($delta), $productId]);
                }
            }
            $this->db->runQuery('DELETE FROM lignes_commande WHERE commande_id=?', [(int) $id]);
            foreach ($data['lines'] as $line) {
                $product = $this->db->fetchRow('SELECT id,reference,nom,prix FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [(int) $line['product_id']]);
                if (!$product) { throw new \DomainException('Un des produits sélectionnés n’est plus disponible.'); }
                $this->db->runQuery('INSERT INTO lignes_commande (commande_id,produit_id,reference_produit,nom_produit,quantite,prix_unitaire) VALUES (?,?,?,?,?,?)', [(int) $id, (int) $product['id'], (string) $product['reference'], (string) $product['nom'], (int) $line['quantity'], (int) $product['prix']]);
            }
            CommandeModel::modifier((int) $id, [
                'notes' => $data['notes'],
                'date_echeance' => $data['date_echeance'],
            ]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            $errors = ['lines' => $exception instanceof \DomainException ? $exception->getMessage() : 'La commande n’a pas pu être modifiée. Aucune modification n’a été conservée.'];
            $this->form($data, $errors, null, $order);
            return;
        }
        $this->flash('Les articles ont été mis à jour. Le stock et le total sont recalculés à partir des lignes enregistrées.');
        $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $id);
    }

    /**
     * @param array<int,array<string,string>> $lines
     * @return array<string,string>
     */
    private function validateEditedLines(array $lines): array
    {
        $errors = []; $quantities = [];
        foreach ($lines as $index => $line) {
            $productId = (string) ($line['product_id'] ?? ''); $quantity = (string) ($line['quantity'] ?? '');
            if ($productId === '') { continue; }
            if (!ctype_digit($productId) || (int) $productId < 1) { $errors['line_' . $index] = 'Choisissez un produit dans cette ligne.'; continue; }
            if (!ctype_digit($quantity) || (int) $quantity < 1) { $errors['line_' . $index] = 'La quantité doit être un entier supérieur à zéro.'; continue; }
            $quantities[(int) $productId] = ($quantities[(int) $productId] ?? 0) + (int) $quantity;
        }
        if (!$quantities) { $errors['lines'] = 'Ajoutez au moins un produit à la commande.'; }
        foreach (array_keys($quantities) as $productId) {
            $product = $this->db->fetchRow('SELECT id FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [$productId]);
            if (!$product) { $errors['lines'] = 'Un des produits sélectionnés n’est plus disponible.'; continue; }
            // Final stock availability is checked transactionally using the difference from this order's current reservation.
        }
        return $errors;
    }

    /** @return array<string,mixed> */
    private function emptyOrder(): array { return ['client_id' => '', 'notes' => '', 'date_echeance' => '', 'lines' => [['product_id' => '', 'quantity' => '1']]]; }

    /** @return array<string,mixed> */
    private function orderInput(): array
    {
        $data = $this->postData();
        $lines = [];
        $rawLines = $data['lines'] ?? [];
        if (is_array($rawLines)) { foreach ($rawLines as $line) { if (!is_array($line)) { continue; } $lines[] = ['product_id' => trim($this->scalar($line['product_id'] ?? '')), 'quantity' => trim($this->scalar($line['quantity'] ?? '1'))]; } }
        return ['client_id' => trim($this->scalar($data['client_id'] ?? '')), 'notes' => trim($this->scalar($data['notes'] ?? '')), 'date_echeance' => trim($this->scalar($data['date_echeance'] ?? '')), 'lines' => $lines, 'form_token' => $this->scalar($data['form_token'] ?? ''), 'cle_soumission' => trim($this->scalar($data['cle_soumission'] ?? ''))];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,string>
     */
    private function validateOrder(array $data): array
    {
        $errors = [];
        if (!ctype_digit((string) $data['client_id']) || !$this->db->fetchRow('SELECT id FROM clients WHERE id=? AND deleted_at IS NULL', [(int) $data['client_id']])) { $errors['client_id'] = 'Sélectionnez un client existant.'; }
        if (strlen((string) $data['notes']) > 2000) { $errors['notes'] = 'Les notes ne peuvent pas dépasser 2 000 caractères.'; }
        $errors = array_merge($errors, $this->validateDueDate((string) $data['date_echeance']));
        $lines = $data['lines'] ?? [];
        $validLines = [];
        $quantities = [];
        foreach ($lines as $index => $line) {
            $productId = (string) ($line['product_id'] ?? ''); $quantity = (string) ($line['quantity'] ?? '');
            if ($productId === '') { continue; }
            if (!ctype_digit($productId) || (int) $productId < 1) { $errors['line_' . $index] = 'Choisissez un produit dans cette ligne.'; continue; }
            if (!ctype_digit($quantity) || (int) $quantity < 1) { $errors['line_' . $index] = 'La quantité doit être un entier supérieur à zéro.'; continue; }
            $quantities[(int) $productId] = ($quantities[(int) $productId] ?? 0) + (int) $quantity;
            $validLines[] = ['product_id' => (string) (int) $productId, 'quantity' => (string) (int) $quantity];
        }
        if (!$validLines) { $errors['lines'] = 'Ajoutez au moins un produit à la commande.'; }
        foreach ($quantities as $productId => $quantity) {
            $product = $this->db->fetchRow('SELECT id,quantite_en_stock FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [$productId]);
            if (!$product) { $errors['lines'] = 'Un des produits sélectionnés n’est plus disponible.'; }
            elseif ((int) $product['quantite_en_stock'] < $quantity) { $errors['lines'] = 'Stock insuffisant pour un des produits sélectionnés.'; }
        }
        if (!$errors) { $data['lines'] = $validLines; }
        return $errors;
    }

    /** @param array<string,mixed> $query
     *  @return array{q:string,client:int,status:int,from:string,to:string,overdue:bool,tri:string,sens:string,page:int}
     */
    private function listState(array $query): array
    {
        $sort = $this->scalar($query['tri'] ?? 'date');
        $direction = strtolower($this->scalar($query['sens'] ?? 'desc'));
        $page = $query['page'] ?? 1;
        $from = $this->scalar($query['du'] ?? ''); $to = $this->scalar($query['au'] ?? '');
        return [
            'q' => trim(substr($this->scalar($query['q'] ?? ''), 0, 150)), 'client' => max(0, (int) $this->scalar($query['client'] ?? 0)),
            'status' => max(0, (int) $this->scalar($query['statut'] ?? 0)), 'from' => $this->validDate($from) ? $from : '', 'to' => $this->validDate($to) ? $to : '', 'overdue' => $this->scalar($query['retard'] ?? '') === '1',
            'tri' => in_array($sort, ['numero','client','date','total'], true) ? $sort : 'date', 'sens' => $direction === 'asc' ? 'asc' : 'desc',
            'page' => max(1, is_scalar($page) ? (int) $page : 1),
        ];
    }

    private function validDate(string $value): bool { $date = \DateTime::createFromFormat('!Y-m-d', $value); return $date !== false && $date->format('Y-m-d') === $value; }
    /** @return array<string,string> */
    private function validateDueDate(string $value): array
    {
        return $value !== '' && !$this->validDate($value)
            ? ['date_echeance' => 'Saisissez une date d’échéance valide au format jour, mois et année.']
            : [];
    }
    /** @return array<string,mixed> */ private function queryData(): array { return $this->app->request()->query->getData(); }
    /** @return array<string,mixed> */ private function postData(): array { return $this->app->request()->data->getData(); }
    /** @param mixed $value */
    private function scalar($value): string { return is_scalar($value) ? (string) $value : ''; }
    private function validPost(): bool { $data = $this->postData(); $known = $this->session->get('csrf_token'); $sent = $this->scalar($data['csrf_token'] ?? ''); return $this->app->request()->method === 'POST' && is_string($known) && $sent !== '' && hash_equals($known, $sent); }
    private function csrfToken(): string { $token = $this->session->get('csrf_token'); if (!is_string($token) || $token === '') { $token = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $token); } return $token; }
    private function consumeToken(string $key, string $sent): bool { $known = $this->session->get($key); if (!is_string($known) || $sent === '' || !hash_equals($known, $sent)) { return false; } $this->session->delete($key); return true; }
    private function validSubmissionKey(string $key): bool { return preg_match('/^[a-f0-9]{64}$/D', $key) === 1; }
    private function findOrderBySubmissionKey(string $key): ?Collection
    {
        if (!$this->validSubmissionKey($key)) { return null; }
        return $this->db->fetchRow('SELECT id,utilisateur_id FROM commandes WHERE cle_soumission=?', [$key]);
    }
    private function redirectToExistingSubmission(Collection $order): void
    {
        $ownerId = (int) ($order['utilisateur_id'] ?? 0);
        if ($this->canManage() || $ownerId === $this->currentUserId()) {
            $this->flash('Cette commande avait déjà été enregistrée.');
            $this->app->redirect($this->config->baseUrl() . 'commandes/' . (int) $order['id']);
            return;
        }
        $this->flash('Ce formulaire a déjà été traité. Vérifiez la liste de vos commandes.');
        $this->app->redirect($this->config->baseUrl() . 'commandes');
    }
    private function status(string $label): ?Collection { return $this->db->fetchRow('SELECT id,libelle FROM statuts_commande WHERE libelle=? COLLATE NOCASE', [$label]); }
    private function findOrder(int $id): ?Collection
    {
        $order = CommandeModel::trouver($id);
        if (!$order) { return null; }
        $relations = $this->db->fetchRow(
            'SELECT cl.prenom AS client_prenom,cl.nom AS client_nom,cl.adresse_email AS client_email,s.libelle AS statut
             FROM clients cl,statuts_commande s WHERE cl.id=? AND s.id=?',
            [(int) $order['client_id'], (int) $order['statut_id']]
        );
        return $relations ? new Collection(array_merge($order, $relations->jsonSerialize())) : null;
    }
    private function findVisibleOrder(int $id): ?Collection
    {
        if ($id < 1) { return null; }
        if ($this->canManage()) { return $this->findOrder($id); }
        return $this->db->fetchRow(
            'SELECT c.*,cl.prenom AS client_prenom,cl.nom AS client_nom,cl.adresse_email AS client_email,s.libelle AS statut FROM commandes c JOIN clients cl ON cl.id=c.client_id JOIN statuts_commande s ON s.id=c.statut_id WHERE c.id=? AND c.utilisateur_id=?',
            [$id, $this->currentUserId()]
        );
    }
    private function currentUserId(): int
    {
        $user = $this->session->get('auth_user');
        return is_array($user) ? max(0, (int) ($user['id'] ?? 0)) : 0;
    }
    private function canManage(): bool { $user = $this->session->get('auth_user'); return is_array($user) && in_array(strtolower((string) ($user['role'] ?? '')), ['gestionnaire','administrateur'], true); }
    /** @return array<int,string> */ private function transitions(string $status): array { if ($status === 'En attente') { return ['Confirmée','Annulée']; } if ($status === 'Confirmée') { return ['Expédiée','Annulée']; } if ($status === 'Expédiée') { return ['Terminée']; } return []; }
    private function flash(string $message): void { $this->session->set('order_notice', $message); }
    private function takeFlash(): string { $message = $this->session->get('order_notice'); $this->session->delete('order_notice'); return is_string($message) ? $message : ''; }
    /** @param array<string,mixed> $state */
    private function listUrl(array $state): string { return $this->config->baseUrl() . 'commandes' . ($this->queryFromState($state) ? '?' . http_build_query($this->queryFromState($state)) : ''); }
    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private function queryFromState(array $state): array { $query=[]; foreach (['q'=>'q','client'=>'client','status'=>'statut','from'=>'du','to'=>'au','tri'=>'tri','sens'=>'sens','page'=>'page','overdue'=>'retard'] as $key=>$name) { $value=$state[$key]??''; if ($key==='overdue' && $value===true) { $query[$name]='1'; continue; } if ($value!=='' && $value!==0 && $value!==false && !($key==='page' && $value===1) && !(($key==='tri' && $value==='date') || ($key==='sens' && $value==='desc'))) { $query[$name]=$value; } } return $query; }
    /**
     * @param array<string,mixed> $state
     * @return array<int,string>
     */
    private function pageUrls(array $state, int $pages): array { $urls=[]; for ($i=1;$i<=$pages;$i++) { $state['page']=$i; $urls[$i]=$this->listUrl($state); } return $urls; }
    private function notFound(): void { $this->app->response()->status(404); $this->render('errors/404.php','Commande introuvable',[]); }

    /** @param array<string,mixed> $extra */
    private function render(string $view, string $title, array $extra): void
    {
        $user = $this->session->get('auth_user'); $user = is_array($user) ? $user : null;
        $role = strtolower((string) ($user['role'] ?? ''));
        if ($role === 'utilisateur') {
            $links = [['Accueil',''],['Catalogue','#catalogue'],['Mes commandes','commandes'],['Mon profil','profil']];
        } else {
            $links = [['Accueil',''],['Clients','clients'],['Produits','produits'],['Commandes','commandes']];
        }
        if (in_array($role,['gestionnaire','administrateur'],true)) { $links[]=['Dashboard','dashboard']; $links[]=['Catégories','categories']; }
        if ($role==='administrateur') { $links[]=['Corbeille','corbeille']; $links[]=['Utilisateurs','utilisateurs']; }
        $navigation=[]; foreach ($links as $item) { $navigation[]=['label'=>$item[0],'url'=>$this->config->baseUrl().$item[1],'active'=>$item[1]==='commandes']; }
        $this->app->render($view,array_merge($extra,['page_title'=>$title,'navigation'=>$navigation,'user'=>$user,'csrf_token'=>$this->csrfToken(),'base_url'=>$this->config->baseUrl(),'csp_nonce'=>(string)$this->app->get('csp_nonce')]));
    }
}
