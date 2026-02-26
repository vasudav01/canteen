<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* Fetch bulk orders pending admin approval */
$stmt = $conn->prepare("
    SELECT 
        bo.*, 
        u.name AS requested_by,
        e.department
    FROM bulk_orders bo
    JOIN users u ON bo.requested_by_user_id = u.id
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.status = 'Pending Admin Approval'
    ORDER BY bo.created_at DESC
");
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Bulk Order Approvals</title>
<style>
body { font-family: Arial; background:#f4f6f8; }
.container { padding:20px; }
table { width:100%; border-collapse:collapse; background:#fff; }
th, td { padding:10px; border:1px solid #ccc; text-align:center; }
th { background:#2c3e50; color:#fff; }
a.btn {
    padding:6px 10px;
    color:#fff;
    border-radius:4px;
    text-decoration:none;
    font-weight:bold;
}
.approve { background:#28a745; }
.reject  { background:#dc3545; }
</style>
</head>

<body>
<div class="container">

<h2>Bulk Orders – Admin Approval</h2>

<table>
<tr>
    <th>Requested By</th>
    <th>Department</th>
    <th>Date</th>
    <th>Meal</th>
    <th>Shift</th>
    <th>Serving</th>
    <th>Location</th>
    <th>Reason</th>
    <th>Employees</th>
    <th>Action</th>
</tr>

<?php while ($row = $orders->fetch_assoc()) {

    $cnt = $conn->query("
        SELECT COUNT(*) AS c
        FROM bulk_order_employees
        WHERE bulk_order_id = {$row['id']}
    ")->fetch_assoc()['c'];
?>
<tr>
    <td><?= htmlspecialchars($row['requested_by']) ?></td>
    <td><?= htmlspecialchars($row['department']) ?></td>
    <td><?= $row['order_date'] ?></td>
    <td><?= $row['meal_type'] ?></td>
    <td><?= $row['shift'] ?></td>
    <td><?= $row['serving_type'] ?></td>
    <td><?= $row['work_location'] ?: '—' ?></td>
    <td><?= htmlspecialchars($row['reason']) ?></td>
    <td><?= $cnt ?></td>
    <td>
        <a class="btn approve"
           href="bulk_order_action.php?id=<?= $row['id'] ?>&action=approve">
           Send to Vendor
        </a>
        <a class="btn reject"
           href="bulk_order_action.php?id=<?= $row['id'] ?>&action=reject"
           onclick="return confirm('Reject this bulk order?')">
           Reject
        </a>
    </td>
</tr>
<?php } ?>

</table>

<br>
<a href="../dashboard/admin.php">⬅ Back to Dashboard</a>

</div>
</body>
</html>
