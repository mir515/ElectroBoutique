<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use DateInterval;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Manager dashboard backed by order snapshots and current catalog stock. */
class DashboardController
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
        $today = new DateTimeImmutable('today');
        $query = $this->app->request()->query->getData();
        $fromRaw = $this->scalar($query['du'] ?? '');
        $toRaw = $this->scalar($query['au'] ?? '');
        $from = $this->parseDate($fromRaw) ?: $today->modify('first day of this month');
        $to = $this->parseDate($toRaw) ?: $today;
        $message = '';
        if ($fromRaw !== '' && !$this->parseDate($fromRaw)) { $message = 'La date de début était invalide ; la période par défaut est affichée.'; }
        if ($toRaw !== '' && !$this->parseDate($toRaw)) { $message = 'La date de fin était invalide ; la période par défaut est affichée.'; }
        if ($from > $to) { $from = $today->modify('first day of this month'); $to = $today; $message = 'La date de début doit précéder la date de fin. La période par défaut est affichée.'; }
        $maxStart = $to->sub(new DateInterval('P365D'));
        if ($from < $maxStart) { $from = $maxStart; $message = 'La période est limitée à 366 jours ; la date de début a été ajustée.'; }
        $fromDate = $from->format('Y-m-d');
        $toDate = $to->format('Y-m-d');

        $orders = $this->db->fetchRow('SELECT COUNT(*) AS total FROM commandes WHERE date(date_commande) BETWEEN date(?) AND date(?)', [$fromDate, $toDate]);
        $ordersToday = $this->db->fetchRow('SELECT COUNT(*) AS total FROM commandes WHERE date(date_commande)=date(?)', [$today->format('Y-m-d')]);
        $sales = $this->db->fetchRow(
            "SELECT COALESCE(SUM(l.quantite*l.prix_unitaire),0) AS total
             FROM commandes c JOIN statuts_commande s ON s.id=c.statut_id
             JOIN lignes_commande l ON l.commande_id=c.id
             WHERE date(c.date_commande) BETWEEN date(?) AND date(?)
               AND s.libelle IN ('Confirmée','Expédiée','Terminée')",
            [$fromDate, $toDate]
        );
        $lowStock = $this->db->fetchRow('SELECT COUNT(*) AS total FROM produits WHERE actif=1 AND deleted_at IS NULL AND quantite_en_stock<=seuil_alerte_stock');
        $overdue = $this->db->fetchRow(
            "SELECT COUNT(*) AS total
             FROM commandes c JOIN statuts_commande s ON s.id=c.statut_id
             WHERE c.date_echeance IS NOT NULL AND date(c.date_echeance)<date(?)
               AND s.libelle NOT IN (?,?)",
            [$today->format('Y-m-d'), 'Terminée', 'Annulée']
        );
        $pendingStatus = $this->db->fetchRow("SELECT id FROM statuts_commande WHERE libelle='En attente' COLLATE NOCASE");
        $pending = $pendingStatus ? $this->db->fetchRow('SELECT COUNT(*) AS total FROM commandes WHERE statut_id=?', [(int) $pendingStatus['id']]) : null;

        $dailyRows = $this->db->fetchAll(
            "SELECT date(c.date_commande) AS jour, COALESCE(SUM(l.quantite*l.prix_unitaire),0) AS montant
             FROM commandes c JOIN statuts_commande s ON s.id=c.statut_id
             JOIN lignes_commande l ON l.commande_id=c.id
             WHERE date(c.date_commande) BETWEEN date(?) AND date(?)
               AND s.libelle IN ('Confirmée','Expédiée','Terminée')
             GROUP BY date(c.date_commande) ORDER BY jour",
            [$fromDate, $toDate]
        );
        $dailySales = [];
        foreach ($dailyRows as $row) { $dailySales[(string) $row['jour']] = (int) $row['montant']; }
        $chart = [];
        $cursor = $from;
        while ($cursor <= $to) {
            $key = $cursor->format('Y-m-d');
            $chart[] = ['date' => $key, 'label' => $cursor->format('d/m'), 'sales' => $dailySales[$key] ?? 0];
            $cursor = $cursor->add(new DateInterval('P1D'));
        }
        $maxSales = 0;
        foreach ($chart as $day) { $maxSales = max($maxSales, (int) $day['sales']); }
        $pendingCount = (int) ($pending['total'] ?? 0);
        $lowStockCount = (int) ($lowStock['total'] ?? 0);
        $authNotice = $this->session->get('auth_notice') ?? '';
        $this->session->delete('auth_notice');
        $this->render([
            'auth_notice' => $authNotice,
            'from' => $fromDate, 'to' => $toDate,
            'period_label' => $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y'),
            'message' => $message,
            'order_count' => (int) ($orders['total'] ?? 0),
            'orders_today' => (int) ($ordersToday['total'] ?? 0),
            'sales_total' => (int) ($sales['total'] ?? 0),
            'low_stock_count' => $lowStockCount,
            'overdue_count' => (int) ($overdue['total'] ?? 0),
            'pending_count' => $pendingCount,
            'pending_url' => $this->config->baseUrl() . 'commandes' . ($pendingStatus ? '?statut=' . (int) $pendingStatus['id'] : ''),
            'low_stock_url' => $this->config->baseUrl() . 'produits?stock=alerte',
            'overdue_url' => $this->config->baseUrl() . 'commandes?retard=1',
            'chart' => $chart, 'chart_max' => $maxSales,
        ]);
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) { return null; }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** @param mixed $value */
    private function scalar($value): string { return is_scalar($value) ? (string) $value : ''; }

    /** @param array<string,mixed> $data */
    private function render(array $data): void
    {
        $user = $this->session->get('auth_user'); $user = is_array($user) ? $user : null;
        if ($user !== null && !in_array($user['langue'] ?? 'fr', ['fr', 'en'], true)) { $user['langue'] = 'fr'; }
        $role = strtolower((string) ($user['role'] ?? ''));
        $links = [['Accueil',''],['Clients','clients'],['Produits','produits'],['Commandes','commandes'],['Dashboard','dashboard'],['Catégories','categories']];
        if ($role === 'administrateur') { $links[]=['Corbeille','corbeille']; $links[]=['Utilisateurs','utilisateurs']; }
        $navigation=[]; foreach ($links as $link) { $navigation[]=['label'=>$link[0],'url'=>$this->config->baseUrl().$link[1],'active'=>$link[1]==='dashboard']; }
        $this->app->render('dashboard/index.php', array_merge($data,[
            'page_title'=>'Tableau de bord', 'navigation'=>$navigation, 'user'=>$user,
            'language' => $user['langue'] ?? 'fr',
            'csrf_token'=>$this->csrfToken(), 'base_url'=>$this->config->baseUrl(), 'csp_nonce'=>(string)$this->app->get('csp_nonce'),
        ]));
    }

    private function csrfToken(): string
    {
        $token=$this->session->get('csrf_token');
        if (!is_string($token)||$token==='') { $token=bin2hex(random_bytes(32)); $this->session->set('csrf_token',$token); }
        return $token;
    }
}
