<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\StoreController;
use App\Controller\Authentification;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [StoreController::class, 'index']);

    $router->get('/connexion', [Authentification::class, 'connexion']);
    $router->get('/inscription', [Authentification::class, 'inscription']);
    $router->post('/deconnexion', [Authentification::class, 'deconnexion']);

    $router->get('/clients', [StoreController::class, 'clients']);
    $router->get('/clients/@id:[0-9]+', [StoreController::class, 'client']);

    $router->get('/categories', [StoreController::class, 'categories']);

    $router->get('/produits', [StoreController::class, 'products']);
    $router->get('/produits/@id:[0-9]+', [StoreController::class, 'product']);

    $router->get('/commandes', [StoreController::class, 'orders']);
    $router->get('/commandes/@id:[0-9]+', [StoreController::class, 'order']);

    $router->get('/tableau-de-bord', [StoreController::class, 'dashboard']);
    $router->get('/profil', [StoreController::class, 'profile']);
    $router->get('/utilisateurs', [StoreController::class, 'users']);

    // Keep this catch-all last so known routes and their parameters match first.
    $router->get('*', [StoreController::class, 'notFound']);
}, [SecurityHeadersMiddleware::class]);
