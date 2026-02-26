<?php
session_start();
require_once "config/db.php";

/* =========================
   AUTO LOGIN VIA REMEMBER TOKEN
========================= */
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {

    $token = $_COOKIE['remember_token'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE remember_token=? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['name']      = $user['name'];

        switch ($user['user_type']) {
            case 'admin':
                header("Location: dashboard/admin.php");
                break;
            case 'vendor':
                header("Location: dashboard/vendor.php");
                break;
            default:
                header("Location: dashboard/employee.php");
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DB Power Ltd – Secure Access</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
* { box-sizing: border-box; }

body {
    margin:0;
    font-family: "Segoe UI", system-ui, Arial;
    background: linear-gradient(-45deg, #1d2671, #c33764, #0f2027, #203a43);
    background-size: 400% 400%;
    animation: gradientShift 12s ease infinite;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}

@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* Top Strip */
.gov-strip {
    position: fixed;
    top:0;
    width:100%;
    background: rgba(0,0,0,0.6);
    color:#fff;
    text-align:center;
    font-size:12px;
    padding:6px 0;
    letter-spacing:1px;
}

/* Wrapper */
.wrapper {
    width:100%;
    max-width:420px;
    animation: fadeIn .8s ease-in-out;
}

@keyframes fadeIn {
    from { opacity:0; transform:translateY(20px); }
    to { opacity:1; transform:translateY(0); }
}

/* Login Card */
.login-box {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(15px);
    padding:32px 26px;
    border-radius:24px;
    box-shadow: 0 35px 80px rgba(0,0,0,.45);
}

/* Logo */
.logo {
    text-align:center;
    margin-bottom:18px;
}
.logo img {
    max-width:140px;
}

/* Titles */
.portal-title {
    text-align:center;
    font-weight:800;
    font-size:17px;
    color:#1e293b;
}
.sub-title {
    text-align:center;
    font-size:12px;
    color:#64748b;
    margin-bottom:18px;
}

/* Badge */
.role-badge {
    display:inline-block;
    padding:6px 14px;
    border-radius:20px;
    font-size:11px;
    font-weight:700;
    margin-bottom:18px;
}
.employee { background:#e0f2fe; color:#075985; }
.admin { background:#fee2e2; color:#7f1d1d; }
.vendor { background:#dcfce7; color:#14532d; }

/* Inputs */
input[type="text"],
input[type="password"] {
    width:100%;
    padding:15px;
    border-radius:16px;
    border:1px solid #e2e8f0;
    margin-bottom:18px;
    font-size:14px;
}

input:focus {
    outline:none;
    border-color:#1d2671;
    box-shadow:0 0 0 4px rgba(29,38,113,.2);
}

/* Remember Me */
.remember-wrap {
    margin-bottom:18px;
}

.remember-label {
    display:flex;
    align-items:center;
    gap:10px;
    font-size:14px;
    font-weight:500;
    cursor:pointer;
    user-select:none;
}

.remember-label input[type="checkbox"] {
    width:18px;
    height:18px;
    margin:0;
    accent-color:#1d2671;
    cursor:pointer;
}

/* Button */
button {
    width:100%;
    padding:15px;
    border-radius:16px;
    border:none;
    font-weight:800;
    font-size:14px;
    background: linear-gradient(135deg, #1d2671, #c33764);
    color:#fff;
    cursor:pointer;
    transition:.3s;
}

button:hover {
    transform:scale(1.02);
}

/* Secure Fingerprint */
.secure-access {
    position:fixed;
    bottom:22px;
    right:22px;
    width:64px;
    height:64px;
    border-radius:50%;
    background: rgba(255,255,255,.2);
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    box-shadow:0 15px 40px rgba(0,0,0,.4);
}

.secure-access span {
    font-size:24px;
    color:#fff;
}

/* Drawer */
.role-drawer {
    position:fixed;
    bottom:-300px;
    left:0;
    width:100%;
    background:#fff;
    border-top-left-radius:28px;
    border-top-right-radius:28px;
    padding:28px;
    box-shadow:0 -30px 80px rgba(0,0,0,.5);
    transition:.4s ease;
}
.role-drawer.active { bottom:0; }

.role-option {
    padding:18px;
    margin:14px 0;
    border-radius:18px;
    text-align:center;
    font-weight:700;
    background:#f1f5f9;
    cursor:pointer;
    transition:.3s;
}
.role-option:hover {
    background:#e2e8f0;
    transform:scale(1.02);
}

.close-drawer {
    text-align:center;
    margin-top:12px;
    font-size:13px;
    color:#6b7280;
    cursor:pointer;
}
</style>
</head>

<body>

<div class="gov-strip">
    DB POWER LTD AUTHORIZED INTERNAL ACCESS PORTAL
</div>

<div class="wrapper">
<div class="login-box">

<div class="logo">
    <img src="assets/images/dblogo.png">
</div>

<div class="portal-title">CANTEEN MANAGEMENT SYSTEM</div>
<div class="sub-title">Enterprise Secure Login</div>

<div style="text-align:center;">
    <span id="roleBadge" class="role-badge employee">
        EMPLOYEE LOGIN
    </span>
</div>

<form method="POST" action="auth/login_process.php">

    <input type="hidden" name="user_type" id="userType" value="employee">

    <input type="text" name="email" placeholder="Email or Mobile" required>
    <input type="password" name="password" placeholder="Password" required>

    <div class="remember-wrap">
        <label class="remember-label">
            <input type="checkbox" name="remember">
            <span>Remember Me</span>
        </label>
    </div>

    <button type="submit">SECURE LOGIN</button>

</form>

</div>
</div>

<div class="secure-access" onclick="toggleDrawer()">
    <span>🔐</span>
</div>

<div class="role-drawer" id="roleDrawer">

    <div class="role-option" onclick="switchRole('employee')">
        👨‍🍳 Employee Login
    </div>

    <div class="role-option" onclick="switchRole('admin')">
        👨‍💼 Administrative Access
    </div>

    <div class="role-option" onclick="switchRole('vendor')">
        🏪 Vendor Access
    </div>

    <div class="close-drawer" onclick="toggleDrawer()">Close</div>

</div>

<script>
function toggleDrawer() {
    document.getElementById("roleDrawer").classList.toggle("active");
}

function switchRole(role) {

    const badge = document.getElementById("roleBadge");
    const userType = document.getElementById("userType");

    userType.value = role;
    badge.className = "role-badge " + role;

    if (role === "admin") badge.innerText = "ADMINISTRATIVE ACCESS";
    else if (role === "vendor") badge.innerText = "VENDOR ACCESS";
    else badge.innerText = "EMPLOYEE LOGIN";

    toggleDrawer();
}
</script>

</body>
</html>
