<?php
/**
 * delete_student.php
 * Deletes a student record.
 *
 * Fixes applied:
 *  - require_login() enforces authentication (the original had NO access
 *    control at all — anyone could call it).
 *  - Accepts POST only, so the action cannot be triggered by a simple link
 *    or an <img> tag (which enables CSRF and search-engine prefetch deletes).
 *  - CSRF token verified.
 *  - Prepared statement with an integer-validated id (no SQL injection / IDOR
 *    via crafted id values).
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_login();

// Only allow POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method not allowed.');
}

csrf_verify();

// Validate id is a positive integer.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    die('Invalid student id.');
}

$stmt = $conn->prepare('DELETE FROM students WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

header('Location: dashboard.php');
exit();
