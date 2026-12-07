<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\StoreController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class StoreControllerTest extends TestCase
{
    public function testGuestHomeShowsOnlyPublicNavigation(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'store/home.php',
                $this->callback(static function (array $data): bool {
                    $labels = array_column($data['navigation'], 'label');
                    return in_array('Connexion', $labels, true)
                        && in_array('Inscription', $labels, true)
                        && !in_array('Clients', $labels, true)
                        && count($data['quick_links']) === 2;
                })
            );

        $controller = $this->createController($app);
        $controller->index();
    }

    public function testManagerHomeShowsRoleSpecificLinks(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'store/home.php',
                $this->callback(static function (array $data): bool {
                    $labels = array_column($data['navigation'], 'label');
                    return in_array('Clients', $labels, true)
                        && in_array('Produits', $labels, true)
                        && in_array('Commandes', $labels, true)
                        && !in_array('Utilisateurs', $labels, true);
                })
            );

        $session = new Session(['test_mode' => true]);
        $session->set('auth_user', ['id' => 4, 'prenom' => 'Mamy', 'role' => 'Gestionnaire']);
        $controller = $this->createController($app, $session);
        $controller->index();
    }

    public function testMissingClientUsesCustomNotFoundPage(): void
    {
        $app = $this->createAppMock();
        $response = new Response();
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with('errors/404.php', $this->isType('array'));

        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE clients (id INTEGER PRIMARY KEY)');
        $controller = $this->createController($app, null, $db);
        $controller->client('999');

        $this->assertSame(404, $response->status());
    }

    public function testExistingClientHasDirectDetailPage(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'store/placeholder.php',
                $this->callback(static function (array $data): bool {
                    return $data['title'] === 'Fiche client'
                        && $data['active'] === 'clients';
                })
            );

        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE clients (id INTEGER PRIMARY KEY)');
        $db->runQuery('INSERT INTO clients (id) VALUES (?)', [7]);
        $controller = $this->createController($app, null, $db);
        $controller->client('7');
    }

    /** @return Engine&MockObject */
    private function createAppMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response'])
            ->getMock();
    }

    private function createController(
        Engine $app,
        ?Session $session = null,
        ?SimplePdo $db = null
    ): StoreController {
        return new StoreController(
            $app,
            $db ?? new SimplePdo('sqlite::memory:'),
            $session ?? new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/', 'env' => 'testing']])
        );
    }
}
