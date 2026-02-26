<?php
session_start();
require_once __DIR__ . '/../config/db.php';

/* =========================
   ADMIN SECURITY
========================= */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = "";
$error = "";

/* =========================
   FORM SUBMIT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vendor_name    = trim($_POST['vendor_name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $password_raw   = $_POST['password'] ?? '';
    $contact_person = trim($_POST['contact_person'] ?? '');
    $mobile         = trim($_POST['mobile'] ?? '');

    if ($vendor_name === "" || $email === "" || $password_raw === "") {
        $error = "Please fill all required fields.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    }
    elseif (strlen($password_raw) < 6) {
        $error = "Password must be at least 6 characters.";
    }
    else {

        /* Check duplicate email */
        $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already exists.";
        } else {

            $conn->begin_transaction();
            $ok = true;

            $password = password_hash($password_raw, PASSWORD_DEFAULT);

            /* Insert into users */
            $stmt = $conn->prepare("
                INSERT INTO users (name, email, password_hash, user_type, status)
                VALUES (?, ?, ?, 'vendor', 1)
            ");
            $stmt->bind_param("sss", $vendor_name, $email, $password);
            $ok = $ok && $stmt->execute();

            $user_id = $conn->insert_id;

            /* Insert into vendors */
            $stmt = $conn->prepare("
                INSERT INTO vendors (user_id, vendor_name, email, contact_person, mobile, status)
                VALUES (?, ?, ?, ?, ?, 1)
            ");
            $stmt->bind_param("issss", $user_id, $vendor_name, $email, $contact_person, $mobile);
            $ok = $ok && $stmt->execute();

            if ($ok) {
                $conn->commit();
                $success = "Vendor added successfully.";
            } else {
                $conn->rollback();
                $error = "Failed to add vendor.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add Vendor</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:800px;
    margin:40px auto;
    padding:0 20px;
}

/* HEADER */
.top-bar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.title {
    display:flex;
    align-items:center;
    gap:15px;
}

.title-icon {
    background:#0d6efd;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.title h2 {
    margin:0;
}

.back {
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* CARD */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:35px;
}

/* ALERTS */
.alert {
    padding:14px;
    border-radius:10px;
    margin-bottom:20px;
    font-weight:600;
    text-align:center;
}

.alert-success {
    background:#d1e7dd;
    color:#0f5132;
}

.alert-error {
    background:#fee2e2;
    color:#991b1b;
}

/* FORM */
.form-group {
    margin-bottom:20px;
}

label {
    font-weight:600;
    display:block;
    margin-bottom:8px;
}

input {
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    font-size:14px;
    transition:0.2s ease;
}

input:focus {
    outline:none;
    border-color:#0d6efd;
    box-shadow:0 0 0 3px rgba(13,110,253,0.1);
}

/* BUTTON */
.btn-submit {
    width:100%;
    padding:14px;
    border-radius:12px;
    border:none;
    background:#0d6efd;
    color:#fff;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
    transition:0.2s ease;
}

.btn-submit:hover {
    background:#0b5ed7;
    transform:translateY(-2px);
}
</style>

</head>
<body>

<div class="page">

    <div class="top-bar">
        <div class="title">
            <div class="title-icon">🏪</div>
            <h2>Add New Vendor</h2>
        </div>
        <a class="back" href="../dashboard/admin.php">← Dashboard</a>
    </div>

    <div class="card">

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Vendor Name *</label>
                <input type="text" name="vendor_name" required>
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required>
            </div>

            <div class="form-group">
                <label>Contact Person</label>
                <input type="text" name="contact_person">
            </div>

            <div class="form-group">
                <label>Mobile</label>
                <input type="text" name="mobile">
            </div>

            <button type="submit" class="btn-submit">➕ Add Vendor</button>

        </form>

    </div>
</div>

</body>
</html>
