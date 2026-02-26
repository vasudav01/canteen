<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* Fetch HOD employee details */
$stmt = $conn->prepare("
    SELECT id, department, is_hod
    FROM employees
    WHERE user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$hod = $stmt->get_result()->fetch_assoc();

if (!$hod || $hod['is_hod'] != 1) {
    die("Access denied. HOD only.");
}

$department = $hod['department'];

/* Fetch pending bulk orders */
$stmt = $conn->prepare("
    SELECT bo.*, u.name AS requested_by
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
<title>HOD Bulk Order Approvals</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f8;
}

/* ===== Branding Header ===== */
.header {
    background: #ffffff;
    padding: 12px;
    text-align: center;
    border-bottom: 1px solid #ddd;
}

.header img {
    max-height: 48px;
}

/* ===== Page Container ===== */
.container {
    padding: 16px;
}

h2 {
    margin-top: 10px;
    font-size: 18px;
    text-align: center;
}

/* ===== Table ===== */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    min-width: 900px;
}

th, td {
    padding: 10px;
    border: 1px solid #ccc;
    text-align: center;
    font-size: 14px;
}

th {
    background: #2c3e50;
    color: #fff;
}

/* ===== Buttons ===== */
a.btn {
    display: inline-block;
    padding: 6px 10px;
    color: #fff;
    border-radius: 4px;
    text-decoration: none;
    font-weight: bold;
    font-size: 13px;
}

.approve { background: #28a745; }
.reject  { background: #dc3545; }

/* ===== Back Link ===== */
.back-link {
    display: block;
    margin-top: 16px;
    text-align: center;
    text-decoration: none;
    font-weight: bold;
    color: #333;
}
</style>
</head>

<body>

<!-- 🔷 LOGO HEADER -->
<div class="header">
    <img src="../assets/dblogo.png" alt="Company Logo">
</div>

<div class="container">

<h2>Pending Bulk Orders (HOD Approval)</h2>

<div class="table-wrap">
<table>
<tr>
    <th>Requested By</th>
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
    <td><?= date('d-m-Y', strtotime($row['order_date'])) ?></td>
    <td><?= htmlspecialchars($row['meal_type']) ?></td>
    <td><?= htmlspecialchars($row['shift']) ?></td>
    <td><?= htmlspecialchars($row['serving_type']) ?></td>
    <td><?= $row['work_location'] ?: '—' ?></td>
    <td><?= htmlspecialchars($row['reason']) ?></td>
    <td><?= $cnt ?></td>
    <td>
        <a class="btn approve"
           href="hod_bulk_action.php?id=<?= $row['id'] ?>&action=approve">
           Approve
        </a>
        <a class="btn reject"
           href="hod_bulk_action.php?id=<?= $row['id'] ?>&action=reject"
           onclick="return confirm('Reject this bulk order?')">
           Reject
        </a>
    </td>
</tr>
<?php } ?>
</table>
</div>

<a class="back-link" href="../dashboard/employee.php">⬅ Back to Dashboard</a>

</div>
</body>
</html>
