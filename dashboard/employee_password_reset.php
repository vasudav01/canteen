<?php
session_start();
require_once("../config/db.php");

if ($_SESSION['user_type'] !== 'admin') exit;

$id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("
        UPDATE users SET password_hash=? WHERE id=?
    ");
    $stmt->bind_param("si", $hash, $id);
    $stmt->execute();

    header("Location: employee_list.php");
}
?>

<h2>Reset Employee Password</h2>

<form method="POST">
    New Password:<br>
    <input type="password" name="password" required><br><br>
    <button type="submit">Reset</button>
</form>
