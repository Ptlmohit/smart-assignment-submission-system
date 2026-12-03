<?php
session_start();
include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

$email = trim($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';
$role  = $_POST['role'] ?? '';

if ($email === '' || $pass === '' || !in_array($role, ['student', 'teacher', 'admin'], true)) {
    exit("Please fill all fields.");
}

$stmt = mysqli_prepare($conn, "SELECT id, name, password, role FROM users WHERE email = ? AND role = ?");
mysqli_stmt_bind_param($stmt, "ss", $email, $role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// One generic message for "no such user" and "wrong password" so accounts can't be probed.
if ($user && password_verify($pass, $user['password'])) {
    session_regenerate_id(true);   // prevents session fixation
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    logActivity($conn, (int) $user['id'], $user['name'], 'LOGIN', 'Signed in as ' . $user['role']);
    echo "success";
} else {
    echo "Invalid email, password or role.";
}
?>
