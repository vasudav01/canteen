<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$id = (int)$_GET['id'];

$sql = "
SELECT 
    u.name,
    u.email,
    u.mobile,
    u.status,
    e.employee_code,
    e.department,
    e.designation,
    e.date_of_joining,
    e.hostel_resident
FROM users u
JOIN employees e ON u.id = e.user_id
WHERE u.id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Employee not found");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Employee</title>
<style>
body{font-family:Arial;background:#f4f6f8;}
.box{background:#fff;padding:20px;width:420px;margin:40px auto;border-radius:6px;}
input,select{width:100%;padding:8px;margin-bottom:12px;}
button{padding:10px;background:#28a745;color:#fff;border:none;width:100%;}
label{font-weight:bold;font-size:13px;}
</style>
</head>

<body>
<div class="box">

<h3>Edit Employee</h3>

<form method="POST" action="update_employee.php">

<input type="hidden" name="id" value="<?= $id ?>">

<!-- ✅ EMPLOYEE CODE EDITABLE -->
<label>Employee Code</label>
<input type="text" name="employee_code" value="<?= htmlspecialchars($data['employee_code']) ?>" required>

<label>Name</label>
<input type="text" name="name" value="<?= htmlspecialchars($data['name']) ?>" required>

<label>Email</label>
<input type="email" name="email" value="<?= htmlspecialchars($data['email']) ?>" required>

<label>Mobile</label>
<input type="text" name="mobile" value="<?= htmlspecialchars($data['mobile']) ?>" required>

<label>Department</label>
<input type="text" name="department" value="<?= htmlspecialchars($data['department']) ?>" required>

<label>Designation</label>
<input type="text" name="designation" value="<?= htmlspecialchars($data['designation']) ?>" required>

<label>Date of Joining</label>
<input type="date" name="date_of_joining" value="<?= $data['date_of_joining'] ?>" required>

<label>Status</label>
<select name="status">
    <option value="active" <?= $data['status']=='active'?'selected':'' ?>>Active</option>
    <option value="inactive" <?= $data['status']=='inactive'?'selected':'' ?>>Inactive</option>
</select>

<label>Hostel Resident</label>
<select name="hostel_resident">
    <option value="N" <?= $data['hostel_resident']=='N'?'selected':'' ?>>No</option>
    <option value="Y" <?= $data['hostel_resident']=='Y'?'selected':'' ?>>Yes</option>
</select>

<button type="submit">Update Employee</button>

</form>

</div>
</body>
</html>
