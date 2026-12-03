<?php
session_start();
include "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'teacher') {
    http_response_code(403);
    exit("Unauthorized.");
}

$title    = trim($_POST['title'] ?? '');
$subject  = trim($_POST['subject'] ?? '');
$due_date = trim($_POST['due_date'] ?? '');
$teacher_id = (int) $_SESSION['user_id'];

if ($title === '' || $subject === '' || $due_date === '') {
    exit("Please fill all required fields.");
}

$d = DateTime::createFromFormat('Y-m-d', $due_date);
if (!$d || $d->format('Y-m-d') !== $due_date) {
    exit("Please choose a valid due date.");
}

$query = mysqli_prepare($conn, "INSERT INTO assignments (title, subject, due_date, teacher_id, status) VALUES (?, ?, ?, ?, 'Pending')");
mysqli_stmt_bind_param($query, "sssi", $title, $subject, $due_date, $teacher_id);

if (mysqli_stmt_execute($query)) {
    logActivity($conn, $teacher_id, $_SESSION['user_name'] ?? '', 'CREATE', "Created assignment: $title");
    echo "success";
} else {
    error_log("SASS create-assignment failed: " . mysqli_error($conn));
    echo "Error creating assignment. Please try again.";
}
?>
