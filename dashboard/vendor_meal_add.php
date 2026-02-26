<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* ---------- GET VENDOR ID (SAFE METHOD) ---------- */
$stmt = $conn->prepare("SELECT id FROM vendors WHERE user_id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($vendor_id);
$stmt->fetch();
$stmt->close();

if (!$vendor_id) {
    die("Vendor record not found");
}

$message = '';

/* ---------- INSERT MEAL ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $conn->prepare("
        INSERT INTO vendor_meals
        (vendor_id, meal_name, meal_date, start_time, end_time, price)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "issssd",
        $vendor_id,
        $_POST['meal_name'],
        $_POST['meal_date'],
        $_POST['start_time'],
        $_POST['end_time'],
        $_POST['price']
    );

    $stmt->execute();
    $stmt->close();

    $message = "Meal added successfully";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Meal</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }
        .container {
            width: 420px;
            margin: 60px auto;
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h2 { text-align: center; }
        label { font-weight: bold; }
        input {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 15px;
        }
        .links {
            text-align: center;
            margin-top: 15px;
        }
        .links a {
            margin: 5px;
            padding: 10px 14px;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .home { background: #28a745; }
        .list { background: #17a2b8; }
    </style>
</head>

<body>

<div class="container">
    <h2>Add Meal</h2>

    <?php if ($message): ?>
        <div class="success"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Meal Name</label>
        <input type="text" name="meal_name" required>

        <label>Date</label>
        <input type="date" name="meal_date" required>

        <label>Start Time</label>
        <input type="time" name="start_time" required>

        <label>End Time</label>
        <input type="time" name="end_time" required>

        <label>Price</label>
        <input type="number" step="0.01" name="price" required>

        <button type="submit">➕ Add Meal</button>
    </form>

    <div class="links">
        <a href="vendor.php" class="home">🏠 Home</a>
        <a href="vendor_meal_list.php" class="list">📋 View Meals</a>
    </div>
</div>

</body>
</html>
