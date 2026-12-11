<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\Authentification;
use App\Middleware\AuthentificationMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Utils\Config;
use flight\net\Router;
use PHPUnit\Framework\TestCase;

class StoreRoutesTest extends TestCase
{
    public function testStoreScreensHaveDirectGetRoutesAndFallback(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $routes = $router->getRoutes();
        $urls = [
            '/',
            '/connexion',
            '/inscription',
            '/clients',
            '/clients/12',
            '/categories',
            '/produits',
            '/produits/12',
            '/commandes',
            '/commandes/12',
            '/tableau-de-bord',
            '/profil',
            '/utilisateurs',
        ];

        foreach ($urls as $url) {
            $matched = false;
            foreach ($routes as $route) {
                if (in_array('GET', $route->methods, true) && $route->matchUrl($url)) {
                    $matched = true;
                    break;
                }
            }
            $this->assertTrue($matched, 'Missing direct GET route for ' . $url);
        }

        $fallback = end($routes);
        $this->assertNotFalse($fallback);
        $this->assertTrue($fallback->matchUrl('/adresse-inconnue'));
    }

    public function testLogoutUsesPostInsteadOfGet(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $logout = null;
        foreach ($router->getRoutes() as $route) {
            if ($route->matchUrl('/deconnexion')) {
                $logout = $route;
                break;
            }
        }

        $this->assertNotNull($logout);
        $this->assertContains('POST', $logout->methods);
        $this->assertNotContains('GET', $logout->methods);
    }

    public function testAuthenticationPagesAreHandledByAuthentificationController(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $expected = [
            '/connexion' => [Authentification::class, 'connexion'],
            '/inscription' => [Authentification::class, 'inscription'],
            '/deconnexion' => [Authentification::class, 'deconnexion'],
        ];

        foreach ($expected as $url => $callback) {
            $matchedCallback = null;
            foreach ($router->getRoutes() as $route) {
                if ($route->matchUrl($url)) {
                    $matchedCallback = $route->callback;
                    break;
                }
            }
            $this->assertSame($callback, $matchedCallback);
        }
    }

    public function testProductDetailsRequireLoginButBackOfficeListsRequireManagerRole(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $productDetail = null;
        $productList = null;
        foreach ($router->getRoutes() as $route) {
            if ($route->pattern === '/produits/@id:[0-9]+' && in_array('GET', $route->methods, true)) { $productDetail = $route; }
            if ($route->pattern === '/produits' && in_array('GET', $route->methods, true)) { $productList = $route; }
        }

        $this->assertNotNull($productDetail);
        $this->assertContains(AuthentificationMiddleware::class, $productDetail->middleware);
        $this->assertNotContains(GestionnaireMiddleware::class, $productDetail->middleware);
        $this->assertNotNull($productList);
        $this->assertContains(AuthentificationMiddleware::class, $productList->middleware);
        $this->assertContains(GestionnaireMiddleware::class, $productList->middleware);
    }

    public function testCustomersMayReadOrdersButOrderManagementRemainsManagerOnly(): void
    {
        $router = new Router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        require dirname(__DIR__, 2) . '/app/config/routes.php';

        $routes = $router->getRoutes();
        $findRoute = static function (string $pattern, string $method) use ($routes) {
            foreach ($routes as $route) {
                if ($route->pattern === $pattern && in_array($method, $route->methods, true)) { return $route; }
            }
            return null;
        };

        foreach ([['/commandes', 'GET'], ['/commandes/@id:[0-9]+', 'GET']] as [$pattern, $method]) {
            $route = $findRoute($pattern, $method);
            $this->assertNotNull($route);
            $this->assertContains(AuthentificationMiddleware::class, $route->middleware);
            $this->assertNotContains(GestionnaireMiddleware::class, $route->middleware);
        }

        foreach ([['/commandes/nouvelle', 'POST'], ['/commandes/@id:[0-9]+/statut', 'POST'], ['/commandes/@id:[0-9]+/annuler', 'POST']] as [$pattern, $method]) {
            $route = $findRoute($pattern, $method);
            $this->assertNotNull($route);
            $this->assertContains(GestionnaireMiddleware::class, $route->middleware);
        }
    }
}
