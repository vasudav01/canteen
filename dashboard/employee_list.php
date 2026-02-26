<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$result = $conn->query("
    SELECT id, employee_code, name, email, mobile, status 
    FROM users 
    WHERE user_type='employee'
    ORDER BY id DESC
");
?>

<h2>Manage Employees</h2>

<table border="1" cellpadding="8" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Employee Code</th>
        <th>Name</th>
        <th>Email</th>
        <th>Mobile</th>
        <th>Status</th>
    </tr>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= $row['employee_code'] ?: '-' ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= $row['mobile'] ?: '-' ?></td>
                <td><?= ucfirst($row['status']) ?></td>
                <td>
    <a href="employee_edit.php?id=<?= $row['id'] ?>">✏ Edit</a> |
    <a href="employee_password_reset.php?id=<?= $row['id'] ?>">🔑 Reset Password</a> |
    <a href="employee_toggle.php?id=<?= $row['id'] ?>">
        <?= $row['status'] === 'active' ? '🚫 Disable' : '✅ Enable' ?>
    </a>
</td>

            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="6" align="center">No employees found</td>
        </tr>
    <?php endif; ?>
</table>

<br>
<a href="admin.php">⬅ Back to Admin Dashboard</a>
