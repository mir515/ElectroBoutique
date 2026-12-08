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
    public function testActiveAccountCanContinueToPrivateRoute(): void
    {
        $db = $this->database();
        $session = $this->authenticatedSession();
        $app = $this->appMock();
        $app->expects($this->never())->method('redirect');

        $middleware = new AuthentificationMiddleware($app, $db, $session, new Config(['app' => ['base_url' => '/']]));

        $this->assertTrue($middleware->before([]));
    }

    public function testVisitorCannotContinueToPrivateRoute(): void
    {
        $db = $this->database();
        $session = new Session(['test_mode' => true]);
        $app = $this->appMock();
        $app->expects($this->once())->method('redirect')->with('/connexion?expiree=1&retour=%2Fclients');

        $middleware = new AuthentificationMiddleware($app, $db, $session, new Config(['app' => ['base_url' => '/']]));

        $this->assertFalse($middleware->before([]));
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, role_id INTEGER, prenom TEXT, nom TEXT, adresse_email TEXT, actif INTEGER)');
        $db->runQuery("INSERT INTO roles (id, libelle) VALUES (1, 'Utilisateur')");
        $db->runQuery('INSERT INTO utilisateurs (id, role_id, prenom, nom, adresse_email, actif) VALUES (7, 1, ?, ?, ?, 1)', ['Aina', 'Test', 'aina@example.test']);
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
    private function appMock(string $url = '/clients'): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['url' => $url, 'method' => 'GET']);
        return $app;
    }
}
