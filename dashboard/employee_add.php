<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Prevent duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $_POST['email']);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        die("<p style='color:red'>Email already exists</p>");
    }

    $password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("
        INSERT INTO users 
        (employee_code, name, email, mobile, password_hash, user_type, status)
        VALUES (?, ?, ?, ?, ?, 'employee', 'active')
    ");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "sssss",
        $_POST['employee_code'],
        $_POST['name'],
        $_POST['email'],
        $_POST['mobile'],
        $password_hash
    );

    $stmt->execute();

    echo "<p style='color:green'>Employee login created successfully</p>";
}
?>

<h2>Add Employee</h2>

<form method="POST">

    Employee Code<br>
    <input type="text" name="employee_code"><br><br>

    Name<br>
    <input type="text" name="name" required><br><br>

    Email<br>
    <input type="email" name="email" required><br><br>

    Mobile<br>
    <input type="text" name="mobile"><br><br>

    Temporary Password<br>
    <input type="text" name="password" required><br><br>

    <button type="submit">Create Employee</button>
</form>
