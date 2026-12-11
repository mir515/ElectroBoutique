<?php

declare(strict_types=1);

namespace App\Command;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;
use flight\database\SimplePdo;

/** Initialize a fresh SQLite database from sql/schema.sql and sql/seed.sql. */
class SetupDatabaseCommand extends AbstractBaseCommand
{
    /** @param array<string,mixed> $config */
    public function __construct(array $config)
    {
        parent::__construct('setup', 'Initialize an empty SQLite database from sql/schema.sql and sql/seed.sql', $config);
    }

    public function execute(): void
    {
        $io = $this->io();
        $projectRoot = getcwd();
        if ($projectRoot === false) {
            $io->error('Unable to determine project root.', true);
            return;
        }

        try {
            $appConfig = $this->loadAppConfig($projectRoot);
            if (strtolower((string) $appConfig->get('database.driver', 'sqlite')) !== 'sqlite') {
                throw new \RuntimeException('The SQL snapshot setup currently supports SQLite only.');
            }
            $db = DatabaseFactory::create($appConfig);
            $existingTable = $db->fetchRow(
                "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' LIMIT 1"
            );
            if ($existingTable) {
                throw new \RuntimeException(
                    'The database is not empty. This command initializes fresh databases only; it will not overwrite existing data.'
                );
            }

            $schema = file_get_contents($projectRoot . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema.sql');
            $seed = file_get_contents($projectRoot . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'seed.sql');
            if ($schema === false || $seed === false) {
                throw new \RuntimeException('sql/schema.sql or sql/seed.sql could not be read.');
            }

            $db->exec('PRAGMA foreign_keys = ON');
            $db->beginTransaction();
            try {
                $db->exec($schema);
                $db->exec($seed);
                $db->commit();
            } catch (\Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }

            $io->ok('Database initialized from sql/schema.sql and sql/seed.sql.', true);
        } catch (\Throwable $exception) {
            $io->error($exception->getMessage(), true);
        }
    }

    private function loadAppConfig(string $projectRoot): Config
    {
        Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');
        $configFile = $projectRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($configFile)) {
            throw new \RuntimeException('app/config/config.php not found. Copy config_sample.php first.');
        }
        $fileConfig = require $configFile;
        if (!is_array($fileConfig)) {
            throw new \RuntimeException('config.php must return an array.');
        }
        return new Config(Config::mergeEnv($fileConfig, $_ENV));
    }
}
