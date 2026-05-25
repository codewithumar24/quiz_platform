<?php

require_once __DIR__ . '/env_loader.php';

loadEnv(__DIR__ . '/../.env');

$host   = $_ENV['DB_HOST'] ?? 'localhost';
$user   = $_ENV['DB_USER'] ?? 'root';
$pass   = $_ENV['DB_PASS'] ?? '';
$dbname = $_ENV['DB_NAME'] ?? 'quiz_platform';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    error_log('DB Connection Error: ' . $conn->connect_error);
    die(json_encode(['error' => 'Database connection failed. Please try again later.']));
}

$conn->set_charset('utf8mb4');

if (!isset($GLOBALS['query_count'])) {
    $GLOBALS['query_count'] = 0;
}

function prepareAndExecute(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $GLOBALS['query_count']++;

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Prepare failed: ' . $conn->error . ' | SQL: ' . $sql);
        die('Query preparation failed.');
    }

    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}
