<?php
require 'admin_auth.php'; // protects page + loads DB
?>

<form method="POST">
    <input name="meal_name" placeholder="Meal Name" required>
    <input type="time" name="start_time" required>
    <input type="time" name="end_time" required>
    <input type="time" name="cutoff_time" required>
    <input type="number" step="0.01" name="base_price" required>

    <select name="is_active">
        <option value="1">Active</option>
        <option value="0">Inactive</option>
    </select>

    <button type="submit">Add Meal</button>
</form>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $conn->prepare("
        INSERT INTO meals
        (meal_name, start_time, end_time, cutoff_time, base_price, is_active)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssdi",
        $_POST['meal_name'],
        $_POST['start_time'],
        $_POST['end_time'],
        $_POST['cutoff_time'],
        $_POST['base_price'],
        $_POST['is_active']
    );

    $stmt->execute();
    header("Location: admin_meals_list.php");
exit;

}
?>
