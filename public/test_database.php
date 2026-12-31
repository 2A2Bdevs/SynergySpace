<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDatabaseConnection();
    $tableCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'synergyspace'"
    )->fetchColumn();

    echo '<h1>SynergySpace database connection successful</h1>';
    echo '<p>Database: <strong>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</strong></p>';
    echo '<p>Tables found: <strong>' . $tableCount . '</strong></p>';
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h1>Database connection failed</h1>';
    echo '<p>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
}
