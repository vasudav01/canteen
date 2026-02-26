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
$vendor = $stmt->get_result()->fetch_assoc();
$vendor_id = $vendor['id'];

$msg = "";

/* ADD or UPDATE meal */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $meal_type = $_POST['meal_type'];
    $menu      = $_POST['menu'];
    $price     = $_POST['price'];
    $status    = $_POST['status'];

    /* Check if meal already exists */
    $stmt = $conn->prepare("
        SELECT id FROM vendor_meals 
        WHERE vendor_id=? AND meal_type=?
    ");
    $stmt->bind_param("is", $vendor_id, $meal_type);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();

    if ($exists) {
        /* UPDATE */
        $stmt = $conn->prepare("
            UPDATE vendor_meals 
            SET menu=?, price=?, status=? 
            WHERE id=?
        ");
        $stmt->bind_param("sdsi", $menu, $price, $status, $exists['id']);
        $stmt->execute();
        $msg = "Meal updated successfully";
    } else {
        /* INSERT */
        $stmt = $conn->prepare("
            INSERT INTO vendor_meals 
            (vendor_id, meal_type, menu, price, status)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issds", $vendor_id, $meal_type, $menu, $price, $status);
        $stmt->execute();
        $msg = "Meal added successfully";
    }
}

/* Fetch vendor meals */
$stmt = $conn->prepare("
    SELECT * FROM vendor_meals 
    WHERE vendor_id=? 
    ORDER BY meal_type
");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$meals = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Vendor Meal Management</title>
<style>
body {
    font-family: Arial;
    background: #f4f6f8;
    margin: 0;
}
.header {
    background: #2c3e50;
    color: #fff;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
}
.container {
    padding: 20px;
}
.card {
    background: #fff;
    padding: 20px;
    border-radius: 6px;
    max-width: 600px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th, td {
    padding: 8px;
    border: 1px solid #ccc;
}
th {
    background: #f1f1f1;
}
button {
    padding: 8px 14px;
    background: #007bff;
    color: #fff;
    border: none;
    border-radius: 4px;
}
select, textarea, input {
    width: 100%;
    padding: 6px;
}
.msg {
    color: green;
}
</style>
</head>

<body>

<div class="header">
    <div>Vendor Meal Management</div>
    <a href="vendor.php" style="color:#fff;text-decoration:none;">⬅ Dashboard</a>
</div>

<div class="container">
    <div class="card">

        <h3>Add / Update Meal</h3>
        <?php if ($msg) echo "<p class='msg'>$msg</p>"; ?>

        <form method="POST">
            <label>Meal Type</label>
            <select name="meal_type" required>
                <option value="">Select</option>
                <option>Breakfast</option>
                <option>Lunch</option>
                <option>Dinner</option>
            </select><br><br>

            <label>Menu</label>
            <textarea name="menu" required></textarea><br><br>

            <label>Price</label>
            <input type="number" step="0.01" name="price" required><br><br>

            <label>Status</label>
            <select name="status">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select><br><br>

            <button type="submit">Save Meal</button>
        </form>

        <h3 style="margin-top:30px;">Configured Meals</h3>

        <table>
            <tr>
                <th>Meal</th>
                <th>Menu</th>
                <th>Price</th>
                <th>Status</th>
            </tr>

            <?php while ($row = $meals->fetch_assoc()) { ?>
            <tr>
                <td><?= $row['meal_type'] ?></td>
                <td><?= nl2br(htmlspecialchars($row['menu'])) ?></td>
                <td><?= $row['price'] ?></td>
                <td><?= ucfirst($row['status']) ?></td>
            </tr>
            <?php } ?>
        </table>

    </div>
</div>

</body>
</html>
