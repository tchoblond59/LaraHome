<?php

require 'vendor/autoload.php';

Dotenv\Dotenv::createImmutable(getcwd())->load();
if (getenv('APP_ENV') === 'testing' || ($_ENV['DB_CONNECTION'] ?? '') !== 'mysql') {
    exit(1);
}
putenv('MYSQL_PWD='.($_ENV['DB_PASSWORD'] ?? ''));
pcntl_exec('/usr/bin/mysqldump', [
    '--no-defaults', '--single-transaction', '--quick', '--skip-lock-tables', '--hex-blob',
    '--triggers', '--routines', '--events',
    '--host='.$_ENV['DB_HOST'], '--port='.($_ENV['DB_PORT'] ?? '3306'),
    '--user='.$_ENV['DB_USERNAME'], '--databases', '--', $_ENV['DB_DATABASE'],
]);
exit(1);
