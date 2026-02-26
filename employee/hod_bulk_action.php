<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request");
}

$bulk_id = (int)$_GET['id'];
$action  = $_GET['action'];

/* Validate HOD */
$stmt = $conn->prepare("
    SELECT is_hod
    FROM employees
    WHERE user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$is_hod = $stmt->get_result()->fetch_assoc()['is_hod'] ?? 0;

if ($is_hod != 1) {
    die("Unauthorized");
}

/* Update status */
if ($action === 'approve') {
    $status = 'Pending Admin Approval';
}
elseif ($action === 'reject') {
    $status = 'Rejected';
}
else {
    die("Invalid action");
}

$stmt = $conn->prepare("
    UPDATE bulk_orders
    SET status = ?
    WHERE id = ?
");
$stmt->bind_param("si", $status, $bulk_id);
$stmt->execute();

header("Location: hod_bulk_orders.php");
exit;
