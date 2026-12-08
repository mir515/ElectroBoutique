<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\Authentification;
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
            '/verifier-email',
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
            '/verifier-email' => [Authentification::class, 'verifierEmail'],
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
}
