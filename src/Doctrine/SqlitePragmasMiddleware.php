<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Platforms\SQLitePlatform;

/**
 * Applies the SQLite PRAGMAs we need on every new connection. No-op on other platforms.
 */
#[AsMiddleware(priority: 100)]
final class SqlitePragmasMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends Middleware\AbstractDriverMiddleware {
            public function connect(#[\SensitiveParameter] array $params): Driver\Connection
            {
                $connection = parent::connect($params);

                // Detects SQLite without opening a second connection.
                $platform = $this->getDatabasePlatform($connection);
                if (!$platform instanceof SQLitePlatform) {
                    return $connection;
                }

                $connection->exec('PRAGMA journal_mode = WAL');
                $connection->exec('PRAGMA foreign_keys = ON');
                $connection->exec('PRAGMA busy_timeout = 5000');
                $connection->exec('PRAGMA synchronous = NORMAL');

                return $connection;
            }
        };
    }
}
