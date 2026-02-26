<?php
session_start();
require_once("../config/db.php");

/* SECURITY */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* INPUT */
$meal   = $_GET['meal']   ?? '';
$action = $_GET['action'] ?? '';

$allowedMeals   = ['Breakfast', 'Lunch', 'Dinner'];
$allowedActions = ['ready', 'final'];

if (!in_array($meal, $allowedMeals) || !in_array($action, $allowedActions)) {
    die("Invalid request");
}

$today = date('Y-m-d');

/* =========================================================
   ACTION: MARK READY (Booked → Ready)
========================================================= */
if ($action === 'ready') {

    $stmt = $conn->prepare("
        UPDATE employee_orders
        SET status = 'Ready'
        WHERE order_date = ?
          AND meal_type = ?
          AND status = 'Booked'
    ");
    $stmt->bind_param("ss", $today, $meal);
    $stmt->execute();
}

/* =========================================================
   ACTION: FINAL (AUTO BASED ON SERVING TYPE)
   Parcel        → Delivered
   Eat at Canteen→ Completed
========================================================= */
if ($action === 'final') {

    /* Parcel Orders */
    $stmt = $conn->prepare("
        UPDATE employee_orders
        SET status = 'Delivered'
        WHERE order_date = ?
          AND meal_type = ?
          AND status = 'Ready'
          AND serving_type = 'Parcel'
    ");
    $stmt->bind_param("ss", $today, $meal);
    $stmt->execute();

    /* Eat at Canteen Orders */
    $stmt = $conn->prepare("
        UPDATE employee_orders
        SET status = 'Completed'
        WHERE order_date = ?
          AND meal_type = ?
          AND status = 'Ready'
          AND serving_type = 'Eat at Canteen'
    ");
    $stmt->bind_param("ss", $today, $meal);
    $stmt->execute();
}

header("Location: vendor.php");
exit;
