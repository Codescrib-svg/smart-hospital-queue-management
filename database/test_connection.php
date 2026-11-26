
<?php

require_once __DIR__ . '/../app/config/database.php';

try {
    $pdo = getDatabaseConnection();

    echo "====================================\n";
    echo " SMART HOSPITAL DATABASE TEST\n";
    echo "====================================\n\n";

    echo "[SUCCESS] Database connection established.\n";
    echo "[INFO] Database: " . DB_NAME . "\n\n";

    $statement = $pdo->query("SHOW TABLES");
    $tables = $statement->fetchAll(PDO::FETCH_COLUMN);

    echo "[INFO] Tables detected: " . count($tables) . "\n\n";

    foreach ($tables as $table) {
        echo "[OK] " . $table . "\n";
    }

    echo "\n====================================\n";

    if (count($tables) === 7) {
        echo "DATABASE VERIFICATION PASSED\n";
    } else {
        echo "CHECK DATABASE TABLE STRUCTURE\n";
    }

    echo "====================================\n";

} catch (PDOException $exception) {
    echo "[DATABASE ERROR] " . $exception->getMessage() . "\n";
    exit(1);
}
