<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* HOD CHECK */
$is_hod = 0;
$stmt = $conn->prepare("
    SELECT dh.id
    FROM department_hods dh
    JOIN employees e ON dh.hod_employee_id = e.id
    WHERE e.user_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $is_hod = 1;
}

/* MONTHLY SUMMARY */
$monthStart = date('Y-m-01');
$monthEnd   = date('Y-m-t');

$summary = $conn->prepare("
    SELECT
        COUNT(o.id) AS meals,
        IFNULL(SUM(m.price),0) AS amount
    FROM employee_orders o
    JOIN vendor_meals m ON o.vendor_meal_id = m.id
    WHERE o.user_id = ?
      AND o.order_date BETWEEN ? AND ?
      AND o.status IN ('Collected','Delivered','Consumed')
");
$summary->bind_param("iss", $_SESSION['user_id'], $monthStart, $monthEnd);
$summary->execute();
$summaryData = $summary->get_result()->fetch_assoc();

$monthlyMeals  = $summaryData['meals'] ?? 0;
$monthlyAmount = $summaryData['amount'] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee Dashboard</title>

<style>
*{box-sizing:border-box}

body{
    margin:0;
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;
    background:linear-gradient(135deg,#1d2671 0%,#2a3eb1 40%,#0f2027 100%);
    min-height:100vh;
    color:#1e293b;
}

/* HEADER */
.header{
    position:fixed;
    top:0;left:0;right:0;
    height:64px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 16px;
    background:rgba(0,0,0,.6);
    backdrop-filter:blur(12px);
    color:#fff;
    z-index:1000;
}

.header-left{display:flex;align-items:center;gap:10px}
.logo{height:34px}
.header-title{
    font-size:15px;
    font-weight:600;
    letter-spacing:.5px;
}

.icon-btn{
    width:38px;height:38px;
    border-radius:8px;
    display:flex;align-items:center;justify-content:center;
    text-decoration:none;
    color:#fff;
    background:rgba(255,255,255,.15);
    transition:.3s;
}
.icon-btn:active{transform:scale(.92)}
.logout{background:rgba(220,53,69,.4)}

/* MAIN */
.main{
    padding:85px 16px 30px;
    max-width:480px;
    margin:auto;
}

/* CARD */
.card{
    background:#ffffff;
    border-radius:18px;
    padding:18px;
    margin-bottom:16px;
    box-shadow:0 10px 30px rgba(0,0,0,.15);
}

/* WELCOME */
.welcome{
    background:linear-gradient(135deg,#1d2671,#c33764);
    color:#fff;
}
.welcome small{
    font-size:12px;
    opacity:.85;
}
.welcome h2{
    margin:6px 0 0;
    font-size:20px;
    font-weight:700;
}

/* SUMMARY */
.summary-title{
    font-size:13px;
    font-weight:600;
    color:#64748b;
    margin-bottom:10px;
}

.summary-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
}

.summary-box{
    background:#f1f5f9;
    border-radius:14px;
    padding:14px;
    text-align:center;
}

.summary-box strong{
    font-size:24px;
    color:#1d2671;
    display:block;
    margin-bottom:4px;
}

.summary-box span{
    font-size:12px;
    color:#64748b;
}

/* SECTION TITLE */
.section-title{
    font-size:13px;
    font-weight:600;
    color:#64748b;
    margin-bottom:10px;
}

/* ACTION BUTTON */
.action{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:14px;
    border-radius:14px;
    margin-bottom:10px;
    text-decoration:none;
    color:#fff;
    font-size:14px;
    font-weight:600;
    transition:.3s;
}
.action:active{transform:scale(.97)}

.teal{background:#0f766e}
.blue{background:#1d2671}
.green{background:#16a34a}
.purple{background:#6366f1}
.orange{background:#fd7e14}

/* NOTE */
.note{
    background:#fff7ed;
    padding:12px;
    border-radius:12px;
    font-size:12px;
    color:#9a3412;
    border-left:4px solid #f97316;
}
</style>
</head>

<body>

<header class="header">
    <div class="header-left">
        <img src="../assets/images/dblogo.png" class="logo">
        <div class="header-title">Employee Portal</div>
    </div>
    <div style="display:flex;gap:8px">
        <a href="../employee/change_password.php" class="icon-btn">🔒</a>
        <a href="../auth/logout.php" class="icon-btn logout">🚪</a>
    </div>
</header>

<div class="main">

    <div class="card welcome">
        <small>Welcome Back</small>
        <h2><?= htmlspecialchars($_SESSION['name']) ?></h2>
    </div>

    <div class="card">
        <div class="summary-title"><?= date('F Y') ?> Summary</div>
        <div class="summary-grid">
            <div class="summary-box">
                <strong><?= $monthlyMeals ?></strong>
                <span>Meals Taken</span>
            </div>
            <div class="summary-box">
                <strong>₹<?= number_format($monthlyAmount,0) ?></strong>
                <span>Total Amount</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="section-title">Meal Orders</div>
        <a href="../employee/place_order.php" class="action teal">
            Place Meal Order <span>→</span>
        </a>
        <a href="../employee/my_orders.php" class="action blue">
            My Orders <span>→</span>
        </a>
    </div>

    <div class="card">
        <div class="section-title">Bulk Orders</div>
        <a href="../employee/bulk_order.php" class="action green">
            Place Bulk Order <span>→</span>
        </a>
        <a href="../employee/my_bulk_orders.php" class="action orange">
            My Bulk Orders <span>→</span>
        </a>
    </div>

    <?php if ($is_hod): ?>
    <div class="card">
        <div class="section-title">HOD Controls</div>
        <a href="../employee/hod_bulk_approvals.php" class="action purple">
            Approve Bulk Orders <span>→</span>
        </a>
        <a href="../employee/hod_bulk_history.php" class="action blue">
            Bulk History <span>→</span>
        </a>
    </div>
    <?php endif; ?>

    <div class="note">
        Amount will be deducted as per company payroll policy.
    </div>

</div>

</body>
</html>
