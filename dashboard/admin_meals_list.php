<?php
require 'admin_auth.php';

$result = $conn->query("SELECT * FROM meals ORDER BY id DESC");
?>

<h2>Meals List</h2>

<a href="admin_meals_add.php">➕ Add New Meal</a>

<table border="1" cellpadding="8" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Meal Name</th>
        <th>Start</th>
        <th>End</th>
        <th>Cutoff</th>
        <th>Price</th>
        <th>Status</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?= $row['id']; ?></td>
            <td><?= $row['meal_name']; ?></td>
            <td><?= $row['start_time']; ?></td>
            <td><?= $row['end_time']; ?></td>
            <td><?= $row['cutoff_time']; ?></td>
            <td><?= $row['base_price']; ?></td>
            <td><?= $row['is_active'] ? 'Active' : 'Inactive'; ?></td>
        </tr>
    <?php } ?>
</table>
