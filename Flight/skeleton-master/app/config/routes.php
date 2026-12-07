<?php

/** @var \flight\net\Router $router */
use App\Controller\Authentification;
use App\Controller\StoreController;
use App\Middleware\AdministrateurMiddleware;
use App\Middleware\AuthentificationMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router): void {
    $router->get('/', [StoreController::class, 'index']);
    $router->get('/connexion', [Authentification::class, 'connexion']);
    $router->post('/connexion', [Authentification::class, 'connexion']);
    $router->get('/inscription', [Authentification::class, 'inscription']);
    $router->post('/inscription', [Authentification::class, 'inscription']);
    $router->post('/deconnexion', [Authentification::class, 'deconnexion']);

    $router->group('', function (Router $router): void {
        $router->get('/clients', [StoreController::class, 'clients']);
        $router->get('/clients/@id:[0-9]+', [StoreController::class, 'client']);
        $router->get('/produits', [StoreController::class, 'products']);
        $router->get('/produits/@id:[0-9]+', [StoreController::class, 'product']);
        $router->get('/commandes', [StoreController::class, 'orders']);
        $router->get('/commandes/@id:[0-9]+', [StoreController::class, 'order']);
        $router->get('/profil', [StoreController::class, 'profile']);
    }, [AuthentificationMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/categories', [StoreController::class, 'categories']);
        $router->get('/dashboard', [StoreController::class, 'dashboard']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/utilisateurs', [Authentification::class, 'utilisateurs']);
        $router->get('/utilisateurs/@id:[0-9]+', [Authentification::class, 'utilisateur']);
        $router->post('/utilisateurs', [Authentification::class, 'utilisateurs']);
    }, [AuthentificationMiddleware::class, AdministrateurMiddleware::class]);

    $router->get('*', [StoreController::class, 'notFound']);
}, [SecurityHeadersMiddleware::class]);
