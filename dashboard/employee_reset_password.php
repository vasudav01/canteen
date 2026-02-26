<?php
session_start();
require_once("../config/db.php");

if ($_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("
        UPDATE users
        SET password=?, updated_at=NOW()
        WHERE id=?
    ");
    $stmt->bind_param("si", $hash, $id);
    $stmt->execute();

    echo "<p style='color:green'>Password reset successful</p>";
}
?>

<h2>Reset Password</h2>

<form method="POST">
    New Password<br>
    <input type="text" name="password" required><br><br>

    <button type="submit">Reset</button>
</form>
