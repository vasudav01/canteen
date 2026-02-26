<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config/db.php";

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* =========================
       DATE CONVERSION
    ========================= */
    $doj_parts = explode('/', $_POST['date_of_joining']);
    $date_of_joining = $doj_parts[2] . '-' . $doj_parts[1] . '-' . $doj_parts[0];

    $first_name     = trim($_POST['first_name']);
    $last_name      = trim($_POST['last_name']);
    $employee_code  = trim($_POST['employee_code']);
    $mobile         = trim($_POST['mobile']);
    $email          = trim($_POST['email']);
    $department     = trim($_POST['department']);
    $designation    = trim($_POST['designation']);

    $full_name = $first_name . " " . $last_name;
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    /* =========================
       1️⃣ INSERT INTO USERS
    ========================= */
    $stmt = $conn->prepare("
        INSERT INTO users
        (employee_code, name, email, mobile, password_hash, user_type, status, is_approved)
        VALUES (?, ?, ?, ?, ?, 'employee', 'inactive', 0)
    ");

    if (!$stmt) {
        die("User Prepare Failed: " . $conn->error);
    }

    $stmt->bind_param(
        "sssss",
        $employee_code,
        $full_name,
        $email,
        $mobile,
        $password
    );

    $stmt->execute();
    $user_id = $conn->insert_id;

    /* =========================
       2️⃣ INSERT INTO EMPLOYEES
    ========================= */
    $stmt = $conn->prepare("
        INSERT INTO employees
        (user_id, first_name, last_name, employee_code, mobile, department, designation, date_of_joining)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        die("Employee Prepare Failed: " . $conn->error);
    }

    $stmt->bind_param(
        "isssssss",
        $user_id,
        $first_name,
        $last_name,
        $employee_code,
        $mobile,
        $department,
        $designation,
        $date_of_joining
    );

    $stmt->execute();

    $msg = "Registration successful. Please wait for admin approval.";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Employee Registration</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
:root {
    --primary:#2563eb;
    --bg:#f1f5f9;
    --card:#ffffff;
    --text:#0f172a;
}

body {
    margin:0;
    font-family:'Segoe UI', system-ui, sans-serif;
    background:var(--bg);
    color:var(--text);
}

.container {
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:16px;
}

.card {
    background:var(--card);
    width:100%;
    max-width:420px;
    border-radius:14px;
    box-shadow:0 10px 30px rgba(0,0,0,.12);
    padding:24px;
}

h2 {
    text-align:center;
    margin-bottom:18px;
}

.success {
    background:#dcfce7;
    color:#166534;
    padding:10px;
    border-radius:8px;
    font-size:14px;
    margin-bottom:12px;
    text-align:center;
}

label {
    font-size:13px;
    font-weight:600;
    display:block;
    margin-top:12px;
}

input {
    width:100%;
    padding:11px;
    margin-top:5px;
    border-radius:8px;
    border:1px solid #cbd5e1;
    font-size:14px;
}

input:focus {
    outline:none;
    border-color:var(--primary);
}

button {
    width:100%;
    margin-top:18px;
    padding:12px;
    background:var(--primary);
    color:#fff;
    border:none;
    border-radius:10px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
}

button:hover {
    background:#1d4ed8;
}

.footer {
    text-align:center;
    margin-top:14px;
    font-size:13px;
}

.footer a {
    color:var(--primary);
    text-decoration:none;
    font-weight:600;
}
</style>
</head>

<body>

<div class="container">
<div class="card">

<h2>Employee Registration</h2>

<?php if (!empty($msg)) echo "<div class='success'>$msg</div>"; ?>

<form method="POST">

<label>First Name</label>
<input type="text" name="first_name" required>

<label>Last Name</label>
<input type="text" name="last_name" required>

<label>Employee Code</label>
<input type="text" name="employee_code" required>

<label>Department</label>
<input type="text" name="department" required>

<label>Designation</label>
<input type="text" name="designation" required>

<label>Date of Joining (DD/MM/YYYY)</label>
<input type="text" name="date_of_joining"
       placeholder="dd/mm/yyyy"
       pattern="\d{2}/\d{2}/\d{4}" required>

<label>Email</label>
<input type="email" name="email" required>

<label>Mobile Number</label>
<input type="text" name="mobile" required>

<label>Password</label>
<input type="password" name="password" required>

<button type="submit">Register</button>

</form>

<div class="footer">
    <a href="../index.php">⬅ Back to Login</a>
</div>

</div>
</div>

</body>
</html>
