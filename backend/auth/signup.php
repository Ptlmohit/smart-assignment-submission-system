<?php
include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

$name     = trim($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';

if ($name === '' || $email === '' || $password === '' || $role === '') {
    exit("Please fill all fields.");
}

// Public sign-up may only create student or teacher accounts.
// Admin accounts are created with database/create-admin.php.
if (!in_array($role, ['student', 'teacher'], true)) {
    exit("Invalid role selected.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Please enter a valid email address.");
}

if (mb_strlen($name) > 100 || mb_strlen($email) > 100) {
    exit("Name and email must be 100 characters or fewer.");
}

if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
    exit("Password must be at least 8 characters long and include one uppercase letter and one number.");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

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
    logActivity($conn, (int) mysqli_insert_id($conn), $name, 'SIGNUP', "New $role account registered");
    echo "Signup successful";
} elseif ($errno === 1062) {
    echo "Email already exists";
} else {
    error_log("SASS signup failed (errno $errno)");
    echo "Could not create the account. Please try again.";
}
?>
