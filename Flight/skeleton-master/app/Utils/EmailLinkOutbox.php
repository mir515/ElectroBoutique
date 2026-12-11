<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Engine;

/** Local-only outbox for links while this project has no SMTP provider. */
class EmailLinkOutbox
{
    /** @var Engine */ private $app;
    /** @var Config */ private $config;

    public function __construct(Engine $app, Config $config)
    {
        $this->app = $app;
        $this->config = $config;
    }

    public function write(string $purpose, string $email, string $url): void
    {
        if (!in_array(strtolower($this->config->env()), ['development', 'testing', 'local'], true) || !$this->config->isDebug()) {
            throw new \RuntimeException('Envoi simulé désactivé hors développement.');
        }
        $root = $this->app->get('app.project_root');
        if (!is_string($root) || $root === '') { $root = dirname(__DIR__, 2); }
        $directory = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'log';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Répertoire privé de simulation indisponible.');
        }
        $path = $directory . DIRECTORY_SEPARATOR . 'email-links.log';
        if (is_link($path)) { throw new \RuntimeException('Fichier de simulation invalide.'); }
        $previousUmask = umask(0077);
        try { $handle = @fopen($path, 'ab'); } finally { umask($previousUmask); }
        if ($handle === false) { throw new \RuntimeException('Fichier privé de simulation inaccessible.'); }
        try {
            if (!@chmod($path, 0600) || !flock($handle, LOCK_EX)) { throw new \RuntimeException('Fichier privé de simulation non sécurisable.'); }
            $line = gmdate('Y-m-d H:i:s') . " UTC\t" . $purpose . "\t" . $email . "\t" . $url . PHP_EOL;
            if (fwrite($handle, $line) !== strlen($line)) { throw new \RuntimeException('Écriture du message simulé incomplète.'); }
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally { fclose($handle); }
    }
}
