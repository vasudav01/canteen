<?php
require 'admin.php';

$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE vendors SET password=? WHERE id=?");
    $stmt->bind_param("si", $password, $id);
    $stmt->execute();

    header("Location: vendor_list.php");
    exit;
}
?>

<h2>Reset Vendor Password</h2>

<form method="post">
    New Password: <input type="password" name="password" required><br><br>
    <button type="submit">Reset Password</button>
</form>
