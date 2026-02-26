<?php
session_start();
require_once "../config/db.php";

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* =========================
   FETCH EMPLOYEE DETAILS
========================= */
$stmt = $conn->prepare("
    SELECT id, department, is_hod, hod_id
    FROM employees
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();

if (!$emp) {
    die("Employee profile not found.");
}

$employee_id = $emp['id'];
$is_hod      = (int)$emp['is_hod'];
$hod_id      = $emp['hod_id'];

/* =========================
   FETCH & VALIDATE INPUT
========================= */
$order_date   = $_POST['order_date'] ?? '';
$meal_type    = $_POST['meal_type'] ?? '';
$shift        = $_POST['shift'] ?? '';
$serving_type = $_POST['serving_type'] ?? '';
$reason       = trim($_POST['reason'] ?? '');
$work_location = trim($_POST['work_location'] ?? '');
$employees    = $_POST['employees'] ?? [];

if (!$order_date || !$meal_type || !$shift || !$serving_type) {
    die("Missing required fields.");
}

if ($serving_type === 'Parcel' && !$work_location) {
    die("Work location is mandatory for parcel orders.");
}

if (!$reason) {
    die("Reason for bulk order is mandatory.");
}

if (!is_array($employees) || count($employees) === 0) {
    die("Select at least one employee for bulk order.");
}

/* =========================
   SET INITIAL STATUS
========================= */
if ($is_hod === 1) {
    $status = 'Pending Admin Approval';
} else {
    $status = 'Pending HOD Approval';
}

/* =========================
   INSERT INTO BULK_ORDERS
========================= */
$stmt = $conn->prepare("
    INSERT INTO bulk_orders
    (
        requested_by_user_id,
        requested_by_employee_id,
        order_date,
        meal_type,
        shift,
        serving_type,
        reason,
        work_location,
        status
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "iisssssss",
    $user_id,
    $employee_id,
    $order_date,
    $meal_type,
    $shift,
    $serving_type,
    $reason,
    $work_location,
    $status
);

if (!$stmt->execute()) {
    die("Bulk order insert failed: " . $stmt->error);
}

$bulk_order_id = $conn->insert_id;

/* =========================
   INSERT EMPLOYEES LIST
========================= */
$stmt = $conn->prepare("
    INSERT INTO bulk_order_employees
    (bulk_order_id, employee_id)
    VALUES (?, ?)
");

foreach ($employees as $emp_id) {
    $emp_id = (int)$emp_id;
    $stmt->bind_param("ii", $bulk_order_id, $emp_id);
    $stmt->execute();
}

/* =========================
   SUCCESS MESSAGE
========================= */
if ($is_hod === 1) {
    $msg = "✅ Bulk order submitted and sent to Admin for approval.";
} else {
    $msg = "✅ Bulk order submitted and sent to HOD for approval.";
}

echo "<p style='color:green; font-weight:bold;'>$msg</p>";
echo '<br><a href="bulk_order.php">⬅ Back to Bulk Order</a>';
