<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = $_POST['old_password'];
    $new = $_POST['new_password'];

    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id=?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!password_verify($old, $user['password_hash'])) {
        $msg = "Old password is incorrect";
    } else {
        $new_hash = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            UPDATE users SET password_hash=?, updated_at=NOW()
            WHERE id=?
        ");
        $stmt->bind_param("si", $new_hash, $_SESSION['user_id']);
        $stmt->execute();

        $msg = "Password changed successfully";
    }
}
?>

<h2>Change Password</h2>

<?php if ($msg) echo "<p>$msg</p>"; ?>

<form method="POST">
    <input type="password" name="old_password" placeholder="Old Password" required><br><br>
    <input type="password" name="new_password" placeholder="New Password" required><br><br>
    <button type="submit">Update Password</button>
</form>

<a href="employee.php">⬅ Back</a>
