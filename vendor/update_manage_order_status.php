<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$meal = $_GET['meal'] ?? '';
$action = $_GET['action'] ?? '';

if ($id <= 0 || empty($meal)) {
    header("Location: ../dashboard/vendor.php");
    exit;
}

/* =========================
   MAP ACTION → STATUS
========================= */
$statusMap = [
    'ready'              => 'Ready',
    'collected'          => 'Collected',
    'completed'          => 'Completed',
    'out_for_delivery'   => 'Out for delivery',
    'delivered'          => 'Delivered'
];

if (!isset($statusMap[$action])) {
    header("Location: manage_today_orders.php?meal=" . urlencode($meal));
    exit;
}

$newStatus = $statusMap[$action];

/* =========================
   UPDATE STATUS
========================= */
$stmt = $conn->prepare("
    UPDATE employee_orders
    SET status = ?
    WHERE id = ?
");
$stmt->bind_param("si", $newStatus, $id);
$stmt->execute();

header("Location: manage_today_orders.php?meal=" . urlencode($meal));
exit;
