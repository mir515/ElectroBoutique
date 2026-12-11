<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * ElectroBoutique route shell. Domain pages are deliberately placeholders until
 * their CRUD features are implemented; routes and navigation are available now.
 */
class StoreController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $user = $this->currentUser();
        $navigation = $this->navigation('accueil', $user);
        $notice = $this->session->get('auth_notice') ?? '';
        $this->session->delete('auth_notice');
        $products = $this->db->fetchAll(
            'SELECT p.id, p.nom, p.description, p.marque, p.prix, p.quantite_en_stock,
                    c.nom AS categorie_nom
             FROM produits p
             LEFT JOIN categories c ON c.id = p.categorie_id
             WHERE p.actif = 1 AND p.deleted_at IS NULL
             ORDER BY p.date_creation DESC, p.id DESC
             LIMIT 8'
        );

        $this->app->render('store/home.php', [
            'navigation' => $navigation,
            'user' => $user,
            'csrf_token' => $this->csrfToken(),
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
            'quick_links' => $user !== null && strtolower((string) ($user['role'] ?? '')) === 'utilisateur'
                ? []
                : $this->quickLinks($user),
            'products' => $products,
            'notice' => $notice,
        ]);
    }

    /** @param string|int $id
     *  Retained for the skeleton's controller unit tests; production routes use ClientController.
     */
    public function client($id): void
    {
        $this->renderRecord('clients', $id, 'Fiche client', 'clients');
    }

    public function categories(): void
    {
        $this->renderPage('Catégories', 'categories', 'La gestion des catégories sera ajoutée avec le catalogue.');
    }

    public function products(): void
    {
        $this->renderPage('Produits', 'produits', 'Le catalogue de produits sera ajouté dans le module de gestion des produits.');
    }

    /** @param string|int $id */
    public function product($id): void
    {
        $this->renderRecord('produits', $id, 'Fiche produit', 'produits');
    }

    public function orders(): void
    {
        $this->renderPage('Commandes', 'commandes', 'La liste des commandes sera ajoutée dans le module de gestion des ventes.');
    }

    /** @param string|int $id */
    public function order($id): void
    {
        $this->renderRecord('commandes', $id, 'Détail de la commande', 'commandes');
    }

    public function dashboard(): void
    {
        $this->renderPage('Dashboard', 'dashboard', 'Les indicateurs de la boutique seront ajoutés dans le module du tableau de bord.');
    }

    public function profile(): void
    {
        $this->renderPage('Mon profil', 'profil', 'La gestion du profil sera ajoutée dans le module de compte utilisateur.');
    }

    public function users(): void
    {
        $this->renderPage('Utilisateurs', 'utilisateurs', 'La gestion des comptes sera réservée à l’administrateur.');
    }

    public function notFound(): void
    {
        $this->app->response()->status(404);
        $user = $this->currentUser();
        $this->app->render('errors/404.php', [
            'navigation' => $this->navigation('', $user),
            'user' => $user,
            'csrf_token' => $this->csrfToken(),
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    private function renderPage(string $title, string $active, string $message): void
    {
        $user = $this->currentUser();
        $this->app->render('store/placeholder.php', [
            'title' => $title,
            'active' => $active,
            'message' => $message,
            'navigation' => $this->navigation($active, $user),
            'user' => $user,
            'csrf_token' => $this->csrfToken(),
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    /**
     * Render an existing-record placeholder, or a real 404 when the ID is absent.
     * Table names are fixed by the route methods, never supplied by a request.
     *
     * @param string|int $id
     */
    private function renderRecord(string $table, $id, string $title, string $active): void
    {
        $record = $this->db->fetchRow('SELECT id FROM ' . $table . ' WHERE id = ?', [(int) $id]);
        if ($record === null) {
            $this->notFound();
            return;
        }

        $this->renderPage($title, $active, 'Le détail sera disponible avec le module correspondant.');
    }

    /** @return array<string,mixed>|null */
    private function currentUser(): ?array
    {
        // Authentication stores the current account in this session key with
        // at least its id, first name and role label.
        $user = $this->session->get('auth_user');
        if (!is_array($user) || (int) ($user['id'] ?? 0) < 1) { return null; }
        $current = $this->db->fetchRow(
            'SELECT u.id,u.prenom,u.nom,u.adresse_email,r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.actif=1',
            [(int) $user['id']]
        );
        if (!$current) {
            $this->session->clear()->regenerate(true);
            return null;
        }
        $storedLanguage = $user['langue'] ?? 'fr';
        $language = in_array($storedLanguage, ['fr', 'en'], true) ? (string) $storedLanguage : 'fr';
        $user = [
            'id' => (int) $current['id'],
            'prenom' => (string) $current['prenom'],
            'nom' => (string) $current['nom'],
            'adresse_email' => (string) $current['adresse_email'],
            'role' => (string) $current['role'],
            'langue' => $language,
        ];
        $this->session->set('auth_user', $user);
        return $user;
    }

    /**
     * @param array<string,mixed>|null $user
     * @return array<int,array{label:string,url:string,active:bool}>
     */
    private function navigation(string $active, ?array $user): array
    {
        $links = [
            ['label' => 'Accueil', 'url' => '', 'key' => 'accueil'],
        ];

        if ($user === null) {
            $links[] = ['label' => 'Produits', 'url' => '#catalogue', 'key' => 'catalogue'];
            $links[] = ['label' => 'Connexion', 'url' => 'connexion', 'key' => 'connexion'];
            $links[] = ['label' => 'Inscription', 'url' => 'inscription', 'key' => 'inscription'];
        } else {
            $role = strtolower((string) ($user['role'] ?? ''));

            if ($role === 'utilisateur') {
                $links[] = ['label' => 'Catalogue', 'url' => '#catalogue', 'key' => 'catalogue'];
                $links[] = ['label' => 'Mes commandes', 'url' => 'commandes', 'key' => 'commandes'];
                $links[] = ['label' => 'Mon profil', 'url' => 'profil', 'key' => 'profil'];
            } elseif (in_array($role, ['gestionnaire', 'administrateur'], true)) {
                $links[] = ['label' => 'Clients', 'url' => 'clients', 'key' => 'clients'];
                $links[] = ['label' => 'Produits', 'url' => 'produits', 'key' => 'produits'];
                $links[] = ['label' => 'Commandes', 'url' => 'commandes', 'key' => 'commandes'];
                $links[] = ['label' => 'Dashboard', 'url' => 'dashboard', 'key' => 'dashboard'];
                $links[] = ['label' => 'Catégories', 'url' => 'categories', 'key' => 'categories'];
                if ($role === 'administrateur') {
                    $links[] = ['label' => 'Utilisateurs', 'url' => 'utilisateurs', 'key' => 'utilisateurs'];
                }
                $links[] = ['label' => 'Mon profil', 'url' => 'profil', 'key' => 'profil'];
            }
        }

        $navigation = [];
        foreach ($links as $link) {
            $navigation[] = [
                'label' => $link['label'],
                'url' => $this->config->baseUrl() . $link['url'],
                'active' => $link['key'] === $active,
            ];
        }

        return $navigation;
    }

    /**
     * @param array<string,mixed>|null $user
     * @return array<int,array{label:string,url:string}>
     */
    private function quickLinks(?array $user): array
    {
        $navigation = $this->navigation('', $user);
        $links = [];
        foreach ($navigation as $item) {
            if ($item['url'] !== $this->config->baseUrl()) {
                $links[] = ['label' => $item['label'], 'url' => $item['url']];
            }
        }
        return $links;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }
}
