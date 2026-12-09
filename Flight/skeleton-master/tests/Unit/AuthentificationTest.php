<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\Authentification;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthentificationTest extends TestCase
{
    public function testRegistrationCreatesAnActiveSessionAndOpensProfile(): void
    {
        $db = $this->database();
        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', 'csrf-token');
        $app = $this->appMock([
            'csrf_token' => 'csrf-token',
            'prenom' => 'Aina',
            'nom' => 'Ranaivo',
            'adresse_email' => 'aina@example.test',
            'mot_de_passe' => 'MotDePasse-Solide-2026',
            'mot_de_passe_confirmation' => 'MotDePasse-Solide-2026',
        ]);
        $app->expects($this->once())->method('redirect')->with('/');

        (new Authentification($app, new Config(['app' => ['base_url' => '/']]), $db, $session))->inscription();

        $account = $session->get('auth_user');
        $this->assertIsArray($account);
        $this->assertSame('Utilisateur', $account['role']);
        $this->assertSame('aina@example.test', $account['adresse_email']);
        $countRow = $db->fetchRow('SELECT COUNT(*) AS total FROM utilisateurs');
        $this->assertNotNull($countRow);
        $this->assertSame(1, (int) $countRow['total']);
        $passwordRow = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs');
        $this->assertNotNull($passwordRow);
        $hash = (string) $passwordRow['mot_de_passe_hash'];
        $this->assertTrue(password_verify('MotDePasse-Solide-2026', $hash));
    }

    public function testExistingAccountCanLogInWithoutEmailConfirmation(): void
    {
        $db = $this->database();
        $hash = password_hash('MotDePasse-Solide-2026', PASSWORD_DEFAULT);
        $db->runQuery('INSERT INTO utilisateurs (role_id, prenom, nom, adresse_email, mot_de_passe_hash) VALUES (1, ?, ?, ?, ?)', ['Aina', 'Ranaivo', 'aina@example.test', $hash]);
        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', 'csrf-token');
        $app = $this->appMock([
            'csrf_token' => 'csrf-token',
            'adresse_email' => 'aina@example.test',
            'mot_de_passe' => 'MotDePasse-Solide-2026',
            'return_to' => 'https://example.org/external',
        ]);
        $app->expects($this->once())->method('redirect')->with('/');

        (new Authentification($app, new Config(['app' => ['base_url' => '/']]), $db, $session))->connexion();

        $this->assertSame(1, $session->get('auth_user')['id']);
        $this->assertSame('Utilisateur', $session->get('auth_user')['role']);
    }

    public function testDemoAdministratorCanLogInWithAdminIdentifier(): void
    {
        $db = $this->database();
        $db->runQuery(
            'INSERT INTO utilisateurs (role_id, prenom, nom, adresse_email, mot_de_passe_hash) VALUES (2, ?, ?, ?, ?)',
            ['Admin', 'ElectroBoutique', 'admin@electroboutique.local', password_hash('admin', PASSWORD_DEFAULT)]
        );
        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', 'csrf-token');
        $app = $this->appMock(['csrf_token' => 'csrf-token', 'identifiant' => 'admin', 'mot_de_passe' => 'admin']);
        $app->expects($this->once())->method('redirect')->with('/dashboard');

        (new Authentification($app, new Config(['app' => ['base_url' => '/']]), $db, $session))->connexion();

        $this->assertSame('Administrateur', $session->get('auth_user')['role']);
        $this->assertSame('admin@electroboutique.local', $session->get('auth_user')['adresse_email']);
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER NOT NULL, prenom TEXT NOT NULL, nom TEXT NOT NULL, adresse_email TEXT NOT NULL UNIQUE, mot_de_passe_hash TEXT NOT NULL, actif INTEGER NOT NULL DEFAULT 1, date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery("INSERT INTO roles (id, libelle) VALUES (1, 'Utilisateur')");
        $db->runQuery("INSERT INTO roles (id, libelle) VALUES (2, 'Administrateur')");
        $db->runQuery('CREATE TABLE tentatives_connexion (cle TEXT PRIMARY KEY, nombre INTEGER, fenetre_debut INTEGER, bloque_jusqua INTEGER)');
        return $db;
    }

    /** @param array<string,string> $postData
     *  @return Engine&MockObject
     */
    private function appMock(array $postData): Engine
    {
        $form = new class($postData) {
            /** @param array<string,string> $data */
            public function __construct(private array $data) {}
            /** @return array<string,string> */
            public function getData(): array { return $this->data; }
        };
        $request = (object) ['method' => 'POST', 'data' => $form, 'ip' => '127.0.0.1'];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'response', 'redirect', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }
}
