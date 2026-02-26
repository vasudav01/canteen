<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$msg = "";

if (isset($_POST['save'])) {

    $employee_code = trim($_POST['employee_code']); // REQUIRED
    $name          = trim($_POST['name']);
    $email         = trim($_POST['email']);
    $mobile        = trim($_POST['mobile']);
    $department    = trim($_POST['department']);
    $designation   = trim($_POST['designation']);
    $doj           = $_POST['doj'];
    $status        = $_POST['status'];

    /* BASIC VALIDATION */
    if (!$employee_code || !$name || !$email) {
        $msg = "❌ Employee Code, Name and Email are required";
    } else {

        /* DUPLICATE CHECK (EMP CODE OR EMAIL) */
        $check = $conn->prepare("
            SELECT u.id
            FROM users u
            JOIN employees e ON u.id = e.user_id
            WHERE u.email = ? OR e.employee_code = ?
        ");
        $check->bind_param("ss", $email, $employee_code);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $msg = "❌ Employee Code or Email already exists";
        } else {

            $password = password_hash("Welcome@123", PASSWORD_BCRYPT);

            /* INSERT INTO USERS */
            $u = $conn->prepare("
                INSERT INTO users
                (name, email, mobile, password_hash, user_type, status, is_approved, created_at)
                VALUES (?, ?, ?, ?, 'employee', ?, 1, NOW())
            ");
            $u->bind_param("sssss", $name, $email, $mobile, $password, $status);
            $u->execute();

            $user_id = $conn->insert_id;

            /* INSERT INTO EMPLOYEES */
            $e = $conn->prepare("
                INSERT INTO employees
                (user_id, employee_code, department, designation, date_of_joining)
                VALUES (?, ?, ?, ?, ?)
            ");
            $e->bind_param("issss", $user_id, $employee_code, $department, $designation, $doj);
            $e->execute();

            $msg = "✅ Employee added successfully (Default Password: Welcome@123)";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Employee</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body {
    font-family: Arial, sans-serif;
    background:#f1f5f9;
}
.container {
    max-width:600px;
    margin:30px auto;
    background:#fff;
    padding:20px;
    border-radius:8px;
}
input, select, button {
    width:100%;
    padding:10px;
    margin-top:10px;
}
button {
    background:#198754;
    color:#fff;
    border:none;
    font-weight:bold;
}
.msg {
    margin-top:15px;
    font-weight:bold;
}
small {
    color:#666;
}
</style>
</head>

<body>

<div class="container">
    <h2>➕ Add Employee</h2>
    <a href="employees_list.php">⬅ Back</a>

    <form method="post">

        <!-- EMPLOYEE CODE (MANDATORY) -->
        <input name="employee_code" placeholder="Employee Code (Emp ID)" required>
        <small>Must be unique</small>

        <input name="name" placeholder="Employee Name" required>
        <input name="email" type="email" placeholder="Email" required>
        <input name="mobile" placeholder="Mobile">
        <input name="department" placeholder="Department">
        <input name="designation" placeholder="Designation">
        <input name="doj" type="date" required>

        <select name="status">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>

        <button name="save">Save Employee</button>
    </form>

    <?php if ($msg): ?>
        <div class="msg"><?= $msg ?></div>
    <?php endif; ?>
</div>

</body>
</html>
