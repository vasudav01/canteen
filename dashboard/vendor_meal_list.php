<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* ---------- FETCH VENDOR MEALS (SAFE METHOD) ---------- */
$stmt = $conn->prepare("
    SELECT vm.meal_name, vm.meal_date, vm.start_time, vm.end_time, vm.price, vm.status
    FROM vendor_meals vm
    JOIN vendors v ON vm.vendor_id = v.id
    WHERE v.user_id = ?
    ORDER BY vm.meal_date DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($meal_name, $meal_date, $start_time, $end_time, $price, $status);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Meals</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .container {
            width: 80%;
            max-width: 900px;
            margin: 50px auto;
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #007bff;
            color: #fff;
        }

        tr:hover {
            background: #f1f1f1;
        }

        .actions {
            margin-top: 20px;
            text-align: center;
        }

        .actions a {
            display: inline-block;
            margin: 5px;
            padding: 10px 16px;
            text-decoration: none;
            color: #fff;
            font-weight: bold;
            border-radius: 5px;
        }

        .home { background: #28a745; }
        .add { background: #17a2b8; }

        .home:hover { background: #1e7e34; }
        .add:hover { background: #117a8b; }
    </style>
</head>

<body>

<div class="container">
    <h2>My Meals</h2>

    <table>
        <tr>
            <th>Meal</th>
            <th>Date</th>
            <th>Time</th>
            <th>Price</th>
            <th>Status</th>
        </tr>

        <?php while ($stmt->fetch()) { ?>
        <tr>
            <td><?= htmlspecialchars($meal_name) ?></td>
            <td><?= $meal_date ?></td>
            <td><?= $start_time ?> - <?= $end_time ?></td>
            <td>₹<?= number_format($price, 2) ?></td>
            <td><?= ucfirst($status) ?></td>
        </tr>
        <?php } ?>

        <?php if ($stmt->num_rows === 0) { ?>
        <tr>
            <td colspan="5">No meals added yet</td>
        </tr>
        <?php } ?>
    </table>

    <div class="actions">
        <a href="vendor.php" class="home">🏠 Home</a>
        <a href="vendor_meal_add.php" class="add">➕ Add Meal</a>
    </div>
</div>

</body>
</html>

<?php $stmt->close(); ?>
