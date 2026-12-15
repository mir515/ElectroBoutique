<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Administrator-only view of security and business audit events. */
class AdminJournalController
{
    /** @var Engine */ private $app;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var Config */ private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app; $this->db = $db; $this->session = $session; $this->config = $config;
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();
        $action = is_scalar($query['action'] ?? null) ? trim((string) $query['action']) : '';
        $userId = is_scalar($query['utilisateur'] ?? null) && ctype_digit((string) $query['utilisateur']) ? (int) $query['utilisateur'] : 0;
        $from = is_scalar($query['du'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string) $query['du']) ? (string) $query['du'] : '';
        $to = is_scalar($query['au'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string) $query['au']) ? (string) $query['au'] : '';
        $page = is_scalar($query['page'] ?? null) && ctype_digit((string) $query['page']) ? max(1, (int) $query['page']) : 1;
        $where = []; $params = [];
        if ($action !== '') { $where[] = 'j.action=?'; $params[] = $action; }
        if ($userId > 0) { $where[] = 'j.utilisateur_id=?'; $params[] = $userId; }
        if ($from !== '') { $where[] = 'date(j.date_creation)>=date(?)'; $params[] = $from; }
        if ($to !== '') { $where[] = 'date(j.date_creation)<=date(?)'; $params[] = $to; }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $totalRow = $this->db->fetchRow('SELECT COUNT(*) AS total FROM journal_actions j' . $sqlWhere, $params);
        $total = (int) ($totalRow['total'] ?? 0); $perPage = 25;
        $pages = max(1, (int) ceil($total / $perPage)); $page = min($page, $pages);
        $events = $this->db->fetchAll(
            'SELECT j.id,j.utilisateur_id,j.action,j.type_entite,j.entite_id,j.details,j.date_creation,u.prenom,u.nom
             FROM journal_actions j LEFT JOIN utilisateurs u ON u.id=j.utilisateur_id' . $sqlWhere .
            ' ORDER BY j.date_creation DESC,j.id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params
        );
        $user = $this->session->get('auth_user'); $user = is_array($user) ? $user : null;
        $csrf = $this->session->get('csrf_token');
        if (!is_string($csrf) || $csrf === '') { $csrf = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $csrf); }
        $navigation = [
            ['label' => 'Accueil', 'url' => $this->config->baseUrl(), 'active' => false],
            ['label' => 'Commandes', 'url' => $this->config->baseUrl() . 'commandes', 'active' => false],
            ['label' => 'Journal', 'url' => $this->config->baseUrl() . 'admin/journal', 'active' => true],
        ];
        $this->app->render('admin/journal.php', [
            'events' => $events, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => ['action' => $action, 'utilisateur' => $userId, 'du' => $from, 'au' => $to],
            'base_url' => $this->config->baseUrl(), 'user' => $this->session->get('auth_user'),
            'navigation' => $navigation, 'csrf_token' => $csrf,
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }
}
