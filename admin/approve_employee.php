<?php
session_start();
require_once "../config/db.php";

if ($_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id']);

$conn->query("
    UPDATE users
    SET is_approved=1, status='active'
    WHERE id=$id AND user_type='employee'
");

header("Location: pending_employees.php");
exit;
