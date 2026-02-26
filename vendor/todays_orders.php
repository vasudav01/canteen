<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* Get vendor_id */
$stmt = $conn->prepare("SELECT id FROM vendors WHERE user_id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$vendor_id = $stmt->get_result()->fetch_assoc()['id'];

/* Fetch today's orders */
$stmt = $conn->prepare("
    SELECT eo.*, u.name AS employee_name
    FROM employee_orders eo
    JOIN users u ON eo.user_id = u.id
    WHERE eo.order_date = CURDATE()
    ORDER BY eo.created_at ASC
");
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Today's Orders</title>
<style>
body { font-family: Arial; background:#f4f6f8; }
table { border-collapse: collapse; width: 100%; background:#fff; }
th, td { padding: 10px; border:1px solid #ccc; text-align:center; }
th { background:#2c3e50; color:#fff; }
a.button {
    padding:6px 10px;
    background:#007bff;
    color:#fff;
    text-decoration:none;
    border-radius:4px;
}
.status {
    font-weight:bold;
}
</style>
</head>

<body>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
    <h2>Today's Orders</h2>

    <div>
        <a href="../dashboard/vendor.php" style="
            padding:6px 12px;
            background:#2c3e50;
            color:#fff;
            text-decoration:none;
            border-radius:4px;
            margin-right:8px;
        ">🏠 Home</a>

        <a href="old_orders.php" style="
            padding:6px 12px;
            background:#007bff;
            color:#fff;
            text-decoration:none;
            border-radius:4px;
        ">📁 Old Orders</a>
    </div>
</div>


<table>
<tr>
    <th>Employee</th>
    <th>Meal</th>
    <th>Shift</th>
    <th>Serving</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while ($row = $orders->fetch_assoc()) { ?>
<tr>
    <td><?= htmlspecialchars($row['employee_name']) ?></td>
    <td><?= $row['meal_type'] ?></td>
    <td><?= $row['shift'] ?></td>
    <td><?= $row['serving_type'] ?></td>
    <td class="status"><?= $row['status'] ?></td>
    <td>
<?php
$status = $row['status'];
$serving = $row['serving_type'];

if ($status === 'Booked') {
    ?>
    <a class="button" href="update_order_status.php?id=<?= $row['id'] ?>&action=ready">
        Mark Ready
    </a>
    <?php

} elseif ($status === 'Ready' && $serving === 'Canteen') {
    ?>
    <a class="button" href="update_order_status.php?id=<?= $row['id'] ?>&action=collected">
        Collected
    </a>
    <?php

} elseif ($status === 'Ready' && $serving === 'Parcel') {
    ?>
    <a class="button" href="update_order_status.php?id=<?= $row['id'] ?>&action=out_for_delivery">
        Out for Delivery
    </a>
    <?php

} elseif ($status === 'Out for delivery') {
    ?>
    <a class="button" href="update_order_status.php?id=<?= $row['id'] ?>&action=delivered">
        Delivered
    </a>
    <?php

} else {
    echo "—";
}
?>
</td>


</tr>
<?php } ?>

</table>

<br>
<a href="../auth/logout.php">Logout</a>

</body>
</html>
