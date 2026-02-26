<?php
session_start();
require_once "../config/db.php";

/* =========================
   SECURITY
========================= */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: guest_orders.php");
    exit;
}

$id     = (int)$_POST['id'];
$status = $_POST['status'];
$today  = date('Y-m-d');

/* =========================
   ALLOWED STATUS
========================= */
$allowed = ['Ready','Completed'];
if (!in_array($status, $allowed)) {
    die("Invalid status");
}

/* =========================
   UPDATE ONLY TODAY ORDER
========================= */
$stmt = $conn->prepare("
    UPDATE guest_orders
    SET status = ?
    WHERE id = ?
    AND order_date = ?
");

if (!$stmt) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("sis", $status, $id, $today);
$stmt->execute();

$stmt->close();

header("Location: guest_orders.php");
exit;
