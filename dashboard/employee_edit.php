<?php
session_start();
require_once("../config/db.php");

if ($_SESSION['user_type'] !== 'admin') exit;

$id = (int)$_GET['id'];

$user = $conn->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("
        UPDATE users SET name=?, email=?, mobile=? WHERE id=?
    ");
    $stmt->bind_param("sssi",
        $_POST['name'],
        $_POST['email'],
        $_POST['mobile'],
        $id
    );
    $stmt->execute();
    header("Location: employee_list.php");
}
?>

<h2>Edit Employee</h2>

<form method="POST">
    Name:<br>
    <input name="name" value="<?= $user['name'] ?>"><br><br>

    Email:<br>
    <input name="email" value="<?= $user['email'] ?>"><br><br>

    Mobile:<br>
    <input name="mobile" value="<?= $user['mobile'] ?>"><br><br>

    <button type="submit">Update</button>
</form>
