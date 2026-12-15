<?php

/** @var \flight\net\Router $router */
use App\Controller\Authentification;
use App\Controller\ClientController;
use App\Controller\CatalogController;
use App\Controller\StoreController;
use App\Controller\OrderController;
use App\Controller\DashboardController;
use App\Controller\ProfileController;
use App\Controller\EmailVerificationController;
use App\Controller\AdminJournalController;
use App\Controller\CommandeControllerV1;
use App\Controller\CommandeControllerV2;
use App\Middleware\AdministrateurMiddleware;
use App\Middleware\AuthentificationMiddleware;
use App\Middleware\DeprecationMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router): void {
    $router->get('/', [StoreController::class, 'index']);
    $router->get('/connexion', [Authentification::class, 'connexion']);
    $router->post('/connexion', [Authentification::class, 'connexion']);
    $router->get('/inscription', [Authentification::class, 'inscription']);
    $router->post('/inscription', [Authentification::class, 'inscription']);
    $router->get('/mot-de-passe-oublie', [Authentification::class, 'demanderReinitialisation']);
    $router->post('/mot-de-passe-oublie', [Authentification::class, 'demanderReinitialisation']);
    $router->get('/reinitialiser-mot-de-passe', [Authentification::class, 'reinitialiserMotDePasse']);
    $router->post('/reinitialiser-mot-de-passe', [Authentification::class, 'reinitialiserMotDePasse']);
    $router->get('/verifier-adresse', [EmailVerificationController::class, 'confirm']);
    $router->post('/verifier-adresse', [EmailVerificationController::class, 'confirm']);
    $router->post('/deconnexion', [Authentification::class, 'deconnexion']);

    $router->group('/api/v1', function (Router $router): void {
        $router->get('/commandes', [CommandeControllerV1::class, 'lister']);
        $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
        $router->get('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
        $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
        $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
    }, [DeprecationMiddleware::class]);

    $router->group('/api/v2', function (Router $router): void {
        $router->get('/commandes', [CommandeControllerV2::class, 'lister']);
    });

    $router->group('', function (Router $router): void {
        $router->get('/produits/@id:[0-9]+', [CatalogController::class, 'product']);
        $router->get('/commandes', [OrderController::class, 'index']);
        $router->get('/commandes/@id:[0-9]+', [OrderController::class, 'show']);
        $router->get('/profil', [ProfileController::class, 'show']);
        $router->post('/profil', [ProfileController::class, 'update']);
        $router->post('/profil/preferences', [ProfileController::class, 'updatePreferences']);
        $router->post('/profil/renvoyer-verification', [ProfileController::class, 'resendVerification']);
        $router->post('/profil/mot-de-passe', [ProfileController::class, 'changePassword']);
    }, [AuthentificationMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/nouveau', [ClientController::class, 'nouveau']);
        $router->post('/clients/nouveau', [ClientController::class, 'creer']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'afficher']);
        $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'modifier']);
        $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'mettreAJour']);
        $router->get('/produits', [CatalogController::class, 'products']);
        $router->get('/commandes/nouvelle', [OrderController::class, 'newOrder']);
        $router->post('/commandes/nouvelle', [OrderController::class, 'createOrder']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'confirmerSuppression']);
        $router->post('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'supprimer']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/commandes/@id:[0-9]+/modifier', [OrderController::class, 'editOrder']);
        $router->post('/commandes/@id:[0-9]+/modifier', [OrderController::class, 'updateOrder']);
        $router->post('/commandes/@id:[0-9]+/statut', [OrderController::class, 'changeStatus']);
        $router->get('/commandes/@id:[0-9]+/annuler', [OrderController::class, 'confirmCancel']);
        $router->post('/commandes/@id:[0-9]+/annuler', [OrderController::class, 'cancel']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/produits/nouveau', [CatalogController::class, 'newProduct']);
        $router->post('/produits/nouveau', [CatalogController::class, 'createProduct']);
        $router->get('/produits/@id:[0-9]+/modifier', [CatalogController::class, 'editProduct']);
        $router->post('/produits/@id:[0-9]+/modifier', [CatalogController::class, 'updateProduct']);
        $router->post('/produits/@id:[0-9]+/supprimer', [CatalogController::class, 'deleteProduct']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/categories', [CatalogController::class, 'categories']);
        $router->get('/categories/nouvelle', [CatalogController::class, 'newCategory']);
        $router->post('/categories/nouvelle', [CatalogController::class, 'createCategory']);
        $router->get('/categories/@id:[0-9]+', [CatalogController::class, 'category']);
        $router->get('/categories/@id:[0-9]+/modifier', [CatalogController::class, 'editCategory']);
        $router->post('/categories/@id:[0-9]+/modifier', [CatalogController::class, 'updateCategory']);
        $router->post('/categories/@id:[0-9]+/supprimer', [CatalogController::class, 'deleteCategory']);
        $router->get('/dashboard', [DashboardController::class, 'index']);
    }, [AuthentificationMiddleware::class, GestionnaireMiddleware::class]);

    $router->group('', function (Router $router): void {
        $router->get('/corbeille', [CatalogController::class, 'trash']);
        $router->post('/corbeille/@type:(clients|categories|produits)/@id:[0-9]+/restaurer', [CatalogController::class, 'restoreTrash']);
        $router->post('/corbeille/@type:(clients|categories|produits)/@id:[0-9]+/supprimer-definitivement', [CatalogController::class, 'purgeTrash']);
        $router->get('/utilisateurs', [Authentification::class, 'utilisateurs']);
        $router->get('/utilisateurs/@id:[0-9]+', [Authentification::class, 'utilisateur']);
        $router->post('/utilisateurs', [Authentification::class, 'utilisateurs']);
    }, [AuthentificationMiddleware::class, AdministrateurMiddleware::class]);

    $router->group('/admin', function (Router $router): void {
        $router->get('/journal', [AdminJournalController::class, 'index']);
    }, [AuthentificationMiddleware::class, AdministrateurMiddleware::class]);

    $router->map('* /api/*', [CommandeControllerV1::class, 'routeIntrouvable']);
    $router->get('*', [StoreController::class, 'notFound']);
}, [SecurityHeadersMiddleware::class]);
