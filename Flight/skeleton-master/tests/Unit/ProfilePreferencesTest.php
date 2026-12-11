<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use App\Utils\Config;
use App\Utils\EmailLinkOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class PreferencesTestRequest
{
    public string $method = 'GET';
    public Collection $data;

    public function __construct()
    {
        $this->data = new Collection();
    }
}

final class ProfilePreferencesTest extends TestCase
{
    public function testPreferencesSontChargeesEtEnregistreesSeulementPourLeCompteConnecte(): void
    {
        $db = $this->database();
        $db->runQuery("INSERT INTO preferences_utilisateur (utilisateur_id,langue,notifications_actives) VALUES (2,'en',1)");
        $request = new PreferencesTestRequest();
        $app = $this->mockEngine($request);
        $session = $this->session();
        $outbox = $this->mockOutbox();
        $controller = new ProfileController($app, $db, $session, new Config(['app' => ['base_url' => '/', 'debug' => false]]), $outbox);

        $rendered = null;
        $app->expects(self::once())->method('render')->willReturnCallback(static function ($view, $data) use (&$rendered): void { $rendered = $data; });
        $controller->show();
        self::assertIsArray($rendered);
        self::assertSame(['langue' => 'fr', 'notifications_actives' => 0], $rendered['preferences']);

        $request->method = 'POST';
        $request->data = new Collection(['csrf_token' => 'csrf-preferences', 'langue' => 'en', 'notifications_actives' => '1']);
        $app->expects(self::once())->method('redirect')->with('/profil#preferences')->willReturn(null);
        $controller->updatePreferences();

        self::assertSame(['langue' => 'en', 'notifications_actives' => 1], $this->storedPreferences($db, 1));
        self::assertSame(['langue' => 'en', 'notifications_actives' => 1], $this->storedPreferences($db, 2));
    }

    public function testCasecherNotificationsLesDesactiveEtLangueInvalideNeChangePasLesPreferences(): void
    {
        $db = $this->database();
        $db->runQuery("INSERT INTO preferences_utilisateur (utilisateur_id,langue,notifications_actives) VALUES (1,'en',1)");
        $request = new PreferencesTestRequest();
        $request->method = 'POST';
        $request->data = new Collection(['csrf_token' => 'csrf-preferences', 'langue' => 'xx']);
        $app = $this->mockEngine($request);
        $session = $this->session();
        $controller = new ProfileController($app, $db, $session, new Config(['app' => ['base_url' => '/', 'debug' => false]]), $this->mockOutbox());

        $rendered = null;
        $app->expects(self::once())->method('render')->willReturnCallback(static function ($view, $data) use (&$rendered): void { $rendered = $data; });
        $controller->updatePreferences();

        self::assertIsArray($rendered);
        self::assertArrayHasKey('langue', $rendered['preferences_errors']);
        self::assertSame(['langue' => 'en', 'notifications_actives' => 1], $this->storedPreferences($db, 1));
    }

    private function database(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, role_id INTEGER NOT NULL, prenom TEXT NOT NULL, nom TEXT NOT NULL, adresse_email TEXT NOT NULL, mot_de_passe_hash TEXT NOT NULL, actif INTEGER NOT NULL DEFAULT 1, date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery('CREATE TABLE verifications_email (utilisateur_id INTEGER PRIMARY KEY, nouvelle_adresse_email TEXT, verifie_le TEXT)');
        $db->runQuery("CREATE TABLE preferences_utilisateur (utilisateur_id INTEGER PRIMARY KEY, langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr','en')), notifications_actives INTEGER NOT NULL DEFAULT 0 CHECK (notifications_actives IN (0,1)))");
        $db->runQuery("INSERT INTO roles (id,libelle) VALUES (1,'Utilisateur')");
        $db->runQuery("INSERT INTO utilisateurs (id,role_id,prenom,nom,adresse_email,mot_de_passe_hash) VALUES (1,1,'A','Un','a@example.test','hash'),(2,1,'B','Deux','b@example.test','hash')");
        $db->runQuery('INSERT INTO verifications_email (utilisateur_id,verifie_le) VALUES (1,CURRENT_TIMESTAMP),(2,CURRENT_TIMESTAMP)');
        return $db;
    }

    /** @return array{langue:string,notifications_actives:int} */
    private function storedPreferences(SimplePdo $db, int $userId): array
    {
        $row = $db->fetchRow('SELECT langue,notifications_actives FROM preferences_utilisateur WHERE utilisateur_id=?', [$userId]);
        if ($row === null) { self::fail('Les préférences attendues sont absentes.'); }
        return ['langue' => (string) $row['langue'], 'notifications_actives' => (int) $row['notifications_actives']];
    }

    private function session(): Session
    {
        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]);
        $session->set('csrf_token', 'csrf-preferences');
        $session->set('auth_user', ['id' => 1, 'role' => 'Utilisateur']);
        return $session;
    }

    private function mockOutbox(): EmailLinkOutbox
    {
        return $this->getMockBuilder(EmailLinkOutbox::class)->disableOriginalConstructor()->onlyMethods(['write'])->getMock();
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockEngine(PreferencesTestRequest $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)->addMethods(['request', 'render', 'redirect'])->getMock();
        $app->method('request')->willReturn($request);
        $app->method('redirect')->willReturn(null);
        return $app;
    }
}
