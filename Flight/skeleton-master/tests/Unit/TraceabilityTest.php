<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CatalogController;
use App\Controller\ClientController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class TraceabilityRequest
{
    public string $method = 'POST';
    public Collection $data;
    public Collection $query;

    /** @param array<string,mixed> $data */
    public function __construct(array $data)
    {
        $this->data = new Collection($data);
        $this->query = new Collection();
    }
}

final class TraceabilityTest extends TestCase
{
    public function testCorbeilleJournaliseSuppressionRestaurationEtPurgeSansDonneesPersonnelles(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE journal_actions (id INTEGER PRIMARY KEY AUTOINCREMENT, utilisateur_id INTEGER, action TEXT NOT NULL, type_entite TEXT NOT NULL, entite_id INTEGER, details TEXT, date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery('CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, description TEXT, deleted_at TEXT)');
        $db->runQuery('CREATE TABLE produits (id INTEGER PRIMARY KEY, categorie_id INTEGER, reference TEXT, nom TEXT, actif INTEGER NOT NULL DEFAULT 1, deleted_at TEXT)');
        $db->runQuery('CREATE TABLE clients (id INTEGER PRIMARY KEY, prenom TEXT NOT NULL, nom TEXT NOT NULL, adresse_email TEXT, telephone TEXT, adresse TEXT, ville TEXT, date_creation TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT)');
        $db->runQuery('CREATE TABLE commandes (id INTEGER PRIMARY KEY, client_id INTEGER)');
        $db->runQuery('INSERT INTO categories (id,nom) VALUES (1,?)', ['CategoriePersonnelleMarker']);
        $db->runQuery('INSERT INTO produits (id,categorie_id,reference,nom) VALUES (2,1,?,?)', ['ReferencePersonnelleMarker', 'ProduitPersonnelleMarker']);
        $db->runQuery('INSERT INTO clients (id,prenom,nom,adresse_email) VALUES (3,?,?,?)', ['PrenomPersonnelleMarker', 'NomPersonnelleMarker', 'adresse-personnelle@example.test']);

        $request = new TraceabilityRequest([
            'csrf_token' => 'csrf-secret-marker',
            'form_token' => 'client-delete-marker',
        ]);
        $app = $this->mockEngine($request);
        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]);
        $session->set('csrf_token', 'csrf-secret-marker');
        $session->set('auth_user', ['id' => 42, 'role' => 'Administrateur']);
        $session->set('client_delete_token', 'client-delete-marker');
        $config = new Config(['app' => ['base_url' => '/', 'debug' => false]]);
        $catalog = new CatalogController($app, $db, $session, $config);
        $clients = new ClientController($app, $db, $session, $config);

        $catalog->deleteProduct(2);
        $catalog->deleteCategory(1);
        $clients->supprimer(3);

        $request->data = new Collection(['csrf_token' => 'csrf-secret-marker']);
        $catalog->restoreTrash('categories', 1);
        $catalog->restoreTrash('produits', 2);
        $catalog->restoreTrash('clients', 3);

        $catalog->deleteProduct(2);
        $catalog->purgeTrash('produits', 2);
        $catalog->deleteCategory(1);
        $catalog->purgeTrash('categories', 1);

        $session->set('client_delete_token', 'client-delete-again-marker');
        $request->data = new Collection([
            'csrf_token' => 'csrf-secret-marker',
            'form_token' => 'client-delete-again-marker',
        ]);
        $clients->supprimer(3);
        $catalog->purgeTrash('clients', 3);

        $events = $db->fetchAll('SELECT utilisateur_id,action,type_entite,entite_id,details,date_creation FROM journal_actions ORDER BY id');
        self::assertCount(12, $events, (string) json_encode(array_column($events, 'action')));
        self::assertSame([
            'product.deleted', 'category.deleted', 'client.deleted',
            'record.restored', 'record.restored', 'record.restored',
            'product.deleted', 'record.purged', 'category.deleted', 'record.purged',
            'client.deleted', 'record.purged',
        ], array_map(static function ($event): string { return (string) $event['action']; }, $events));

        $restoreEvents = array_values(array_filter($events, static function ($event): bool { return $event['action'] === 'record.restored'; }));
        self::assertSame(['categories', 'produits', 'clients'], array_map(static function ($event): string { return (string) $event['type_entite']; }, $restoreEvents));
        foreach ($events as $event) {
            self::assertSame(42, (int) $event['utilisateur_id']);
            self::assertGreaterThan(0, (int) $event['entite_id']);
            self::assertNotSame('', (string) $event['date_creation']);
        }

        $serialized = json_encode($events);
        self::assertIsString($serialized);
        foreach ([
            'CategoriePersonnelleMarker', 'ReferencePersonnelleMarker', 'ProduitPersonnelleMarker',
            'PrenomPersonnelleMarker', 'NomPersonnelleMarker', 'adresse-personnelle@example.test',
            'password-secret-marker', 'csrf-secret-marker', 'client-delete-marker', 'client-delete-again-marker',
        ] as $privateValue) {
            self::assertStringNotContainsString($privateValue, $serialized);
        }
    }

    private function mockEngine(TraceabilityRequest $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)->addMethods(['request', 'redirect'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('redirect')->willReturn(null);
        return $app;
    }
}
