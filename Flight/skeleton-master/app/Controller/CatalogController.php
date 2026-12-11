<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/** Catalogue and category operations. Mutations are also guarded by route middleware. */
class CatalogController
{
    /** @var Engine */ private $app;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var Config */ private $config;
    /** @var AuditLogger */ private $auditLogger;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
        $this->auditLogger = new AuditLogger($db, $config);
    }

    public function categories(): void
    {
        $this->render('store/categories.php', 'Catégories', [
            'categories' => $this->db->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id=c.id AND p.actif=1 AND p.deleted_at IS NULL) AS nombre_produits FROM categories c WHERE c.deleted_at IS NULL ORDER BY c.nom'),
            'notice' => $this->notice(),
        ]);
    }

    public function newCategory(): void { $this->categoryForm(null, [], [], null); }

    public function createCategory(): void
    {
        if (!$this->validPost()) { $this->categoryForm(null, $this->categoryInput(), [], 'La session du formulaire a expiré. Réessayez.'); return; }
        $data = $this->categoryInput();
        $errors = $this->validateCategory($data);
        if ($errors) { $this->categoryForm(null, $data, $errors, null); return; }
        try {
            $this->db->runQuery('INSERT INTO categories (nom, description) VALUES (?, ?)', [$data['nom'], $data['description'] ?: null]);
        } catch (\Throwable $exception) {
            $this->categoryForm(null, $data, ['nom' => 'Une catégorie porte déjà ce nom.'], null);
            return;
        }
        $this->flash('Catégorie créée.');
        $this->app->redirect($this->config->baseUrl() . 'categories');
    }

    /** @param string|int $id */
    public function category($id): void
    {
        $category = $this->db->fetchRow('SELECT * FROM categories WHERE id=? AND deleted_at IS NULL', [(int) $id]);
        if (!$category) { $this->notFound(); return; }
        $products = $this->db->fetchAll('SELECT id,reference,nom,prix,quantite_en_stock,seuil_alerte_stock FROM produits WHERE categorie_id=? AND actif=1 AND deleted_at IS NULL ORDER BY nom', [(int) $id]);
        $this->render('store/category.php', 'Catégorie', ['category' => $category, 'products' => $products]);
    }

    /** @param string|int $id */
    public function editCategory($id): void
    {
        $category = $this->findCategory((int) $id);
        if (!$category) { $this->notFound(); return; }
        $this->categoryForm($category, ['nom' => (string) $category['nom'], 'description' => (string) ($category['description'] ?? '')], [], null);
    }

    /** @param string|int $id */
    public function updateCategory($id): void
    {
        $category = $this->findCategory((int) $id);
        if (!$category) { $this->notFound(); return; }
        $data = $this->categoryInput();
        if (!$this->validPost()) { $this->categoryForm($category, $data, [], 'La session du formulaire a expiré. Réessayez.'); return; }
        $errors = $this->validateCategory($data, (int) $id);
        if ($errors) { $this->categoryForm($category, $data, $errors, null); return; }
        $this->db->runQuery('UPDATE categories SET nom=?, description=? WHERE id=?', [$data['nom'], $data['description'] ?: null, (int) $id]);
        $this->flash('Catégorie modifiée.');
        $this->app->redirect($this->config->baseUrl() . 'categories');
    }

    /** @param string|int $id */
    public function deleteCategory($id): void
    {
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        if (!$this->findCategory((int) $id)) { $this->notFound(); return; }
        $products = $this->db->fetchRow('SELECT COUNT(*) AS total FROM produits WHERE categorie_id=? AND deleted_at IS NULL', [(int) $id]);
        if ((int) ($products['total'] ?? 0) > 0) { $this->flash('Réaffectez d’abord les produits de cette catégorie avant de la supprimer.'); $this->app->redirect($this->config->baseUrl() . 'categories'); return; }
        $this->db->runQuery("UPDATE categories SET deleted_at=datetime('now') WHERE id=? AND deleted_at IS NULL", [(int) $id]);
        $actor = $this->session->get('auth_user');
        $this->auditLogger->record(is_array($actor) ? (int) ($actor['id'] ?? 0) : null, 'category.deleted', 'categorie', (int) $id, 'Catégorie placée dans la corbeille');
        $this->flash('Catégorie placée dans la corbeille.');
        $this->app->redirect($this->config->baseUrl() . 'categories');
    }

    public function products(): void
    {
        $q = $this->queryInput();
        $page = max(1, (int) ($q['page'] ?? 1));
        $perPage = 10;
        $categoryId = max(0, (int) ($q['categorie'] ?? 0));
        $stock = in_array(($q['stock'] ?? ''), ['rupture', 'bas', 'alerte', 'ok'], true) ? (string) $q['stock'] : '';
        $sorts = ['nom' => 'p.nom', 'reference' => 'p.reference', 'prix' => 'p.prix', 'stock' => 'p.quantite_en_stock'];
        $sort = isset($sorts[$q['tri'] ?? '']) ? (string) $q['tri'] : 'nom';
        $direction = strtolower((string) ($q['sens'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $where = ['p.actif=1', 'p.deleted_at IS NULL']; $params = [];
        if (trim((string) ($q['q'] ?? '')) !== '') { $where[] = '(p.nom LIKE ? OR p.reference LIKE ? OR p.marque LIKE ?)'; $term = '%' . trim((string) $q['q']) . '%'; array_push($params, $term, $term, $term); }
        if ($categoryId > 0) { $where[] = 'p.categorie_id=?'; $params[] = $categoryId; }
        if ($stock === 'rupture') { $where[] = 'p.quantite_en_stock=0'; }
        elseif ($stock === 'bas') { $where[] = 'p.quantite_en_stock>0 AND p.quantite_en_stock<=p.seuil_alerte_stock'; }
        elseif ($stock === 'alerte') { $where[] = 'p.quantite_en_stock<=p.seuil_alerte_stock'; }
        elseif ($stock === 'ok') { $where[] = 'p.quantite_en_stock>p.seuil_alerte_stock'; }
        $clause = implode(' AND ', $where);
        $count = $this->db->fetchRow('SELECT COUNT(*) AS total FROM produits p WHERE ' . $clause, $params);
        $total = (int) ($count['total'] ?? 0);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $products = $this->db->fetchAll('SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON c.id=p.categorie_id WHERE ' . $clause . ' ORDER BY ' . $sorts[$sort] . ' ' . $direction . ', p.id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        $this->render('store/products.php', 'Produits', [
            'products' => $products, 'categories' => $this->db->fetchAll('SELECT id,nom FROM categories WHERE deleted_at IS NULL ORDER BY nom'),
            'filters' => ['q' => (string) ($q['q'] ?? ''), 'categorie' => $categoryId, 'stock' => $stock, 'tri' => $sort, 'sens' => strtolower($direction)],
            'page' => $page, 'pages' => $pages, 'total' => $total, 'notice' => $this->notice(),
        ]);
    }

    /** @param string|int $id */
    public function product($id): void
    {
        $product = $this->db->fetchRow('SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON c.id=p.categorie_id WHERE p.id=? AND p.actif=1 AND p.deleted_at IS NULL', [(int) $id]);
        if (!$product) { $this->notFound(); return; }
        $q = $this->queryInput();
        $returnUrl = $this->config->baseUrl() . 'produits' . ($q ? '?' . http_build_query($q) : '');
        $this->render('store/product.php', 'Fiche produit', ['product' => $product, 'return_url' => $returnUrl]);
    }

    public function newProduct(): void { $this->productForm(null, $this->emptyProduct(), [], null); }

    public function createProduct(): void
    {
        $data = $this->productInput();
        if (!$this->validPost()) { $this->productForm(null, $data, [], 'La session du formulaire a expiré. Réessayez.'); return; }
        $errors = $this->validateProduct($data);
        if ($errors) { $this->productForm(null, $data, $errors, null); return; }
        $this->db->runQuery('INSERT INTO produits (categorie_id,reference,nom,description,marque,unite,prix,quantite_en_stock,seuil_alerte_stock) VALUES (?,?,?,?,?,?,?,?,?)', $this->productValues($data));
        $this->flash('Produit créé.');
        $this->app->redirect($this->config->baseUrl() . 'produits');
    }

    /** @param string|int $id */
    public function editProduct($id): void
    {
        $product = $this->findProduct((int) $id);
        if (!$product) { $this->notFound(); return; }
        $this->productForm($product, $this->productRowInput($product), [], null);
    }

    /** @param string|int $id */
    public function updateProduct($id): void
    {
        $product = $this->findProduct((int) $id);
        if (!$product) { $this->notFound(); return; }
        $data = $this->productInput();
        if (!$this->validPost()) { $this->productForm($product, $data, [], 'La session du formulaire a expiré. Réessayez.'); return; }
        $errors = $this->validateProduct($data, (int) $id);
        if ($errors) { $this->productForm($product, $data, $errors, null); return; }
        $values = $this->productValues($data); $values[] = (int) $id;
        $this->db->runQuery('UPDATE produits SET categorie_id=?,reference=?,nom=?,description=?,marque=?,unite=?,prix=?,quantite_en_stock=?,seuil_alerte_stock=? WHERE id=?', $values);
        $this->flash('Produit modifié.');
        $this->app->redirect($this->config->baseUrl() . 'produits');
    }

    /** @param string|int $id */
    public function deleteProduct($id): void
    {
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        if (!$this->findProduct((int) $id)) { $this->notFound(); return; }
        // Order lines retain their reference/name/price snapshots; FK sets produit_id to NULL.
        $this->db->runQuery("UPDATE produits SET deleted_at=datetime('now') WHERE id=? AND deleted_at IS NULL", [(int) $id]);
        $actor = $this->session->get('auth_user');
        $this->auditLogger->record(is_array($actor) ? (int) ($actor['id'] ?? 0) : null, 'product.deleted', 'produit', (int) $id, 'Produit placé dans la corbeille');
        $this->flash('Produit placé dans la corbeille. Son historique de commande est conservé.');
        $this->app->redirect($this->config->baseUrl() . 'produits');
    }

    public function trash(): void
    {
        $items = [];
        foreach ([
            ['clients', 'Client', 'prenom || \' \' || nom AS nom'],
            ['categories', 'Catégorie', 'nom'],
            ['produits', 'Produit', 'nom || \' (\' || reference || \')\' AS nom'],
        ] as $entity) {
            foreach ($this->db->fetchAll('SELECT id,' . $entity[2] . ',deleted_at FROM ' . $entity[0] . ' WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC') as $row) {
                $items[] = ['type' => $entity[0], 'label' => $entity[1], 'id' => (int) $row['id'], 'nom' => (string) $row['nom'], 'deleted_at' => (string) $row['deleted_at']];
            }
        }
        $this->render('store/trash.php', 'Corbeille', ['items' => $items, 'notice' => $this->notice()]);
    }

    /** @param string|int $id */
    public function restoreTrash(string $type, $id): void
    {
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        $tables = ['clients' => 'clients', 'categories' => 'categories', 'produits' => 'produits'];
        if (!isset($tables[$type])) { $this->notFound(); return; }
        if ($type === 'produits') {
            $product = $this->db->fetchRow('SELECT categorie_id FROM produits WHERE id=? AND deleted_at IS NOT NULL', [(int) $id]);
            if ($product && $product['categorie_id'] !== null && $this->db->fetchRow('SELECT id FROM categories WHERE id=? AND deleted_at IS NOT NULL', [(int) $product['categorie_id']])) {
                $this->flash('Restaurez d’abord la catégorie associée, puis restaurez le produit.');
                $this->app->redirect($this->config->baseUrl() . 'corbeille');
                return;
            }
        }
        $restored = $this->db->runQuery('UPDATE ' . $tables[$type] . ' SET deleted_at=NULL WHERE id=? AND deleted_at IS NOT NULL', [(int) $id]);
        if ($restored && $restored->rowCount() === 1) {
            $actor = $this->session->get('auth_user');
            $details = [
                'clients' => 'Client restauré depuis la corbeille',
                'categories' => 'Catégorie restaurée depuis la corbeille',
                'produits' => 'Produit restauré depuis la corbeille',
            ];
            $this->auditLogger->record(is_array($actor) ? (int) ($actor['id'] ?? 0) : null, 'record.restored', $type, (int) $id, $details[$type]);
        }
        $this->flash('L’élément a été restauré.');
        $this->app->redirect($this->config->baseUrl() . 'corbeille');
    }

    /** @param string|int $id */
    public function purgeTrash(string $type, $id): void
    {
        if (!$this->validPost()) { $this->app->response()->status(400); return; }
        $tables = ['clients' => 'clients', 'categories' => 'categories', 'produits' => 'produits'];
        if (!isset($tables[$type])) { $this->notFound(); return; }
        $retained = $this->db->fetchRow(
            "SELECT id FROM " . $tables[$type] . " WHERE id=? AND deleted_at IS NOT NULL AND datetime(deleted_at)<=datetime('now','-90 days')",
            [(int) $id]
        );
        if (!$retained) {
            $this->flash('Les éléments sont conservés au moins 90 jours avant leur suppression définitive.');
            $this->app->redirect($this->config->baseUrl() . 'corbeille');
            return;
        }
        if ($type === 'clients' && $this->db->fetchRow('SELECT id FROM commandes WHERE client_id=? LIMIT 1', [(int) $id])) {
            $this->flash('Ce client est conservé, car des commandes font référence à son historique.');
            $this->app->redirect($this->config->baseUrl() . 'corbeille');
            return;
        }
        $deleted = $this->db->runQuery('DELETE FROM ' . $tables[$type] . ' WHERE id=? AND deleted_at IS NOT NULL', [(int) $id]);
        if ($deleted && $deleted->rowCount() === 1) {
            $actor = $this->session->get('auth_user');
            $this->auditLogger->record(is_array($actor) ? (int) ($actor['id'] ?? 0) : null, 'record.purged', $type, (int) $id, 'Élément supprimé définitivement de la corbeille');
        }
        $this->flash('L’élément a été supprimé définitivement.');
        $this->app->redirect($this->config->baseUrl() . 'corbeille');
    }

    /**
     * @param array<string,string> $values
     * @param array<string,string> $errors
     */
    private function categoryForm(?Collection $category, array $values, array $errors, ?string $message): void
    {
        $this->render('store/category-form.php', $category ? 'Modifier une catégorie' : 'Nouvelle catégorie', ['category' => $category, 'values' => $values, 'errors' => $errors, 'message' => $message]);
    }

    /**
     * @param array<string,string> $values
     * @param array<string,string> $errors
     */
    private function productForm(?Collection $product, array $values, array $errors, ?string $message): void
    {
        $this->render('store/product-form.php', $product ? 'Modifier un produit' : 'Nouveau produit', ['product' => $product, 'values' => $values, 'errors' => $errors, 'message' => $message, 'categories' => $this->db->fetchAll('SELECT id,nom FROM categories WHERE deleted_at IS NULL ORDER BY nom')]);
    }

    /** @return array<string,string> */
    private function categoryInput(): array
    {
        $d = $this->postData(); return ['nom' => trim((string) ($d['nom'] ?? '')), 'description' => trim((string) ($d['description'] ?? ''))];
    }

    /** @return array<string,string> */
    private function productInput(): array
    {
        $d = $this->postData();
        $result = [];
        foreach (['categorie_id','reference','nom','description','marque','unite','prix','quantite_en_stock','seuil_alerte_stock'] as $key) { $result[$key] = trim((string) ($d[$key] ?? '')); }
        return $result;
    }

    /** @return array<string,string> */
    private function emptyProduct(): array
    {
        return ['categorie_id' => '', 'reference' => '', 'nom' => '', 'description' => '', 'marque' => '', 'unite' => 'pièce', 'prix' => '0', 'quantite_en_stock' => '0', 'seuil_alerte_stock' => '0'];
    }

    /** @return array<string,string> */
    private function productRowInput(Collection $row): array
    {
        $out = []; foreach ($this->emptyProduct() as $key => $default) { $out[$key] = (string) ($row[$key] ?? $default); } return $out;
    }

    /**
     * @param array<string,string> $data
     * @return array<int,mixed>
     */
    private function productValues(array $data): array
    {
        return [$data['categorie_id'] === '' ? null : (int) $data['categorie_id'], $data['reference'], $data['nom'], $data['description'] ?: null, $data['marque'] ?: null, $data['unite'] ?: 'pièce', (int) $data['prix'], (int) $data['quantite_en_stock'], (int) $data['seuil_alerte_stock']];
    }

    /**
     * @param array<string,string> $data
     * @return array<string,string>
     */
    private function validateCategory(array $data, int $except = 0): array
    {
        $errors = [];
        if ($data['nom'] === '' || strlen($data['nom']) > 400) { $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).'; }
        elseif ($this->db->fetchRow('SELECT id FROM categories WHERE nom=? COLLATE NOCASE AND id<>? AND deleted_at IS NULL', [$data['nom'], $except])) { $errors['nom'] = 'Une catégorie porte déjà ce nom.'; }
        return $errors;
    }

    /**
     * @param array<string,string> $data
     * @return array<string,string>
     */
    private function validateProduct(array $data, int $except = 0): array
    {
        $errors = [];
        if ($data['reference'] === '' || strlen($data['reference']) > 320) { $errors['reference'] = 'La référence est obligatoire (80 caractères maximum).'; }
        elseif ($this->db->fetchRow('SELECT id FROM produits WHERE reference=? COLLATE NOCASE AND id<>?', [$data['reference'], $except])) { $errors['reference'] = 'Cette référence est déjà utilisée.'; }
        if ($data['nom'] === '' || strlen($data['nom']) > 600) { $errors['nom'] = 'Le nom est obligatoire (150 caractères maximum).'; }
        foreach (['prix' => 'Le prix doit être un entier positif ou nul.', 'quantite_en_stock' => 'La quantité doit être un entier positif ou nul.', 'seuil_alerte_stock' => 'Le seuil doit être un entier positif ou nul.'] as $field => $message) { if (!preg_match('/^\d+$/', $data[$field])) { $errors[$field] = $message; } }
        if ($data['categorie_id'] !== '' && (!ctype_digit($data['categorie_id']) || !$this->db->fetchRow('SELECT id FROM categories WHERE id=? AND deleted_at IS NULL', [(int) $data['categorie_id']]))) { $errors['categorie_id'] = 'Choisissez une catégorie existante.'; }
        return $errors;
    }

    private function findCategory(int $id): ?Collection { return $this->db->fetchRow('SELECT * FROM categories WHERE id=? AND deleted_at IS NULL', [$id]); }
    private function findProduct(int $id): ?Collection { return $this->db->fetchRow('SELECT * FROM produits WHERE id=? AND actif=1 AND deleted_at IS NULL', [$id]); }
    private function notFound(): void { $this->app->response()->status(404); $this->render('errors/404.php', 'Introuvable', []); }
    private function validPost(): bool { $d = $this->postData(); $sent = (string) ($d['csrf_token'] ?? ''); $known = $this->session->get('csrf_token'); return $this->app->request()->method === 'POST' && is_string($known) && $sent !== '' && hash_equals($known, $sent); }
    /** @return array<string,mixed> */ private function postData(): array { return $this->app->request()->data->getData(); }
    /** @return array<string,mixed> */ private function queryInput(): array { return $this->app->request()->query->getData(); }
    private function csrfToken(): string { $token = $this->session->get('csrf_token'); if (!is_string($token) || $token === '') { $token = bin2hex(random_bytes(32)); $this->session->set('csrf_token', $token); } return $token; }
    private function flash(string $message): void { $this->session->set('catalog_notice', $message); }
    private function notice(): string { $notice = $this->session->get('catalog_notice'); $this->session->set('catalog_notice', ''); return is_string($notice) ? $notice : ''; }

    /** @param array<string,mixed> $extra */
    private function render(string $view, string $title, array $extra): void
    {
        $user = $this->session->get('auth_user'); $user = is_array($user) ? $user : null;
        $role = strtolower((string) ($user['role'] ?? ''));
        if ($role === 'utilisateur') {
            $links = [['Accueil', ''], ['Catalogue', '#catalogue'], ['Mon profil', 'profil']];
        } else {
            $links = [['Accueil', ''], ['Clients', 'clients'], ['Produits', 'produits'], ['Commandes', 'commandes'], ['Dashboard', 'dashboard'], ['Catégories', 'categories'], ['Mon profil', 'profil']];
            if ($role === 'administrateur') { $links[] = ['Corbeille', 'corbeille']; $links[] = ['Utilisateurs', 'utilisateurs']; }
        }
        $nav = []; foreach ($links as $link) { $nav[] = ['label' => $link[0], 'url' => $this->config->baseUrl() . $link[1], 'active' => ($link[1] === 'produits' && strpos($view, 'product') !== false) || ($link[1] === 'categories' && strpos($view, 'categor') !== false)]; }
        $this->app->render($view, array_merge($extra, ['page_title' => $title, 'navigation' => $nav, 'user' => $user, 'csrf_token' => $this->csrfToken(), 'base_url' => $this->config->baseUrl(), 'csp_nonce' => (string) $this->app->get('csp_nonce')]));
    }
}
