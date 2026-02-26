<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request");
}

$order_id = intval($_GET['id']);
$action   = $_GET['action'];
$meal     = $_GET['meal'] ?? null;
$type     = $_GET['type'] ?? 'all';

switch ($action) {

    case 'ready':
        $sql = "
            UPDATE employee_orders 
            SET status='Ready',
                ready_at=NOW()
            WHERE id=?
        ";
        break;

    case 'collected':
        $sql = "
            UPDATE employee_orders 
            SET status='Collected',
                collected_at=NOW()
            WHERE id=?
        ";
        break;

    case 'out_for_delivery':
        $sql = "
            UPDATE employee_orders 
            SET status='Out for delivery'
            WHERE id=?
        ";
        break;

    case 'delivered':
        $sql = "
            UPDATE employee_orders 
            SET status='Delivered',
                delivered_at=NOW()
            WHERE id=?
        ";
        break;

    default:
        die("Invalid action");
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();

/* Redirect back properly */
if ($meal) {
    header("Location: manage_today_orders.php?meal=" . urlencode($meal) . "&type=" . urlencode($type));
} else {
    header("Location: todays_orders.php");
}
exit;
