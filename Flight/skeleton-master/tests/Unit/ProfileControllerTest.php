<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProfileControllerTest extends TestCase
{
    public function testProfileUpdateIgnoresSubmittedRoleAndUpdatesOnlyCurrentAccount(): void
    {
        $db = $this->profileDatabase();
        $session = $this->profileSession();
        /** @var Engine&MockObject $app */
        $app = $this->appMock([
            'csrf_token' => 'csrf-token', 'form_token' => 'profile-token', 'prenom' => 'Aina',
            'nom' => 'Ranaivo', 'adresse_email' => 'aina.new@example.test', 'role_id' => '1',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profil');

        (new ProfileController($app, $db, $session, new Config(['app' => ['base_url' => '/']])))->update();

        $account = $db->fetchRow('SELECT prenom,adresse_email,role_id FROM utilisateurs WHERE id=?', [1]);
        $this->assertNotNull($account);
        $this->assertSame('Aina', $account['prenom']);
        $this->assertSame('aina.new@example.test', $account['adresse_email']);
        $this->assertSame(2, (int) $account['role_id']);
    }

    public function testPasswordChangeRejectsWrongOldPasswordAndAcceptsCorrectOne(): void
    {
        $db = $this->profileDatabase();
        $initialAccount = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id=?', [1]);
        self::assertNotNull($initialAccount);
        $hashBefore = $initialAccount['mot_de_passe_hash'];
        $session = $this->profileSession();
        /** @var Engine&MockObject $badApp */
        $badApp = $this->appMock([
            'csrf_token' => 'csrf-token', 'form_token' => 'password-token',
            'ancien_mot_de_passe' => 'wrong-password', 'nouveau_mot_de_passe' => 'NouveauMotDePasse123',
            'confirmation_mot_de_passe' => 'NouveauMotDePasse123',
        ]);
        $badApp->expects($this->once())->method('render')->with('profile/show.php', $this->callback(static function (array $data): bool {
            return isset($data['password_errors']['ancien_mot_de_passe']);
        }));
        (new ProfileController($badApp, $db, $session, new Config(['app' => ['base_url' => '/']])))->changePassword();
        $unchangedAccount = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id=?', [1]);
        self::assertNotNull($unchangedAccount);
        $this->assertSame($hashBefore, $unchangedAccount['mot_de_passe_hash']);

        $session->set('password_form_token', 'password-token-valid');
        /** @var Engine&MockObject $goodApp */
        $goodApp = $this->appMock([
            'csrf_token' => 'csrf-token', 'form_token' => 'password-token-valid',
            'ancien_mot_de_passe' => 'AncienMotDePasse123', 'nouveau_mot_de_passe' => 'NouveauMotDePasse123',
            'confirmation_mot_de_passe' => 'NouveauMotDePasse123',
        ]);
        $goodApp->expects($this->once())->method('redirect')->with('/profil#mot-de-passe');
        (new ProfileController($goodApp, $db, $session, new Config(['app' => ['base_url' => '/']])))->changePassword();

        $updatedAccount = $db->fetchRow('SELECT mot_de_passe_hash FROM utilisateurs WHERE id=?', [1]);
        self::assertNotNull($updatedAccount);
        $hashAfter = (string) $updatedAccount['mot_de_passe_hash'];
        $this->assertNotSame($hashBefore, $hashAfter);
        $this->assertTrue(password_verify('NouveauMotDePasse123', $hashAfter));
    }

    /** @return Engine&MockObject */
    /** @param array<string,string> $postData */
    private function appMock(array $postData): Engine
    {
        $form = new class($postData) {
            /** @param array<string,string> $data */
            public function __construct(private array $data) {}
            /** @return array<string,string> */
            public function getData(): array { return $this->data; }
        };
        $request = (object) ['method' => 'POST', 'data' => $form];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('csp_nonce')->willReturn('test-nonce');
        return $app;
    }

    private function profileSession(): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth_user', ['id' => 1, 'prenom' => 'Aina', 'role' => 'Utilisateur']);
        $session->set('csrf_token', 'csrf-token');
        $session->set('profile_form_token', 'profile-token');
        $session->set('password_form_token', 'password-token');
        return $session;
    }

    private function profileDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->runQuery('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->runQuery('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, role_id INTEGER NOT NULL, prenom TEXT NOT NULL, nom TEXT NOT NULL, adresse_email TEXT NOT NULL, mot_de_passe_hash TEXT NOT NULL, actif INTEGER NOT NULL DEFAULT 1, date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $db->runQuery("INSERT INTO roles (id,libelle) VALUES (1,'Gestionnaire'),(2,'Utilisateur')");
        $db->runQuery('INSERT INTO utilisateurs (id,role_id,prenom,nom,adresse_email,mot_de_passe_hash) VALUES (1,2,?,?,?,?)', [
            'Aina', 'Ranaivo', 'aina@example.test', password_hash('AncienMotDePasse123', PASSWORD_DEFAULT),
        ]);
        return $db;
    }
}
