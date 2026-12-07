<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use PHPUnit\Framework\TestCase;

class PhpViewTest extends TestCase
{
    public function testHomeUsesNativePhpViewAndEscapesUserData(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $app->set('flight.views.restrict_to_path', true);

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
}
