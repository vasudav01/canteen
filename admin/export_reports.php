<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* Defaults */
$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

/* Enforce max 90 days */
if (strtotime($to) - strtotime($from) > 90 * 24 * 60 * 60) {
    die("Date range cannot exceed 90 days");
}

/* Filters */
$meal_type = $_GET['meal_type'] ?? '';
$status    = $_GET['status'] ?? '';
$serving   = $_GET['serving'] ?? '';
$shift     = $_GET['shift'] ?? '';
$employee  = $_GET['employee'] ?? '';

/* BASE SQL — MUST MATCH reports.php EXACTLY */
$sql = "
SELECT 
    eo.order_date,
    u.name AS employee_name,
    eo.meal_type,
    eo.shift,
    eo.serving_type,
    eo.status,
    eo.created_at
FROM employee_orders eo
JOIN users u ON eo.user_id = u.id
WHERE eo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

/* Dynamic filters */
if ($meal_type) {
    $sql .= " AND eo.meal_type=?";
    $params[] = $meal_type;
    $types .= "s";
}
if ($status) {
    $sql .= " AND eo.status=?";
    $params[] = $status;
    $types .= "s";
}
if ($serving) {
    $sql .= " AND eo.serving_type=?";
    $params[] = $serving;
    $types .= "s";
}
if ($shift) {
    $sql .= " AND eo.shift=?";
    $params[] = $shift;
    $types .= "s";
}
if ($employee) {
    $sql .= " AND u.name LIKE ?";
    $params[] = "%$employee%";
    $types .= "s";
}

$sql .= " ORDER BY eo.order_date DESC, eo.created_at DESC";

/* Prepare */
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL PREPARE ERROR: " . $conn->error);
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* EXCEL HEADERS */
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=order_reports_" . date('Ymd_His') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

/* OUTPUT TABLE */
echo "<table border='1'>";
echo "<tr>
        <th>Date</th>
        <th>Employee</th>
        <th>Meal</th>
        <th>Shift</th>
        <th>Serving</th>
        <th>Status</th>
        <th>Ordered At</th>
      </tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>{$row['order_date']}</td>
            <td>{$row['employee_name']}</td>
            <td>{$row['meal_type']}</td>
            <td>{$row['shift']}</td>
            <td>{$row['serving_type']}</td>
            <td>{$row['status']}</td>
            <td>{$row['created_at']}</td>
          </tr>";
}

echo "</table>";
exit;
