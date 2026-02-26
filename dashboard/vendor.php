<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$today = date('Y-m-d');

/* =========================
   UPCOMING ORDERS COUNT
========================= */
$upcomingTotal = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM employee_orders
    WHERE order_date > ?
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $upcomingTotal = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}


/* =========================
   TODAY EMPLOYEE SUMMARY
========================= */
$summary = [
    'total' => 0,
    'Breakfast' => 0,
    'Lunch' => 0,
    'Dinner' => 0
];

$stmt = $conn->prepare("
    SELECT meal_type, COUNT(*) as total 
    FROM employee_orders 
    WHERE order_date = ?
    GROUP BY meal_type
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $type = $row['meal_type'];
        $count = (int)$row['total'];
        if (isset($summary[$type])) {
            $summary[$type] = $count;
            $summary['total'] += $count;
        }
    }
    $stmt->close();
}

/* =========================
   BULK TODAY COUNT
   (ONLY SENT TO VENDOR)
========================= */
$bulkTotal = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM bulk_orders 
    WHERE order_date = ?
    AND status = 'Sent to Vendor'
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $bulkTotal = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}

/* =========================
   GUEST TODAY COUNT
========================= */
$guestTotal = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM guest_orders 
    WHERE order_date = ?
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $guestTotal = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}

/* =========================
   UPCOMING BULK COUNT
   (ONLY SENT TO VENDOR)
========================= */
$upcomingBulkTotal = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM bulk_orders 
    WHERE order_date > ?
    AND status = 'Sent to Vendor'
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $upcomingBulkTotal = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}



/* =========================
   UPCOMING GUEST COUNT
========================= */
$upcomingGuestTotal = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM guest_orders 
    WHERE order_date > ?
");

if ($stmt) {
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $upcomingGuestTotal = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vendor Dashboard</title>

<style>
*{margin:0;padding:0;box-sizing:border-box}

body{
    font-family:Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial;
    background:linear-gradient(135deg,#1d2671,#2a3eb1,#0f2027);
    background-size:300% 300%;
    animation:bgMove 15s ease infinite;
    min-height:100vh;
}

@keyframes bgMove{
    0%{background-position:0% 50%}
    50%{background-position:100% 50%}
    100%{background-position:0% 50%}
}

/* HEADER */
.header{
    position:fixed;
    top:0;left:0;right:0;
    height:56px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 14px;
    background:rgba(0,0,0,.6);
    backdrop-filter:blur(10px);
    color:#fff;
    z-index:1000;
}

.header-left{
    display:flex;
    align-items:center;
    gap:10px;
}

.logo{height:32px}

.title{
    font-size:16px;
    font-weight:700;
}

.logout{
    padding:6px 12px;
    border-radius:18px;
    background:linear-gradient(135deg,#dc3545,#ff4d6d);
    text-decoration:none;
    font-size:12px;
    color:#fff;
    font-weight:600;
}

/* MAIN */
.main{
    padding:76px 14px 20px;
    max-width:480px;
    margin:auto;
}

/* CARD */
.card{
    background:#ffffff;
    border-radius:18px;
    padding:16px;
    margin-bottom:14px;
    box-shadow:0 15px 35px rgba(0,0,0,.25);
}

.card h3{
    font-size:14px;
    font-weight:700;
    margin-bottom:14px;
    color:#1d2671;
}

/* SECTION HEADER */
.section-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:14px;
}

.summary-total{
    background:linear-gradient(135deg,#1d2671,#2a3eb1);
    color:#fff;
    border-radius:14px;
    padding:10px 16px;
    text-align:center;
}

.summary-total .count{
    font-size:22px;
    font-weight:800;
}

/* SUMMARY GRID */
.summary-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
}

.summary-box{
    background:#f8fafc;
    border-radius:14px;
    padding:14px;
    text-align:center;
    text-decoration:none;
    transition:.15s;
    display:block;
}

.summary-box:active{
    transform:scale(.97);
    background:#e2e8f0;
}

.summary-box .count{
    font-size:18px;
    font-weight:800;
    margin-bottom:4px;
}

.summary-box span{
    font-size:11px;
    color:#64748b;
}

.breakfast{border-left:4px solid #f59e0b;}
.lunch{border-left:4px solid #16a34a;}
.dinner{border-left:4px solid #6366f1;}
.bulk{border-left:4px solid #16a34a;}
.guest{border-left:4px solid #f97316;}

/* BUTTON GRID */
.grid-2{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
}

.btn{
    display:block;
    width:100%;
    padding:14px;
    border-radius:14px;
    text-align:center;
    text-decoration:none;
    font-weight:600;
    font-size:14px;
    color:#fff;
}

.blue{background:linear-gradient(135deg,#1d2671,#2a3eb1)}
.green{background:linear-gradient(135deg,#16a34a,#22c55e)}
.orange{background:linear-gradient(135deg,#fd7e14,#ff9800)}
.gray{background:linear-gradient(135deg,#6c757d,#9aa0a6)}
.purple{background:linear-gradient(135deg,#6f42c1,#9b59b6)}

@media (max-width:380px){
    .grid-2{grid-template-columns:1fr}
}
</style>
</head>

<body>

<div class="header">
    <div class="header-left">
        <img src="../assets/images/dblogo.png" class="logo">
        <div class="title">Vendor Dashboard</div>
    </div>
    <a href="../auth/logout.php" class="logout">Logout</a>
</div>

<div class="main">

    <!-- TODAY OPERATIONS -->
    <div class="card">

        <div class="section-header">
            <div>
                <h3>📅 Today Operations</h3>
                <small><?= date('d M Y') ?></small>
            </div>

            <div class="summary-total">
                <div class="count"><?= $summary['total'] ?></div>
                <small>Total</small>
            </div>
        </div>

        <div class="summary-grid" style="grid-template-columns:repeat(4,1fr);">

    <a class="summary-box breakfast"
       href="../vendor/manage_today_orders.php?meal=Breakfast&type=all">
        <div class="count"><?= $summary['Breakfast'] ?></div>
        <span>Breakfast</span>
    </a>

    <a class="summary-box lunch"
       href="../vendor/manage_today_orders.php?meal=Lunch&type=all">
        <div class="count"><?= $summary['Lunch'] ?></div>
        <span>Lunch</span>
    </a>

    <a class="summary-box dinner"
       href="../vendor/manage_today_orders.php?meal=Dinner&type=all">
        <div class="count"><?= $summary['Dinner'] ?></div>
        <span>Dinner</span>
    </a>

    <a class="summary-box" style="border-left:4px solid #0ea5e9;"
       href="../vendor/upcoming_orders.php">
        <div class="count"><?= $upcomingTotal ?></div>
        <span>Upcoming</span>
    </a>

</div>

    <!-- BULK & GUEST OPERATIONS -->
<div class="card">

    <div class="section-header">
        <h3>👥 Today Bulk & Guest Operations</h3>
    </div>

    <div class="summary-grid" style="grid-template-columns:repeat(4,1fr);">

    <!-- TODAY BULK -->
    <a class="summary-box bulk"
       href="../vendor/bulk_orders.php">
        <div class="count"><?= $bulkTotal ?></div>
        <span>Bulk Today</span>
    </a>

    <!-- TODAY GUEST -->
    <a class="summary-box guest"
       href="../vendor/guest_orders.php">
        <div class="count"><?= $guestTotal ?></div>
        <span>Guest Today</span>
    </a>

    <!-- UPCOMING BULK -->
    <a class="summary-box" style="border-left:4px solid #0ea5e9;"
       href="../vendor/bulk_orders_upcoming.php">
        <div class="count"><?= $upcomingBulkTotal ?></div>
        <span>Bulk Upcoming</span>
    </a>

    <!-- UPCOMING GUEST -->
    <a class="summary-box" style="border-left:4px solid #9333ea;"
       href="../vendor/guest_order_upcoming.php">
        <div class="count"><?= $upcomingGuestTotal ?></div>
        <span>Guest Upcoming</span>
    </a>

</div>


</div>

<!-- PAYMENTS -->
<div class="card">
    <h3>💰 Payments</h3>
    <a class="btn blue" href="../vendor/employee_payment_add.php">Add Payment</a>
    <a class="btn gray" href="../vendor/vendor_employee_payment_report.php">Payment Report</a>
</div>

<!-- REPORTS -->
<div class="card">
    <h3>📊 Reports</h3>
    <a class="btn purple" href="../vendor/reports.php">View Reports</a>

    <div style="height:1px;background:#e2e8f0;margin:16px 0;"></div>

    <div class="grid-2">
        <a class="btn gray" href="../vendor/bulk_orders_history.php">Bulk History</a>
        <a class="btn gray" href="../vendor/guest_orders_history.php">Guest History</a>
    </div>
</div>


</body>
</html>
