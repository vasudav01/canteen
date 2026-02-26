<?php
require 'admin.php';

$result = $conn->query("
    SELECT u.id, u.name, u.mobile, u.is_approved, e.employee_code, e.department
    FROM users u
    JOIN employees e ON u.id = e.user_id
    WHERE u.user_type='employee'
");

if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE users SET is_approved=1 WHERE id=$id");
    header("Location: employee_approve.php");
}
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE users SET status='inactive' WHERE id=$id");
    header("Location: employee_approve.php");
}
?>

<h2>Employee Approval</h2>

<table border="1" cellpadding="8">
<tr>
    <th>Employee Code</th>
    <th>Name</th>
    <th>Department</th>
    <th>Mobile</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while ($row = $result->fetch_assoc()) { ?>
<tr>
    <td><?= $row['employee_code'] ?></td>
    <td><?= $row['name'] ?></td>
    <td><?= $row['department'] ?></td>
    <td><?= $row['mobile'] ?></td>
    <td><?= $row['is_approved'] ? 'Approved' : 'Pending' ?></td>
    <td>
        <?php if (!$row['is_approved']) { ?>
            <a href="?approve=<?= $row['id'] ?>">Approve</a> |
            <a href="?reject=<?= $row['id'] ?>">Reject</a>
        <?php } else { ?>
            —
        <?php } ?>
    </td>
</tr>
<?php } ?>
</table>

<a href="admin.php">⬅ Back to Admin</a>
