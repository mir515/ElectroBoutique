<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthentificationMiddleware;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthentificationMiddlewareTest extends TestCase
{
    public function testVerifiedAccountCanContinueToPrivateRoute(): void
    {
        $db = $this->database(1);
        $session = $this->authenticatedSession();
        $app = $this->appMock();
        $app->expects($this->never())->method('redirect');

        $middleware = new AuthentificationMiddleware($app, $db, $session, new Config(['app' => ['base_url' => '/']]));

        $this->assertTrue($middleware->before([]));
    }

    public function testUnverifiedAccountIsRedirectedAndSessionIsInvalidated(): void
    {
        $db = $this->database(0);
        $session = $this->authenticatedSession();
        $app = $this->appMock();
        $app->expects($this->once())->method('redirect')->with('/connexion?verification=requise');

        $middleware = new AuthentificationMiddleware($app, $db, $session, new Config(['app' => ['base_url' => '/']]));

        $this->assertFalse($middleware->before([]));
        $this->assertNull($session->get('auth_user'));
    }

    public function testVisitorCannotContinueToPrivateRoute(): void
    {
        $db = $this->database(1);
        $session = new Session(['test_mode' => true]);
        $app = $this->appMock();
        $app->expects($this->once())->method('redirect')->with('/connexion?expiree=1&retour=%2Fclients');

        $middleware = new AuthentificationMiddleware($app, $db, $session, new Config(['app' => ['base_url' => '/']]));

        $this->assertFalse($middleware->before([]));
    }

    private function database(int $verified): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, role_id INTEGER, prenom TEXT, nom TEXT, adresse_email TEXT, actif INTEGER)');
        $db->runQuery('CREATE TABLE verifications_email (id INTEGER PRIMARY KEY, utilisateur_id INTEGER, adresse_email TEXT, verifie_le TEXT)');
        $db->runQuery("INSERT INTO roles (id, libelle) VALUES (1, 'Utilisateur')");
        $db->runQuery('INSERT INTO utilisateurs (id, role_id, prenom, nom, adresse_email, actif) VALUES (7, 1, ?, ?, ?, 1)', ['Aina', 'Test', 'aina@example.test']);
        $verifiedAt = $verified === 1 ? gmdate('Y-m-d H:i:s') : null;
        $db->runQuery('INSERT INTO verifications_email (id, utilisateur_id, adresse_email, verifie_le) VALUES (1, 7, ?, ?)', ['aina@example.test', $verifiedAt]);
        return $db;
    }

    private function authenticatedSession(): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth_user', ['id' => 7, 'prenom' => 'Aina', 'role' => 'Utilisateur']);
        $session->set('auth_last_activity', time());
        return $session;
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function appMock(): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['url' => '/clients']);
        return $app;
    }
}
