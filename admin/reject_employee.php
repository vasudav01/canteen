<?php
session_start();
require_once "../config/db.php";

if ($_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id']);

/* Soft reject (recommended) */
$conn->query("
    UPDATE users
    SET status='inactive'
    WHERE id=$id AND user_type='employee'
");

header("Location: pending_employees.php");
exit;
