<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* FILTER */
$filter = $_GET['filter'] ?? 'today';

switch ($filter) {
    case 'today':
        $whereDate = "order_date = CURDATE()";
        break;
    case 'week':
        $whereDate = "order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $whereDate = "order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
        break;
    case '3months':
        $whereDate = "order_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
        break;
    default:
        $filter = 'today';
        $whereDate = "order_date = CURDATE()";
}

/* FETCH BULK ORDERS */
$stmt = $conn->prepare("
    SELECT order_date, meal_type, shift, quantity, serving_type, status, created_at
    FROM bulk_orders
    WHERE requested_by_user_id = ?
      AND $whereDate
    ORDER BY order_date DESC, created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();

/* MEAL COUNTS */
$mealCount = ['Breakfast'=>0,'Lunch'=>0,'Dinner'=>0];

$mc = $conn->prepare("
    SELECT meal_type, SUM(quantity) total
    FROM bulk_orders
    WHERE requested_by_user_id = ?
      AND $whereDate
    GROUP BY meal_type
");
$mc->bind_param("i", $user_id);
$mc->execute();
$res = $mc->get_result();

while ($r = $res->fetch_assoc()) {
    $mealCount[$r['meal_type']] = $r['total'];
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Bulk Orders</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;
    background:linear-gradient(135deg,#1d2671 0%,#2a3eb1 40%,#0f2027 100%);
    min-height:100vh;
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
}

.header-left{display:flex;align-items:center;gap:10px}
.logo{height:34px}
.header-title{font-weight:600;font-size:15px}

.icon-btn{
    width:38px;height:38px;
    border-radius:8px;
    display:flex;align-items:center;justify-content:center;
    text-decoration:none;color:#fff;
    background:rgba(255,255,255,.15);
}

/* MAIN */
.main{
    padding:90px 16px 30px;
    max-width:480px;
    margin:auto;
}

/* FILTER PILLS */
.filters{
    display:flex;
    gap:8px;
    overflow-x:auto;
    margin-bottom:18px;
}
.filters a{
    padding:8px 14px;
    border-radius:20px;
    background:rgba(255,255,255,.15);
    text-decoration:none;
    font-size:13px;
    font-weight:600;
    color:#fff;
    white-space:nowrap;
}
.filters a.active{
    background:linear-gradient(135deg,#1d2671,#c33764);
}

/* SUMMARY */
.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
    margin-bottom:20px;
}
.summary-card{
    background:#fff;
    border-radius:16px;
    padding:14px;
    text-align:center;
    box-shadow:0 15px 40px rgba(0,0,0,.3);
    animation:fadeUp .4s ease;
}
.summary-card h4{
    font-size:12px;
    margin-bottom:6px;
    color:#64748b;
}
.summary-card .value{
    font-size:22px;
    font-weight:800;
    background:linear-gradient(135deg,#1d2671,#c33764);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}

/* ORDER CARD */
.order-card{
    background:#fff;
    border-radius:18px;
    padding:18px;
    margin-bottom:16px;
    box-shadow:0 20px 50px rgba(0,0,0,.35);
    animation:fadeUp .5s ease;
}
@keyframes fadeUp{
    from{opacity:0;transform:translateY(20px)}
    to{opacity:1;transform:translateY(0)}
}

.row{
    display:flex;
    justify-content:space-between;
    margin-bottom:8px;
    font-size:14px;
}
.label{color:#64748b;font-weight:600}
.value{font-weight:700}

/* STATUS */
.status{
    margin-top:12px;
    padding:10px;
    text-align:center;
    border-radius:12px;
    font-weight:700;
    font-size:13px;
}

.PendingHODApproval,
.PendingAdminApproval{
    background:#fef3c7;
    color:#92400e;
}

.Approved,
.Completed,
.Delivered{
    background:#dcfce7;
    color:#166534;
}

.Rejected{
    background:#fee2e2;
    color:#991b1b;
}

/* EMPTY */
.empty{
    background:#fff;
    padding:30px 20px;
    border-radius:18px;
    text-align:center;
    box-shadow:0 20px 50px rgba(0,0,0,.35);
}
.empty h3{margin-bottom:6px}
.empty p{color:#64748b;font-size:13px}
</style>
</head>

<body>

<header class="header">
<div class="header-left">
    <img src="../assets/images/dblogo.png" class="logo">
    <div class="header-title">My Bulk Orders</div>
</div>
<a href="../dashboard/employee.php" class="icon-btn">⬅</a>
</header>

<div class="main">

<div class="filters">
    <a href="?filter=today"   class="<?= $filter==='today'?'active':'' ?>">Today</a>
    <a href="?filter=week"    class="<?= $filter==='week'?'active':'' ?>">Week</a>
    <a href="?filter=month"   class="<?= $filter==='month'?'active':'' ?>">Month</a>
    <a href="?filter=3months" class="<?= $filter==='3months'?'active':'' ?>">3 Months</a>
</div>

<div class="summary">
    <div class="summary-card">
        <h4>Breakfast</h4>
        <div class="value"><?= $mealCount['Breakfast'] ?></div>
    </div>
    <div class="summary-card">
        <h4>Lunch</h4>
        <div class="value"><?= $mealCount['Lunch'] ?></div>
    </div>
    <div class="summary-card">
        <h4>Dinner</h4>
        <div class="value"><?= $mealCount['Dinner'] ?></div>
    </div>
</div>

<?php if ($orders->num_rows === 0): ?>
<div class="empty">
    <h3>No Bulk Orders Found</h3>
    <p>You have no bulk requests in this period.</p>
</div>
<?php endif; ?>

<?php while ($row = $orders->fetch_assoc()): ?>
<div class="order-card">

    <div class="row">
        <div class="label">Date</div>
        <div class="value"><?= htmlspecialchars($row['order_date']) ?></div>
    </div>

    <div class="row">
        <div class="label">Meal</div>
        <div class="value"><?= htmlspecialchars($row['meal_type']) ?></div>
    </div>

    <div class="row">
        <div class="label">Shift</div>
        <div class="value"><?= htmlspecialchars($row['shift']) ?></div>
    </div>

    <div class="row">
        <div class="label">Quantity</div>
        <div class="value"><?= (int)$row['quantity'] ?></div>
    </div>

    <div class="row">
        <div class="label">Serving</div>
        <div class="value"><?= htmlspecialchars($row['serving_type']) ?></div>
    </div>

    <div class="row">
        <div class="label">Requested</div>
        <div class="value"><?= htmlspecialchars($row['created_at']) ?></div>
    </div>

    <div class="status <?= str_replace(' ','',$row['status']) ?>">
        <?= htmlspecialchars($row['status']) ?>
    </div>

</div>
<?php endwhile; ?>

</div>

</body>
</html>
