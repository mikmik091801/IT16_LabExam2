<?php
/**
 * dashboard.php
 * Protected page listing students.
 *
 * Fixes applied:
 *  - require_login() enforces authentication AND calls exit() on failure
 *    (the original used header() with no exit, so the page still rendered).
 *  - All dynamic output escaped with htmlspecialchars() to stop stored XSS.
 *  - Delete action is now a POST form carrying a CSRF token (was a GET link).
 *  - Course data read from the normalized courses table via a JOIN.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_login();

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">

    <div class="navbar">
        <span class="brand">🎓 Student Records</span>
        <div class="nav-links">
            <span style="color:#64748b;">Welcome, <strong><?php echo e($_SESSION['user']); ?></strong></span>
            <a class="btn btn-sm" href="add_student.php">+ Add Student</a>
            <a class="btn btn-sm btn-light" href="logout.php">Logout</a>
        </div>
    </div>

    <div class="card">
        <h3>Student List</h3>
        <div class="table-wrap">
        <table>
        <tr>
            <th>ID</th>
            <th>Student ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Course</th>
            <th>Action</th>
        </tr>

<?php
$sql = 'SELECT s.id, s.student_id, s.fullname, s.email,
               c.course_code, c.course_name
        FROM students s
        LEFT JOIN courses c ON s.course_id = c.course_id
        ORDER BY s.id';
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()):
    $courseLabel = trim(($row['course_code'] ?? '') . ' - ' . ($row['course_name'] ?? ''), ' -');
?>
<tr>
    <td><?php echo e($row['id']); ?></td>
    <td><?php echo e($row['student_id']); ?></td>
    <td><?php echo e($row['fullname']); ?></td>
    <td><?php echo e($row['email']); ?></td>
    <td><?php echo e($courseLabel); ?></td>
    <td>
        <form method="POST" action="delete_student.php"
              onsubmit="return confirm('Delete this student?');" style="margin:0;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo e($row['id']); ?>">
            <button type="submit" class="btn-danger btn-sm">Delete</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>

        </table>
        </div>
    </div>

</div>

</body>
</html>
