<?php
// Creates an admin account. Public sign-up cannot create admins, so run this once from the command line:
//
//   php database/create-admin.php "Full Name" admin@example.com "StrongPass1"
//
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line.\n");
}

if ($argc !== 4) {
    exit("Usage: php database/create-admin.php \"Full Name\" email@example.com \"Password\"\n");
}

[, $name, $email, $password] = $argv;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid email address.\n");
}
if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
    exit("Password must be at least 8 characters with one uppercase letter and one number.\n");
}

require __DIR__ . '/../backend/config/db.php';

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'admin';

try {
    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hash, $role);
    $ok = mysqli_stmt_execute($stmt);
    $errno = $ok ? 0 : mysqli_errno($conn);
} catch (mysqli_sql_exception $e) {
    $ok = false;
    $errno = (int) $e->getCode();
}

if ($ok) {
    exit("Admin account created for $email\n");
}
exit($errno === 1062 ? "That email is already registered.\n" : "Could not create the admin account.\n");
