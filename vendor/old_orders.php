<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* Default filters */
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-7 days'));
$to   = $_GET['to']   ?? date('Y-m-d');

$meal_type = $_GET['meal_type'] ?? '';
$status    = $_GET['status'] ?? '';
$serving   = $_GET['serving'] ?? '';

/* Base SQL */
$sql = "
SELECT 
    eo.order_date,
    u.name AS employee_name,
    eo.meal_type,
    eo.shift,
    eo.serving_type,
    eo.status,
    eo.ordered_at
FROM employee_orders eo
JOIN users u ON eo.user_id = u.id
WHERE eo.order_date < CURDATE()
AND eo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

/* Dynamic filters */
if ($meal_type) {
    $sql .= " AND eo.meal_type=?";
    $params[] = $meal_type;
    $types .= "s";
}
if ($status) {
    $sql .= " AND eo.status=?";
    $params[] = $status;
    $types .= "s";
}
if ($serving) {
    $sql .= " AND eo.serving_type=?";
    $params[] = $serving;
    $types .= "s";
}

$sql .= " ORDER BY eo.order_date DESC, eo.ordered_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Old Orders</title>
<style>
body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f6f8;
    margin: 0;
}
.header {
    background: #2c3e50;
    color: #fff;
    padding: 14px 20px;
}
.container {
    padding: 20px;
}
form {
    background: #fff;
    padding: 15px;
    margin-bottom: 20px;
}
input, select {
    padding: 6px;
    margin-right: 10px;
}
button {
    padding: 6px 12px;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}
th, td {
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}
th {
    background: #34495e;
    color: #fff;
}
.back {
    display: inline-block;
    margin-bottom: 15px;
    text-decoration: none;
    font-weight: bold;
    color: #007bff;
}
</style>
</head>

<body>

<div class="header">
    Old Orders (Read-Only)
</div>

<div class="container">

<a href="todays_orders.php" class="back">⬅ Back to Today’s Orders</a>

<form method="GET">
    From:
    <input type="date" name="from" value="<?= $from ?>" required>

    To:
    <input type="date" name="to" value="<?= $to ?>" required>

    <select name="meal_type">
        <option value="">All Meals</option>
        <option <?= $meal_type=='Breakfast'?'selected':'' ?>>Breakfast</option>
        <option <?= $meal_type=='Lunch'?'selected':'' ?>>Lunch</option>
        <option <?= $meal_type=='Dinner'?'selected':'' ?>>Dinner</option>
    </select>

    <select name="status">
        <option value="">All Status</option>
        <option <?= $status=='Booked'?'selected':'' ?>>Booked</option>
        <option <?= $status=='Ready'?'selected':'' ?>>Ready</option>
        <option <?= $status=='Collected'?'selected':'' ?>>Collected</option>
        <option <?= $status=='Out for delivery'?'selected':'' ?>>Out for delivery</option>
        <option <?= $status=='Delivered'?'selected':'' ?>>Delivered</option>
        <option <?= $status=='Cancelled'?'selected':'' ?>>Cancelled</option>
    </select>

    <select name="serving">
        <option value="">Serving</option>
        <option <?= $serving=='Canteen'?'selected':'' ?>>Canteen</option>
        <option <?= $serving=='Parcel'?'selected':'' ?>>Parcel</option>
    </select>

    <button type="submit">Filter</button>
</form>

<table>
<tr>
    <th>Date</th>
    <th>Employee</th>
    <th>Meal</th>
    <th>Shift</th>
    <th>Serving</th>
    <th>Status</th>
    <th>Ordered At</th>
</tr>

<?php if ($orders->num_rows === 0): ?>
<tr>
    <td colspan="7">No records found</td>
</tr>
<?php endif; ?>

<?php while ($row = $orders->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['order_date']) ?></td>
    <td><?= htmlspecialchars($row['employee_name']) ?></td>
    <td><?= htmlspecialchars($row['meal_type']) ?></td>
    <td><?= htmlspecialchars($row['shift']) ?></td>
    <td><?= htmlspecialchars($row['serving_type']) ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>
    <td><?= htmlspecialchars($row['ordered_at']) ?></td>
</tr>
<?php endwhile; ?>

</table>

</div>
</body>
</html>
