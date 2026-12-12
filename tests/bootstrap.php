<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// The test suite uses a disposable SQLite file under var/data. Doctrine cannot
// create the parent directory itself, so create it before the kernel boots.
$testDataDir = dirname(__DIR__).'/var/data';
if (!is_dir($testDataDir) && !mkdir($testDataDir, 0775, true) && !is_dir($testDataDir)) {
    throw new RuntimeException(sprintf('Unable to create the test data directory "%s".', $testDataDir));
}

if (file_exists(dirname(__DIR__).'/.env')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
} else {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env.dist');
}
