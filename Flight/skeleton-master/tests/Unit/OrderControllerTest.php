<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
    public function testCustomerListContainsOnlyOrdersCreatedByCurrentUser(): void
    {
        $session = $this->customerSession(11);
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('render')
            ->with('orders/index.php', $this->callback(static function (array $data): bool {
                return array_column($data['orders'], 'numero') === ['CMD-OWN']
                    && $data['total'] === 1
                    && $data['can_manage'] === false
                    && in_array('Mes commandes', array_column($data['navigation'], 'label'), true);
            }));

        $controller = $this->createController($app, $session, $this->ordersDatabase());
        $controller->index();
    }

    public function testCustomerCannotOpenAnotherUsersOrderByChangingId(): void
    {
        $app = $this->createAppMock();
        $response = new Response();
        $app->method('response')->willReturn($response);
        $app->expects($this->once())->method('render')->with('errors/404.php', $this->isType('array'));

        $controller = $this->createController($app, $this->customerSession(11), $this->ordersDatabase());
        $controller->show('22');

        $this->assertSame(404, $response->status());
    }

    public function testCustomerCanOpenOwnOrderAndTotalUsesStoredLinePrices(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('render')
            ->with('orders/show.php', $this->callback(static function (array $data): bool {
                return (int) $data['order']['id'] === 11
                    && $data['total'] === 36000
                    && count($data['lines']) === 1
                    && $data['can_manage'] === false;
            }));

        $controller = $this->createController($app, $this->customerSession(11), $this->ordersDatabase());
        $controller->show('11');
    }

    /** @return Engine&MockObject */
    private function createAppMock(): Engine
    {
        $query = new class {
            /** @return array<string,mixed> */
            public function getData(): array { return []; }
        };
        $request = (object) ['query' => $query];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'request', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('csp_nonce')->willReturn('test-nonce');

        return $app;
    }

    private function customerSession(int $id): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth_user', ['id' => $id, 'prenom' => 'Aina', 'role' => 'Utilisateur']);
        return $session;
    }

    private function createController(Engine $app, Session $session, SimplePdo $db): OrderController
    {
        return new OrderController($app, $db, $session, new Config(['app' => ['base_url' => '/']]));
    }

    private function ordersDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE clients (id INTEGER PRIMARY KEY, prenom TEXT, nom TEXT, adresse_email TEXT)');
        $db->runQuery('CREATE TABLE statuts_commande (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->runQuery('CREATE TABLE commandes (id INTEGER PRIMARY KEY, numero TEXT, client_id INTEGER, utilisateur_id INTEGER, statut_id INTEGER, date_commande TEXT, notes TEXT)');
        $db->runQuery('CREATE TABLE lignes_commande (id INTEGER PRIMARY KEY, commande_id INTEGER, produit_id INTEGER, reference_produit TEXT, nom_produit TEXT, quantite INTEGER, prix_unitaire INTEGER)');
        $db->runQuery("INSERT INTO clients (id,prenom,nom,adresse_email) VALUES (1,'Aina','Ranaivo','aina@example.test')");
        $db->runQuery("INSERT INTO statuts_commande (id,libelle) VALUES (1,'En attente')");
        $db->runQuery("INSERT INTO commandes (id,numero,client_id,utilisateur_id,statut_id,date_commande) VALUES (11,'CMD-OWN',1,11,1,'2026-12-10')");
        $db->runQuery("INSERT INTO commandes (id,numero,client_id,utilisateur_id,statut_id,date_commande) VALUES (22,'CMD-OTHER',1,22,1,'2026-12-10')");
        $db->runQuery("INSERT INTO lignes_commande (id,commande_id,produit_id,reference_produit,nom_produit,quantite,prix_unitaire) VALUES (1,11,8,'REF-8','Lampe LED',2,18000)");

        return $db;
    }
}
