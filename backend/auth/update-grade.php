<?php
session_start();
include "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'teacher') {
    http_response_code(403);
    exit("Unauthorized.");
}

$teacher_id = (int) $_SESSION['user_id'];
$sub_id     = (int) ($_POST['sub_id'] ?? 0);
$feedback   = trim($_POST['feedback'] ?? '');
$marks      = filter_var($_POST['marks'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);

if ($sub_id <= 0) {
    exit("Error: Invalid submission.");
}
if ($marks === false) {
    exit("Error: Marks must be a whole number between 0 and 100.");
}

// A teacher may only grade submissions for their own assignments.
$check = mysqli_prepare($conn, "SELECT s.id FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE s.id = ? AND a.teacher_id = ?");
mysqli_stmt_bind_param($check, "ii", $sub_id, $teacher_id);
mysqli_stmt_execute($check);
$owned = mysqli_num_rows(mysqli_stmt_get_result($check)) > 0;
mysqli_stmt_close($check);

if (!$owned) {
    exit("Error: You can only grade submissions for your own assignments.");
}

$stmt = mysqli_prepare($conn, "UPDATE submissions SET marks = ?, feedback = ?, status = 'Graded' WHERE id = ?");
mysqli_stmt_bind_param($stmt, "isi", $marks, $feedback, $sub_id);

if (mysqli_stmt_execute($stmt)) {
    logActivity($conn, $teacher_id, $_SESSION['user_name'] ?? '', 'GRADE', "Graded submission #$sub_id with $marks marks");
    echo "success";
} else {
    error_log("SASS update-grade failed: " . mysqli_error($conn));
    echo "Error: Could not save the grade.";
}
?>
