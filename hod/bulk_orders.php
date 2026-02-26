<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* Fetch HOD employee record */
$stmt = $conn->prepare("
    SELECT id, is_hod, department
    FROM employees
    WHERE user_id=?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$hod = $stmt->get_result()->fetch_assoc();

if (!$hod || $hod['is_hod'] != 1) {
    die("Access denied: Not a HOD");
}

$department = $hod['department'];

/* Fetch pending bulk orders */
$stmt = $conn->prepare("
    SELECT 
        bo.*,
        u.name AS requested_by
    FROM bulk_orders bo
    JOIN employees e ON bo.requested_by_employee_id = e.id
    JOIN users u ON bo.requested_by_user_id = u.id
    WHERE bo.status = 'Pending HOD Approval'
    AND e.department = ?
    ORDER BY bo.created_at DESC
");
$stmt->bind_param("s", $department);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>HOD Bulk Order Approval</title>
<style>
body { font-family: Arial; background:#f4f6f8; }
.container {
    width:95%;
    margin:40px auto;
    background:#fff;
    padding:20px;
    border-radius:6px;
}
table {
    width:100%;
    border-collapse:collapse;
}
th, td {
    padding:10px;
    border:1px solid #ccc;
    text-align:center;
}
th {
    background:#2c3e50;
    color:#fff;
}
a.btn {
    padding:6px 10px;
    text-decoration:none;
    border-radius:4px;
    color:#fff;
}
.approve { background:#28a745; }
.reject { background:#dc3545; }
</style>
</head>

<body>

<div class="container">
<h2>Pending Bulk Orders (HOD Approval)</h2>

<table>
<tr>
    <th>Requested By</th>
    <th>Date</th>
    <th>Meal</th>
    <th>Shift</th>
    <th>Serving</th>
    <th>Reason</th>
    <th>Location</th>
    <th>Action</th>
</tr>

<?php while ($row = $orders->fetch_assoc()) { ?>
<tr>
    <td><?= htmlspecialchars($row['requested_by']) ?></td>
    <td><?= $row['order_date'] ?></td>
    <td><?= $row['meal_type'] ?></td>
    <td><?= $row['shift'] ?></td>
    <td><?= $row['serving_type'] ?></td>
    <td><?= htmlspecialchars($row['reason']) ?></td>
    <td><?= htmlspecialchars($row['work_location'] ?? '-') ?></td>
    <td>
        <a class="btn approve"
           href="bulk_order_action.php?id=<?= $row['id'] ?>&action=approve">
           Approve
        </a>
        <a class="btn reject"
           href="bulk_order_action.php?id=<?= $row['id'] ?>&action=reject">
           Reject
        </a>
    </td>
</tr>
<?php } ?>

</table>

<br>
<a href="../dashboard/employee.php">⬅ Back</a>
</div>

</body>
</html>
