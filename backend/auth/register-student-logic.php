<?php
session_start();
include "../config/db.php";

// Only a logged-in teacher may enrol students.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'teacher') {
    http_response_code(403);
    exit("Error: Unauthorized.");
}

$name         = trim($_POST['name'] ?? '');
$email        = trim($_POST['email'] ?? '');
$course       = trim($_POST['course'] ?? '');
$raw_password = $_POST['password'] ?? '';
$role         = 'student';

// Roll number is optional: when the form doesn't send one, the database assigns the id automatically.
$student_id = null;
if (isset($_POST['student_id']) && trim($_POST['student_id']) !== '') {
    $student_id = filter_var(trim($_POST['student_id']), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($student_id === false) {
        exit("Error: Roll number must be a positive whole number.");
    }
}

if ($name === '' || $email === '' || $course === '' || $raw_password === '') {
    exit("Error: Please fill all fields.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Error: Please enter a valid email address.");
}
if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $raw_password)) {
    exit("Error: Password must be at least 8 characters, containing 1 uppercase letter and 1 number.");
}

$hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

try {
    if ($student_id !== null) {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (id, name, email, course, password, role) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssss", $student_id, $name, $email, $course, $hashed_password, $role);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, course, password, role) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $course, $hashed_password, $role);
    }
    $ok = mysqli_stmt_execute($stmt);
    $errno = $ok ? 0 : mysqli_errno($conn);
} catch (mysqli_sql_exception $e) {
    $ok = false;
    $errno = (int) $e->getCode();
}

if ($ok) {
    logActivity($conn, (int) $_SESSION['user_id'], $_SESSION['user_name'] ?? '', 'ENROLL', "Enrolled student: $name");
    echo "success";
} elseif ($errno === 1062) {
    echo "Error: That email (or roll number) is already registered.";
} else {
    error_log("SASS enrol failed (errno $errno)");
    echo "Error: Could not enrol the student. Please try again.";
}
?>
