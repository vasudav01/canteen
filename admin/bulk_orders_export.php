<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* Filters (same as audit page) */
$from       = $_GET['from'] ?? date('Y-m-d');
$to         = $_GET['to'] ?? date('Y-m-d');
$status     = $_GET['status'] ?? '';
$department = $_GET['department'] ?? '';
$meal_type  = $_GET['meal_type'] ?? '';
$serving    = $_GET['serving_type'] ?? '';

$sql = "
SELECT 
    bo.*,
    u.name AS requested_by,
    e.department
FROM bulk_orders bo
JOIN users u ON bo.requested_by_user_id = u.id
JOIN employees e ON bo.requested_by_employee_id = e.id
WHERE bo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

if ($status) {
    $sql .= " AND bo.status=?";
    $params[] = $status;
    $types .= "s";
}
if ($department) {
    $sql .= " AND e.department LIKE ?";
    $params[] = "%$department%";
    $types .= "s";
}
if ($meal_type) {
    $sql .= " AND bo.meal_type=?";
    $params[] = $meal_type;
    $types .= "s";
}
if ($serving) {
    $sql .= " AND bo.serving_type=?";
    $params[] = $serving;
    $types .= "s";
}

$sql .= " ORDER BY bo.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* Excel headers */
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=bulk_orders_report.xls");

echo "Date\tEmployee\tDepartment\tMeal\tShift\tServing\tQuantity\tReason\tLocation\tStatus\n";

while ($row = $result->fetch_assoc()) {

    echo $row['order_date'] . "\t";
    echo $row['requested_by'] . "\t";
    echo $row['department'] . "\t";
    echo $row['meal_type'] . "\t";
    echo $row['shift'] . "\t";
    echo $row['serving_type'] . "\t";
    echo $row['quantity'] . "\t";
    echo str_replace(["\t", "\n"], " ", $row['reason']) . "\t";
    echo ($row['work_location'] ?? '-') . "\t";
    echo $row['status'] . "\n";
}

exit;
