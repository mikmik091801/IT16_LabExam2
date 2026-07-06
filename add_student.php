<?php
/**
 * add_student.php
 * Protected page to create a student record.
 *
 * Fixes applied:
 *  - require_login() with exit() (access control).
 *  - CSRF token verified on submit.
 *  - Full server-side input validation (required fields, type/format,
 *    length, email format, course must exist).
 *  - Prepared statement for the INSERT (no SQL injection).
 *  - Course chosen from the normalized courses table (no free-text
 *    duplication of course description in the students table).
 *  - All output escaped with htmlspecialchars().
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_login();

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$old = ['student_id' => '', 'fullname' => '', 'email' => '', 'course_id' => ''];

// Load courses for the dropdown.
$courses = [];
$res = $conn->query('SELECT course_id, course_code, course_name FROM courses ORDER BY course_code');
while ($c = $res->fetch_assoc()) {
    $courses[] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {

    csrf_verify();

    $old['student_id'] = trim($_POST['student_id'] ?? '');
    $old['fullname']   = trim($_POST['fullname'] ?? '');
    $old['email']      = trim($_POST['email'] ?? '');
    $old['course_id']  = trim($_POST['course_id'] ?? '');

    // --- required field validation ---
    if ($old['student_id'] === '') $errors[] = 'Student ID is required.';
    if ($old['fullname'] === '')   $errors[] = 'Full name is required.';
    if ($old['email'] === '')      $errors[] = 'Email is required.';
    if ($old['course_id'] === '')  $errors[] = 'Course is required.';

    // --- format / data-type validation ---
    if ($old['student_id'] !== '' && !preg_match('/^[A-Za-z0-9\-]{3,50}$/', $old['student_id'])) {
        $errors[] = 'Student ID must be 3-50 letters, numbers or hyphens.';
    }
    if ($old['fullname'] !== '' && !preg_match("/^[A-Za-z .'\-]{2,100}$/", $old['fullname'])) {
        $errors[] = 'Full name contains invalid characters.';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address is not valid.';
    }
    if ($old['course_id'] !== '' && !ctype_digit($old['course_id'])) {
        $errors[] = 'Invalid course selection.';
    }

    // --- referential check: course must exist ---
    if ($old['course_id'] !== '' && ctype_digit($old['course_id'])) {
        $chk = $conn->prepare('SELECT 1 FROM courses WHERE course_id = ?');
        $chk->bind_param('i', $old['course_id']);
        $chk->execute();
        if ($chk->get_result()->num_rows === 0) {
            $errors[] = 'Selected course does not exist.';
        }
        $chk->close();
    }

    // --- uniqueness check for student_id ---
    if ($old['student_id'] !== '' && empty($errors)) {
        $dup = $conn->prepare('SELECT 1 FROM students WHERE student_id = ?');
        $dup->bind_param('s', $old['student_id']);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            $errors[] = 'That Student ID already exists.';
        }
        $dup->close();
    }

    // --- insert via prepared statement ---
    if (empty($errors)) {
        $stmt = $conn->prepare(
            'INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)'
        );
        $courseId = (int) $old['course_id'];
        $stmt->bind_param('sssi', $old['student_id'], $old['fullname'], $old['email'], $courseId);
        $stmt->execute();
        $stmt->close();

        header('Location: dashboard.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">

    <div class="navbar">
        <span class="brand">🎓 Student Records</span>
        <div class="nav-links">
            <a class="btn btn-sm btn-light" href="dashboard.php">&larr; Back to Dashboard</a>
        </div>
    </div>

    <div class="card">
        <h2>Add Student</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                Please fix the following:
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo e($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?php echo csrf_field(); ?>
            <label>Student ID</label>
            <input type="text" name="student_id" value="<?php echo e($old['student_id']); ?>" required maxlength="50">
            <label>Full Name</label>
            <input type="text" name="fullname" value="<?php echo e($old['fullname']); ?>" required maxlength="100">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo e($old['email']); ?>" required maxlength="100">
            <label>Course</label>
            <select name="course_id" required>
                <option value="">-- Select course --</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?php echo e($c['course_id']); ?>"
                        <?php echo ($old['course_id'] === $c['course_id']) ? 'selected' : ''; ?>>
                        <?php echo e($c['course_code'] . ' - ' . $c['course_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div>
                <button name="add">Add Student</button>
            </div>
        </form>
    </div>

</div>

</body>
</html>
