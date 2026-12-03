<?php
session_start();
include "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'teacher') {
    $subject_id = (int) ($_POST['id'] ?? 0);

    $query = mysqli_prepare($conn, "DELETE FROM subjects WHERE id = ?");
    mysqli_stmt_bind_param($query, "i", $subject_id);

    if (mysqli_stmt_execute($query)) {
        echo "success";
    } else {
        echo "Error: Could not delete subject. It might be linked to existing assignments.";
    }
}
?>