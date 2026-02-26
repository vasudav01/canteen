<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request");
}

$bulk_id = (int)$_GET['id'];
$action  = $_GET['action'];

if ($action === 'approve') {
    $status = 'Sent to Vendor';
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

header("Location: bulk_orders.php");
exit;
