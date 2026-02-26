<?php
session_start();
require_once("../config/db.php");

if ($_SESSION['user_type'] !== 'admin') exit;

$id = (int)$_GET['id'];

$conn->query("
    UPDATE users 
    SET status = IF(status='active','inactive','active') 
    WHERE id=$id
");

header("Location: employee_list.php");
