<?php
session_start();
require_once "../config/db.php";

/* =========================
   INPUTS
========================= */
$login     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';
$user_type = $_POST['user_type'] ?? '';

if (!$login || !$password || !$user_type) {
    die("Invalid request.");
}

/* =========================
   DETECT EMAIL OR MOBILE
========================= */
if (filter_var($login, FILTER_VALIDATE_EMAIL)) {

    $stmt = $conn->prepare("
        SELECT * FROM users
        WHERE email = ? AND user_type = ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $login, $user_type);

} else {

    $stmt = $conn->prepare("
        SELECT * FROM users
        WHERE mobile = ? AND user_type = ?
        LIMIT 1
    ");
    $stmt->bind_param("ss", $login, $user_type);
}

/* =========================
   EXECUTE QUERY
========================= */
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Invalid credentials.");
}

$user = $result->fetch_assoc();

/* =========================
   EMPLOYEE-SPECIFIC CHECKS
========================= */
if ($user_type === 'employee') {

    if ($user['is_approved'] != 1) {
        die("Your account is pending admin approval.");
    }

    if ($user['status'] !== 'active') {
        die("Your account is disabled. Contact admin.");
    }
}

/* =========================
   PASSWORD VERIFY
========================= */
if (!password_verify($password, $user['password_hash'])) {
    die("Invalid credentials.");
}

/* =========================
   LOGIN SUCCESS
========================= */
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_type'] = $user['user_type'];
$_SESSION['name']      = $user['name'];

/* =========================
   REMEMBER ME TOKEN
========================= */
if (isset($_POST['remember'])) {

    $token = bin2hex(random_bytes(32));

    // Save token in DB
    $stmt = $conn->prepare("
        UPDATE users
        SET remember_token = ?
        WHERE id = ?
    ");
    $stmt->bind_param("si", $token, $user['id']);
    $stmt->execute();

    // Store token in cookie (30 days)
    setcookie(
        "remember_token",
        $token,
        time() + (86400 * 30),
        "/",
        "",
        false,
        true
    );
}

/* =========================
   REDIRECT BASED ON ROLE
========================= */
switch ($user['user_type']) {

    case 'admin':
        header("Location: ../dashboard/admin.php");
        break;

    case 'employee':
        header("Location: ../dashboard/employee.php");
        break;

    case 'vendor':
        header("Location: ../dashboard/vendor.php");
        break;

    default:
        die("Unauthorized access.");
}

exit;
