<?php
// Database settings. Defaults match a stock XAMPP install; override with
// environment variables (SASS_DB_HOST, SASS_DB_USER, SASS_DB_PASS, SASS_DB_NAME) on a real server.
$servername = getenv('SASS_DB_HOST') ?: 'localhost';
$username   = getenv('SASS_DB_USER') ?: 'root';
$password   = getenv('SASS_DB_PASS') !== false ? getenv('SASS_DB_PASS') : '';
$dbname     = getenv('SASS_DB_NAME') ?: 'sass_db';

try {
    $conn = mysqli_connect($servername, $username, $password, $dbname);
    if (!$conn) {
        throw new Exception(mysqli_connect_error());
    }
    mysqli_set_charset($conn, 'utf8mb4');
} catch (Exception $e) {
    // Log the real reason, but never show server details to visitors.
    error_log('SASS database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed. Make sure MySQL is running and the sass_db database is imported.');
}

function logActivity($conn, $user_id, $user_name, $action, $description) {
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO system_logs (user_id, user_name, action, description) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            return;
        }
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $user_name, $action, $description);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (Exception $e) {
        // A logging failure must never break the request that triggered it.
        error_log('SASS logActivity failed: ' . $e->getMessage());
    }
}
?>
