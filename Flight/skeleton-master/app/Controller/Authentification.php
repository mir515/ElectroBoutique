<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;

/**
 * Routes d’authentification.
 * Les pages sont réservées ici ; le traitement des comptes sera développé
 * dans l’étape d’authentification prévue dans la todo.
 */
class Authentification
{
    /** @var Engine */
    private $app;

    /** @var Config */
    private $config;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Config $config)
    {
        $this->app = $app;
        $this->config = $config;
    }

    public function connexion(): void
    {
        $this->renderPage('Connexion', 'connexion', 'Le formulaire de connexion sera développé dans l’étape Authentification.');
    }

    public function inscription(): void
    {
        $this->renderPage('Inscription', 'inscription', 'Le formulaire d’inscription sera développé dans l’étape Authentification.');
    }

    public function deconnexion(): void
    {
        $this->renderPage('Déconnexion', '', 'La déconnexion sera développée dans l’étape Authentification.');
    }

    private function renderPage(string $title, string $active, string $message): void
    {
        $navigation = [
            [
                'label' => 'Accueil',
                'url' => $this->config->baseUrl(),
                'active' => false,
            ],
            [
                'label' => 'Connexion',
                'url' => $this->config->baseUrl() . 'connexion',
                'active' => $active === 'connexion',
            ],
            [
                'label' => 'Inscription',
                'url' => $this->config->baseUrl() . 'inscription',
                'active' => $active === 'inscription',
            ],
        ];

        $this->app->render('store/placeholder.php', [
            'title' => $title,
            'active' => $active,
            'message' => $message,
            'navigation' => $navigation,
            'user' => null,
            'csrf_token' => '',
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }
}
