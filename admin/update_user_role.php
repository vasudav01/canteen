<?php
session_start();
require_once "../config/db.php";

/* Only Admin can do this */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$user_id   = (int)$_POST['user_id'];
$user_type = $_POST['user_type'];

$allowed = ['admin','vendor','employee'];
if (!in_array($user_type, $allowed)) {
    die("Invalid role");
}

$stmt = $conn->prepare("
    UPDATE users
    SET user_type = ?
    WHERE id = ?
");
$stmt->bind_param("si", $user_type, $user_id);
$stmt->execute();

header("Location: employees_list.php");
exit;
