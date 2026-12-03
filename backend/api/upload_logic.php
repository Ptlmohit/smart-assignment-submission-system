<?php
session_start();
include "../config/db.php";
include __DIR__ . "/content_checks.php";

const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB, as shown on the form

function upload_fail($message) {
    echo "<script>alert(" . json_encode($message) . "); window.history.back();</script>";
    exit();
}

// Refuse the upload, and keep a record so teachers/admins can see blocked attempts in the activity log.
function upload_blocked($conn, $student_id, $assignment_id, $message, $logReason) {
    logActivity($conn, $student_id, $_SESSION['user_name'] ?? '', 'UPLOAD_BLOCKED', "Assignment #$assignment_id: $logReason");
    upload_fail($message);
}

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'student') {
    header("Location: ../../frontend/index.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit_btn'])) {
    header("Location: ../views/assignments.php");
    exit();
}

$student_id    = (int) $_SESSION['user_id'];
$assignment_id = (int) ($_POST['assignment_id'] ?? 0);

if ($assignment_id <= 0) {
    upload_fail("Please choose an assignment to submit to.");
}

// The database needs the two columns added by database/migration_upload_checks.sql.
$col = mysqli_query($conn, "SHOW COLUMNS FROM submissions LIKE 'file_hash'");
if (!$col || mysqli_num_rows($col) === 0) {
    upload_fail("Setup needed: run database/migration_upload_checks.sql in phpMyAdmin, then try again.");
}

// The assignment must exist and still be open (a due date is open until the end of that day).
$stmt = mysqli_prepare($conn, "SELECT title, subject, description, due_date FROM assignments WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $assignment_id);
mysqli_stmt_execute($stmt);
$asg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$asg) {
    upload_fail("Assignment not found.");
}
if (strtotime($asg['due_date'] . ' 23:59:59') < time()) {
    upload_fail("Deadline passed! You cannot submit this assignment.");
}

// One submission per student per assignment.
$stmt = mysqli_prepare($conn, "SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $assignment_id, $student_id);
mysqli_stmt_execute($stmt);
$already = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
mysqli_stmt_close($stmt);

if ($already) {
    upload_fail("You have already submitted this assignment.");
}

if (!isset($_FILES['submission_file'])) {
    upload_fail("Please choose a file to upload.");
}

$file = $_FILES['submission_file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        upload_fail("File is too large (Max 5MB).");
    }
    upload_fail("There was an error uploading your file.");
}

if ($file['size'] > MAX_UPLOAD_BYTES) {
    upload_fail("File is too large (Max 5MB).");
}

$fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($fileExt, CC_ALLOWED_EXTENSIONS, true)) {
    upload_fail("Invalid file type. Please upload a PDF or DOCX file.");
}

/* ------------------------------------------------------------ content checks */

// 1. The exact same file already submitted by another student for this assignment.
$fileHash = hash_file('sha256', $file['tmp_name']);
$stmt = mysqli_prepare($conn, "SELECT id FROM submissions WHERE assignment_id = ? AND file_hash = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "is", $assignment_id, $fileHash);
mysqli_stmt_execute($stmt);
$sameFile = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
mysqli_stmt_close($stmt);

if ($sameFile) {
    upload_blocked($conn, $student_id, $assignment_id,
        "Not submitted: this exact file has already been submitted for this assignment by another student.",
        "identical file already submitted");
}

// 2. The document must contain readable text.
$text  = cc_extract_text($file['tmp_name'], $fileExt);
$words = ($text === null) ? [] : cc_words($text);

if (count($words) < CC_MIN_WORDS) {
    upload_blocked($conn, $student_id, $assignment_id,
        "Not submitted: we could not read enough text in this file. Please upload a text-based PDF (not a scan or photo) or a DOCX file with your answers typed in.",
        "no readable text (" . count($words) . " words)");
}

// 3. The document must match the assignment's subject and title.
$relevance = cc_relevance($asg['title'], $asg['subject'], $words);
if (!$relevance['ok']) {
    upload_blocked($conn, $student_id, $assignment_id,
        "Not submitted: this document does not seem to match the assignment \"" . $asg['title'] . "\" (" . $asg['subject'] . "). " .
        "Make sure it is the right file and that it mentions the topic. Words not found: " . implode(', ', array_slice($relevance['missing'], 0, 6)) . ".",
        "does not match title/subject (" . round($relevance['ratio'] * 100) . "% of keywords found)");
}

// 4. The text must not be a copy of another student's submission.
$copy = cc_find_copy($conn, $assignment_id, $student_id, $words, $asg['description']);
if ($copy !== null) {
    upload_blocked($conn, $student_id, $assignment_id,
        "Not submitted: about " . $copy['percent'] . "% of this document matches another student's submission for this assignment. Please submit your own work.",
        "copied text (" . $copy['percent'] . "% match with submission #" . $copy['submission_id'] . ")");
}

/* ------------------------------------------------------------ save */

$uploadDir = __DIR__ . "/../uploads/";
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    upload_fail("Server error: could not create the upload folder.");
}

// Only the file name is stored in the database; views link to ../uploads/<file name>.
$newFileName = "sub_" . $assignment_id . "_" . $student_id . "_" . time() . "." . $fileExt;

if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
    upload_fail("Failed to save the uploaded file.");
}

$stmt = mysqli_prepare($conn, "INSERT INTO submissions (assignment_id, student_id, file_path, file_hash, submission_text, status) VALUES (?, ?, ?, ?, ?, 'Submitted')");
mysqli_stmt_bind_param($stmt, "iisss", $assignment_id, $student_id, $newFileName, $fileHash, $text);

if (mysqli_stmt_execute($stmt)) {
    logActivity($conn, $student_id, $_SESSION['user_name'] ?? '', 'SUBMIT', "Submitted assignment #$assignment_id");
    header("Location: ../views/assignments.php?upload=success");
    exit();
}

error_log("SASS upload DB insert failed: " . mysqli_error($conn));
unlink($uploadDir . $newFileName);   // don't leave an orphaned file behind
upload_fail("Could not record your submission. Please try again.");
