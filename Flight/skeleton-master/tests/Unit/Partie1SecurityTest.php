<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\Authentification;
use App\Controller\EmailVerificationController;
use App\Middleware\AdministrateurMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Utils\AuditLogger;
use App\Utils\Config;
use App\Utils\EmailLinkOutbox;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use flight\net\Router;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class SecurityTestRequest
{
    public string $method = 'GET';
    public string $ip = '192.0.2.40';
    public Collection $data;
    public Collection $query;

    public function __construct()
    {
        $this->data = new Collection(); $this->query = new Collection();
    }
}

final class Partie1SecurityTest extends TestCase
{
    public function testNonAdministrateurEstRefuseEtUtilisateurNePeutPasGererLesStatuts(): void
    {
        $config = new Config(['app' => ['base_url' => '/']]);
        $response = $this->createMock(Response::class);
        $response->expects($this->exactly(2))->method('status')->with(403);
        $app = $this->mockEngine();
        $app->method('response')->willReturn($response);
        $app->expects($this->exactly(2))->method('render');

        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]);
        $session->set('auth_user', ['id' => 8, 'role' => 'Utilisateur']);
        self::assertFalse((new AdministrateurMiddleware($app, $session, $config))->before([]));
        self::assertFalse((new GestionnaireMiddleware($app, $session, $config))->before([]));
    }

    public function testAdministrateurPeutEntrerDansLeJournal(): void
    {
        $app = $this->mockEngine();
        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]);
        $session->set('auth_user', ['id' => 1, 'role' => 'Administrateur']);
        self::assertTrue((new AdministrateurMiddleware($app, $session, new Config(['app' => []])))->before([]));
    }

    public function testRoutesJournalEtChangementDeStatutOntLeBonControleDeRole(): void
    {
        $router = new Router();
        require dirname(__DIR__, 2) . '/app/config/routes.php';
        $journal = null; $statusChange = null;
        foreach ($router->getRoutes() as $route) {
            if ($route->pattern === '/admin/journal') { $journal = $route; }
            if ($route->pattern === '/commandes/@id:[0-9]+/statut') { $statusChange = $route; }
        }
        self::assertNotNull($journal);
        self::assertContains(AdministrateurMiddleware::class, $journal->middleware);
        self::assertNotNull($statusChange);
        self::assertContains(GestionnaireMiddleware::class, $statusChange->middleware);
    }

    public function testJetonDeReinitialisationExpireEtNePeutEtreReutilise(): void
    {
        [$controller, $db, $request, $response] = $this->authFixture();
        $db->runQuery('INSERT INTO utilisateurs (id,adresse_email,actif,mot_de_passe_hash) VALUES (1,?,1,?)', ['user@example.test', password_hash('old-password', PASSWORD_DEFAULT)]);
        $token = str_repeat('a', 64);
        $db->runQuery('INSERT INTO reinitialisations_mot_de_passe (utilisateur_id,jeton_hash,expire_le) VALUES (1,?,?)', [hash('sha256', $token), gmdate('Y-m-d H:i:s', time() - 60)]);
        $request->method = 'GET'; $request->query = new Collection(['jeton' => $token]);
        $controller->reinitialiserMotDePasse();
        self::assertSame(410, $response->status());

        $db->runQuery('UPDATE reinitialisations_mot_de_passe SET expire_le=?', [gmdate('Y-m-d H:i:s', time() + 600)]);
        $request->method = 'POST';
        $request->data = new Collection([
            'csrf_token' => 'csrf-test', 'jeton' => $token,
            'nouveau_mot_de_passe' => 'UnNouveauMotDePasse123!',
            'confirmation_mot_de_passe' => 'UnNouveauMotDePasse123!',
        ]);
        $controller->reinitialiserMotDePasse();
        $resetCount = $db->fetchRow('SELECT COUNT(*) AS total FROM reinitialisations_mot_de_passe');
        self::assertNotNull($resetCount);
        self::assertSame(0, (int) $resetCount['total']);
        $user = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id=1');
        self::assertNotNull($user);
        self::assertTrue(password_verify('UnNouveauMotDePasse123!', (string) $user['mot_de_passe_hash']));

        $controller->reinitialiserMotDePasse();
        self::assertSame(410, $response->status());
    }

    public function testDemandeDeReinitialisationUtiliseUnMessageGeneriqueEtEstLimitee(): void
    {
        $unknown = $this->authFixture();
        $unknownRequest = $unknown[2];
        $unknownRequest->method = 'POST'; $unknownRequest->data = new Collection(['csrf_token' => 'csrf-test', 'adresse_email' => 'absent@example.test']);
        $unknown[0]->demanderReinitialisation();
        $unknownNotice = $unknown[4]['notice'];

        $known = $this->authFixture();
        $knownDb = $known[1];
        $knownDb->runQuery('INSERT INTO utilisateurs (id,adresse_email,actif,mot_de_passe_hash) VALUES (1,?,1,?)', ['present@example.test', password_hash('password', PASSWORD_DEFAULT)]);
        $mail = $this->getMockBuilder(EmailLinkOutbox::class)->disableOriginalConstructor()->onlyMethods(['write'])->getMock();
        $mail->expects($this->once())->method('write');
        $known[0] = $this->newAuthController($known[6], $knownDb, $known[5], $mail);
        $knownRequest = $known[2]; $knownRequest->method = 'POST'; $knownRequest->ip = '192.0.2.41';
        $knownRequest->data = new Collection(['csrf_token' => 'csrf-test', 'adresse_email' => 'present@example.test']);
        $known[0]->demanderReinitialisation();
        self::assertSame($unknownNotice, $known[4]['notice']);

        $known[0]->demanderReinitialisation();
        $resetCount = $knownDb->fetchRow('SELECT COUNT(*) AS total FROM reinitialisations_mot_de_passe');
        self::assertNotNull($resetCount);
        self::assertSame(1, (int) $resetCount['total']);
        self::assertSame($unknownNotice, $known[4]['notice']);
    }

    public function testJetonVerificationExpireEtEstConsommeApresConfirmation(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, adresse_email TEXT NOT NULL, actif INTEGER NOT NULL DEFAULT 1)');
        $db->runQuery('CREATE TABLE verifications_email (utilisateur_id INTEGER PRIMARY KEY, adresse_email TEXT NOT NULL, nouvelle_adresse_email TEXT, verifie_le TEXT, jeton_hash TEXT UNIQUE, expire_le TEXT)');
        $db->runQuery('CREATE TABLE journal_actions (id INTEGER PRIMARY KEY AUTOINCREMENT, utilisateur_id INTEGER, action TEXT, type_entite TEXT, entite_id INTEGER, details TEXT, date_creation TEXT DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery('INSERT INTO utilisateurs VALUES (1,?,1)', ['ancienne@example.test']);
        $token = str_repeat('b', 64);
        $db->runQuery('INSERT INTO verifications_email VALUES (1,?,?,NULL,?,?)', ['ancienne@example.test', 'nouvelle@example.test', hash('sha256', $token), gmdate('Y-m-d H:i:s', time() - 1)]);
        [$controller, $request, $response] = $this->verificationFixture($db, $token);
        $controller->confirm();
        self::assertSame(410, $response->status());

        $db->runQuery('UPDATE verifications_email SET expire_le=?', [gmdate('Y-m-d H:i:s', time() + 600)]);
        $request->method = 'POST';
        $request->data = new Collection(['csrf_token' => 'csrf-test', 'jeton' => $token]);
        $controller->confirm();
        $user = $db->fetchRow('SELECT adresse_email FROM utilisateurs WHERE id=1');
        $verification = $db->fetchRow('SELECT jeton_hash FROM verifications_email WHERE utilisateur_id=1');
        $journalCount = $db->fetchRow('SELECT COUNT(*) AS total FROM journal_actions');
        self::assertNotNull($user); self::assertNotNull($verification); self::assertNotNull($journalCount);
        self::assertSame('nouvelle@example.test', (string) $user['adresse_email']);
        self::assertNull($verification['jeton_hash']);
        self::assertSame(1, (int) $journalCount['total']);

        $controller->confirm();
        self::assertSame(410, $response->status());
    }

    public function testJournalNeContientPasDeMotDePasseNiDeJeton(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE journal_actions (id INTEGER PRIMARY KEY, utilisateur_id INTEGER, action TEXT, type_entite TEXT, entite_id INTEGER, details TEXT)');
        $logger = new AuditLogger($db, new Config(['app' => ['debug' => false]]));
        $logger->record(9, 'security.email_verified', 'utilisateur', 9, 'Adresse e-mail confirmée');
        $row = $db->fetchRow('SELECT * FROM journal_actions');
        self::assertNotNull($row);
        self::assertSame('Adresse e-mail confirmée', (string) $row['details']);
        $serialized = json_encode($row);
        self::assertIsString($serialized);
        self::assertStringNotContainsString('password', $serialized);
        self::assertStringNotContainsString(str_repeat('x', 64), $serialized);
        self::assertStringNotContainsString('@example.test', $serialized);
    }

    /** @return array{Authentification,SimplePdo,SecurityTestRequest,Response,array<string,mixed>,Session,Engine} */
    private function authFixture(): array
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY AUTOINCREMENT, adresse_email TEXT NOT NULL, actif INTEGER NOT NULL DEFAULT 1, mot_de_passe_hash TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE reinitialisations_mot_de_passe (utilisateur_id INTEGER PRIMARY KEY, jeton_hash TEXT UNIQUE, expire_le TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE limites_reinitialisation (cle_hash TEXT PRIMARY KEY,nombre INTEGER,fenetre_debut INTEGER,dernier_envoi INTEGER,bloque_jusqua INTEGER)');
        $db->runQuery('CREATE TABLE journal_actions (id INTEGER PRIMARY KEY AUTOINCREMENT, utilisateur_id INTEGER, action TEXT, type_entite TEXT, entite_id INTEGER, details TEXT, date_creation TEXT DEFAULT CURRENT_TIMESTAMP)');
        $request = new SecurityTestRequest();
        $rendered = [];
        $app = $this->mockEngine();
        $app->method('request')->willReturn($request);
        $response = new Response(); $app->method('response')->willReturn($response);
        $app->method('render')->willReturnCallback(static function ($view, $data) use (&$rendered) { $rendered = $data; return null; });
        $app->method('redirect')->willReturn(null);
        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]); $session->set('csrf_token', 'csrf-test');
        $mail = $this->getMockBuilder(EmailLinkOutbox::class)->disableOriginalConstructor()->onlyMethods(['write'])->getMock();
        $mail->method('write');
        $controller = $this->newAuthController($app, $db, $session, $mail);
        return [$controller, $db, $request, $response, &$rendered, $session, $app];
    }

    private function newAuthController(Engine $app, SimplePdo $db, Session $session, EmailLinkOutbox $mail): Authentification
    {
        return new Authentification($app, new Config(['app' => ['base_url' => '/', 'debug' => false]]), $db, $session, $mail, new AuditLogger($db, new Config(['app' => ['debug' => false]])));
    }

    /** @return array{EmailVerificationController,SecurityTestRequest,Response} */
    private function verificationFixture(SimplePdo $db, string $token): array
    {
        $request = new SecurityTestRequest(); $request->query = new Collection(['jeton' => $token]);
        $app = $this->mockEngine(); $app->method('request')->willReturn($request);
        $response = new Response(); $app->method('response')->willReturn($response); $app->method('redirect')->willReturn(null);
        $session = new Session(['test_mode' => true, 'start_session' => false, 'auto_commit' => false]); $session->set('csrf_token', 'csrf-test');
        $controller = new EmailVerificationController($app, new Config(['app' => ['base_url' => '/', 'debug' => false]]), $db, $session, new AuditLogger($db, new Config(['app' => ['debug' => false]])));
        return [$controller, $request, $response];
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockEngine(): Engine
    {
        return $this->getMockBuilder(Engine::class)->addMethods(['request', 'render', 'response', 'redirect'])->getMock();
    }
}
