<?php
session_start();
require_once "../config/db.php";

/* Auth check */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* Validate inputs */
if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request");
}

$order_id = (int) $_GET['id'];
$action   = $_GET['action'];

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
    die("Access denied");
}

/* Fetch bulk order & verify department */
$stmt = $conn->prepare("
    SELECT bo.id, bo.status, e.department
    FROM bulk_orders bo
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    die("Order not found");
}

/* Only pending HOD approval allowed */
if ($order['status'] !== 'Pending HOD Approval') {
    die("Invalid order status");
}

/* Department match */
if ($order['department'] !== $hod['department']) {
    die("Unauthorized department access");
}

/* Perform action */
if ($action === 'approve') {

    $stmt = $conn->prepare("
        UPDATE bulk_orders
        SET status = 'Pending Admin Approval'
        WHERE id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

} elseif ($action === 'reject') {

    $stmt = $conn->prepare("
        UPDATE bulk_orders
        SET status = 'Rejected'
        WHERE id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

} else {
    die("Invalid action");
}

/* Redirect back */
header("Location: bulk_orders.php");
exit;
