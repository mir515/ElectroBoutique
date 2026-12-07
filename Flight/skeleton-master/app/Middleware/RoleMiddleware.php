<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Config;
use flight\Engine;
use flight\Session;

abstract class RoleMiddleware
{
    /** @var Engine */
    protected $app;

    /** @var Session */
    protected $session;

    /** @var Config */
    protected $config;

    public function __construct(Engine $app, Session $session, Config $config)
    {
        $this->app = $app;
        $this->session = $session;
        $this->config = $config;
    }

    /** @return array<int,string> */
    abstract protected function allowedRoles(): array;

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        $user = $this->session->get('auth_user');
        $role = is_array($user) ? strtolower((string) ($user['role'] ?? '')) : '';
        if (!in_array($role, $this->allowedRoles(), true)) {
            $this->app->response()->status(403);
            $this->app->render('errors/403.php', [
                'base_url' => $this->config->baseUrl(),
                'csp_nonce' => (string) $this->app->get('csp_nonce'),
            ]);
            return false;
        }
        return true;
    }
}
