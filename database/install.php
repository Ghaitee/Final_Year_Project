<?php

declare(strict_types=1);

require __DIR__ . '/../app/Core/Env.php';

use App\Core\Env;

Env::load(__DIR__ . '/../.env');
$config = require __DIR__ . '/../config/config.php';

$host = (string) $config['db']['host'];
$port = (string) $config['db']['port'];
$database = (string) $config['db']['database'];
$username = (string) $config['db']['username'];
$password = (string) $config['db']['password'];

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$runSqlFile = static function (PDO $pdo, string $path): void {
    $sql = (string) file_get_contents($path);
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);

    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);

        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
};

try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, $options);
    $runSqlFile($pdo, __DIR__ . '/schema.sql');
    echo "Schema created.\n";

    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, $options);
    $runSqlFile($pdo, __DIR__ . '/seed.sql');
    echo "Seed data inserted.\n";
    echo "Database '{$database}' is ready.\n\n";
    echo "Demo logins (password: Password123!)\n";
    echo "  admin@futsalhub.test     — platform admin\n";
    echo "  owner@futsalhub.test     — venue owner\n";
    echo "  customer@futsalhub.test  — customer\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Install failed: " . $exception->getMessage() . "\n");
    exit(1);
}
