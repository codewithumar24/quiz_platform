<?php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../config/env_loader.php';
loadEnv(__DIR__ . '/../.env');

$host   = $_ENV['DB_HOST'] ?? 'localhost';
$user   = $_ENV['DB_USER'] ?? 'root';
$pass   = $_ENV['DB_PASS'] ?? '';
$dbname = $_ENV['DB_NAME'] ?? 'quiz_platform';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    fwrite(STDERR, 'DB connection failed: ' . $conn->connect_error . PHP_EOL);
    exit(1);
}
$conn->set_charset('utf8mb4');

$logDir  = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
$logFile = $logDir . '/expiry_' . date('Y-m-d') . '.log';

function logLine(string $message, string $logFile): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    echo $line;
    file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

$notified = 0;
$expired  = 0;
$skipped  = 0;

logLine('=== Expiry Check Started ===', $logFile);

$stmt = $conn->prepare("
    SELECT id, name, email, expiry_date
    FROM users
    WHERE role = 'student'
      AND is_expired = 0
      AND expiry_date IS NOT NULL
      AND expiry_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$expiringSoon = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($expiringSoon as $student) {
    $checkStmt = $conn->prepare("
        SELECT id FROM email_logs
        WHERE user_id = ?
          AND email_type = 'expiry_warning'
          AND DATE(sent_at) = CURDATE()
        LIMIT 1
    ");
    $checkStmt->bind_param('i', $student['id']);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        $skipped++;
        logLine("SKIP: {$student['email']} (already notified today)", $logFile);
        continue;
    }

    $logStmt = $conn->prepare('INSERT INTO email_logs (user_id, email_type, status) VALUES (?, ?, ?)');
    $type    = 'expiry_warning';
    $status  = 'sent';
    $logStmt->bind_param('iss', $student['id'], $type, $status);
    $logStmt->execute();

    $daysLeft = (int)ceil((strtotime($student['expiry_date']) - time()) / 86400);
    $notified++;
    logLine("NOTIFY: {$student['email']} expires in {$daysLeft} day(s)", $logFile);
}

$expiredStmt = $conn->prepare("
    SELECT id, email
    FROM users
    WHERE role = 'student'
      AND is_expired = 0
      AND expiry_date IS NOT NULL
      AND expiry_date < NOW()
");
$expiredStmt->execute();
$toExpire = $expiredStmt->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($toExpire as $student) {
    $updateStmt = $conn->prepare('UPDATE users SET is_expired = 1 WHERE id = ?');
    $updateStmt->bind_param('i', $student['id']);
    $updateStmt->execute();

    $expired++;
    logLine("EXPIRED: {$student['email']} marked as expired", $logFile);
}

logLine("=== Done. Notified: {$notified}, Expired: {$expired}, Skipped: {$skipped} ===", $logFile);

$conn->close();
exit(0);
