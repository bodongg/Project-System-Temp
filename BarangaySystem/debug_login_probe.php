<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/app/config/database.php';

try {
    $pdo = db();
    echo "connected\n";

    $columns = $pdo->query("SHOW COLUMNS FROM site_users")->fetchAll(PDO::FETCH_ASSOC);
    echo "columns:\n";
    foreach ($columns as $column) {
        echo $column['Field'] . "\n";
    }

    $stmt = $pdo->prepare("
        SELECT id, account_id, full_name, username, email, password_hash, status
        FROM site_users
        WHERE username = :login_username OR account_id = :login_account_id
        LIMIT 1
    ");
    $stmt->execute([
        'login_username' => 'A002',
        'login_account_id' => 'A002',
    ]);

    echo "user:\n";
    var_export($stmt->fetch());
    echo "\n";
} catch (Throwable $e) {
    echo get_class($e) . "\n";
    echo $e->getMessage() . "\n";
}
