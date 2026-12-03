<?php
session_start();
include "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Unauthorized.");
}

$user_id      = (int) $_SESSION['user_id'];
$new_name     = trim($_POST['name'] ?? '');
$current_pass = $_POST['current_password'] ?? '';
$new_pass     = $_POST['new_password'] ?? '';

if ($new_name === '' || mb_strlen($new_name) > 100) {
    exit("Please enter a name (up to 100 characters).");
}

$hashed_new_pass = null;

if ($current_pass !== '' || $new_pass !== '') {
    if ($current_pass === '' || $new_pass === '') {
        exit("To change your password, fill in both the current and the new password.");
    }
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $new_pass)) {
        exit("New password must be at least 8 characters long and include one uppercase letter and one number.");
    }

    $stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    // Check the current password first so nothing is changed when it is wrong.
    if (!$user || !password_verify($current_pass, $user['password'])) {
        exit("Incorrect current password.");
    }
    $hashed_new_pass = password_hash($new_pass, PASSWORD_DEFAULT);
}

if ($hashed_new_pass !== null) {
    $stmt = mysqli_prepare($conn, "UPDATE users SET name = ?, password = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $new_name, $hashed_new_pass, $user_id);
} else {
    $stmt = mysqli_prepare($conn, "UPDATE users SET name = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $new_name, $user_id);
}

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['user_name'] = $new_name;
    logActivity($conn, $user_id, $new_name, 'PROFILE', $hashed_new_pass !== null ? 'Updated name and password' : 'Updated name');
    echo "success";
} else {
    error_log("SASS update-profile failed: " . mysqli_error($conn));
    echo "Could not save your changes. Please try again.";
}
?>
