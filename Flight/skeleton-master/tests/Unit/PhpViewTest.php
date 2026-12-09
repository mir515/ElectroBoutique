<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use PHPUnit\Framework\TestCase;

class PhpViewTest extends TestCase
{
    private function createViewEngine(): Engine
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $app->set('flight.views.restrict_to_path', true);

        return $app;
    }

    public function testHomeUsesNativePhpViewAndEscapesUserData(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('store/home.php', [
            'navigation' => [],
            'user' => ['id' => 1, 'prenom' => '<script>alert(1)</script>', 'role' => 'Gestionnaire'],
            'csrf_token' => 'token',
            'base_url' => '/',
            'csp_nonce' => 'nonce',
            'quick_links' => [],
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('ElectroBoutique', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testProductFormPreservesValuesAndEscapesValidationErrors(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('store/product-form.php', [
            'navigation' => [],
            'base_url' => '/',
            'csp_nonce' => 'nonce',
            'csrf_token' => 'csrf',
            'page_title' => 'Modifier le produit',
            'message' => '',
            'values' => [
                'reference' => 'REF-ERR', 'nom' => '<produit>', 'marque' => '', 'unite' => '',
                'prix' => '0', 'quantite_en_stock' => '4', 'seuil_alerte_stock' => '2',
                'categorie_id' => '3', 'description' => 'Saisie conservée',
            ],
            'errors' => ['reference' => '<référence déjà utilisée>'],
            'categories' => [['id' => 3, 'nom' => 'Câbles']],
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('value="REF-ERR"', $html);
        $this->assertStringContainsString('value="&lt;produit&gt;"', $html);
        $this->assertStringContainsString('Saisie conservée', $html);
        $this->assertStringContainsString('&lt;référence déjà utilisée&gt;', $html);
        $this->assertStringNotContainsString('<référence déjà utilisée>', $html);
    }

    public function testOrderFormPreservesSubmittedLinesNotesAndErrors(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('orders/form.php', [
            'navigation' => [], 'base_url' => '/', 'csp_nonce' => 'nonce',
            'csrf_token' => 'csrf', 'form_token' => 'form', 'message' => '',
            'values' => ['client_id' => '5', 'notes' => '<note gardée>', 'lines' => [
                ['product_id' => '8', 'quantity' => '7'],
            ]],
            'errors' => ['line_0' => 'Stock insuffisant'],
            'clients' => [['id' => 5, 'nom' => 'Nom', 'prenom' => 'Prénom']],
            'products' => [['id' => 8, 'prix' => 120, 'quantite_en_stock' => 3, 'nom' => 'Produit', 'reference' => 'P-8']],
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('value="7"', $html);
        $this->assertStringContainsString('selected', $html);
        $this->assertStringContainsString('&lt;note gardée&gt;', $html);
        $this->assertStringContainsString('Stock insuffisant', $html);
        $this->assertStringNotContainsString('<note gardée>', $html);
    }

    public function testProfileFormPreservesPersonalValuesButDoesNotEchoPasswords(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('profile/show.php', [
            'navigation' => [], 'base_url' => '/', 'csp_nonce' => 'nonce',
            'csrf_token' => 'csrf', 'user' => ['id' => 1],
            'account' => ['role' => 'Utilisateur', 'date_creation' => '2026-01-01'],
            'values' => ['prenom' => '<Prénom>', 'nom' => 'Nom saisi', 'adresse_email' => 'nouveau@example.test'],
            'profile_errors' => ['adresse_email' => 'Adresse déjà utilisée'], 'profile_notice' => '',
            'password_errors' => ['ancien_mot_de_passe' => 'Mot de passe incorrect'], 'password_notice' => '',
            'profile_form_token' => 'profile-token', 'password_form_token' => 'password-token',
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('value="&lt;Prénom&gt;"', $html);
        $this->assertStringContainsString('value="Nom saisi"', $html);
        $this->assertStringContainsString('value="nouveau@example.test"', $html);
        $this->assertStringContainsString('Adresse déjà utilisée', $html);
        $this->assertStringContainsString('type="password"', $html);
        $this->assertStringNotContainsString('value="Mot de passe', $html);
    }

    public function testPublicStorefrontRendersProductsAndAuthenticationNavigation(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('store/home.php', [
            'base_url' => '/', 'csrf_token' => 'csrf-token', 'user' => null,
            'navigation' => [
                ['label' => 'Connexion', 'url' => '/connexion', 'active' => false],
                ['label' => 'Inscription', 'url' => '/inscription', 'active' => false],
            ],
            'products' => [[
                'id' => 4, 'nom' => 'Ampoule <LED>', 'description' => 'Éclairage doux',
                'marque' => 'Lumina', 'prix' => 8500, 'quantite_en_stock' => 3,
                'categorie_nom' => 'Éclairage',
            ]],
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('Nos produits', $html);
        $this->assertStringContainsString('Connexion', $html);
        $this->assertStringContainsString('Inscription', $html);
        $this->assertStringContainsString('class="product-card-link" href="/produits/4"', $html);
        $this->assertStringContainsString('Ampoule &lt;LED&gt;', $html);
        $this->assertStringNotContainsString('Ampoule <LED>', $html);
    }

    public function testCustomerProductPageDoesNotShowBackOfficeControls(): void
    {
        $app = $this->createViewEngine();

        ob_start();
        $app->render('store/product.php', [
            'base_url' => '/', 'csrf_token' => 'csrf-token', 'return_url' => '/produits',
            'user' => ['id' => 4, 'prenom' => 'Aina', 'role' => 'Utilisateur'],
            'navigation' => [['label' => 'Catalogue', 'url' => '/#catalogue', 'active' => false]],
            'product' => [
                'id' => 4, 'nom' => 'Ampoule LED', 'description' => 'Éclairage doux',
                'marque' => 'Lumina', 'prix' => 8500, 'quantite_en_stock' => 3,
                'categorie_nom' => 'Éclairage', 'reference' => 'LED-09W', 'seuil_alerte_stock' => 5,
            ],
        ]);
        $html = ob_get_clean();

        $this->assertIsString($html);
        $this->assertStringContainsString('Disponibilité', $html);
        $this->assertStringContainsString('Retour au catalogue', $html);
        $this->assertStringNotContainsString('Référence', $html);
        $this->assertStringNotContainsString('Modifier le produit', $html);
        $this->assertStringNotContainsString('Supprimer le produit', $html);
    }

}
