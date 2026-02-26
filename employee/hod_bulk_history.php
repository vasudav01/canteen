<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* Fetch HOD info */
$stmt = $conn->prepare("
    SELECT e.id AS employee_id, dh.department
    FROM employees e
    JOIN department_hods dh ON dh.hod_employee_id = e.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$hod = $stmt->get_result()->fetch_assoc();

if (!$hod) die("Unauthorized");

$hod_employee_id = $hod['employee_id'];
$department      = $hod['department'];

/* Date filter */
$filter = $_GET['filter'] ?? 'today';
$fromDate = match ($filter) {
    'week'   => date('Y-m-d', strtotime('-7 days')),
    'month'  => date('Y-m-d', strtotime('-30 days')),
    '3month' => date('Y-m-d', strtotime('-90 days')),
    default  => date('Y-m-d')
};

/* Fetch bulk orders */
$stmt = $conn->prepare("
    SELECT bo.*, u.name requested_by
    FROM bulk_orders bo
    JOIN employees e ON bo.requested_by_employee_id = e.id
    JOIN users u ON bo.requested_by_user_id = u.id
    WHERE e.department = ?
      AND bo.status != 'Pending HOD Approval'
      AND bo.requested_by_employee_id != ?
      AND bo.order_date >= ?
    ORDER BY bo.order_date DESC
");
$stmt->bind_param("sis", $department, $hod_employee_id, $fromDate);
$stmt->execute();
$orders = $stmt->get_result();

/* Meal totals */
$totals = ['Breakfast'=>0,'Lunch'=>0,'Dinner'=>0];
mysqli_data_seek($orders,0);
while ($r = $orders->fetch_assoc()) {
    $totals[$r['meal_type']] += (int)$r['quantity'];
}
mysqli_data_seek($orders,0);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Department Bulk Orders</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;
    background:linear-gradient(-45deg,#1d2671,#2a3eb1,#0f2027,#203a43);
    background-size:400% 400%;
    animation:gradientMove 12s ease infinite;
    min-height:100vh;
    color:#1e293b;
}

@keyframes gradientMove{
    0%{background-position:0% 50%}
    50%{background-position:100% 50%}
    100%{background-position:0% 50%}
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
    backdrop-filter:blur(14px);
    color:#fff;
    z-index:1000;
}

.header-left{display:flex;align-items:center;gap:10px}
.logo{height:34px}
.header-title{font-size:16px;font-weight:700}

.icon-btn{
    width:40px;height:40px;
    border-radius:10px;
    display:flex;align-items:center;justify-content:center;
    text-decoration:none;color:#fff;
    background:rgba(255,255,255,.15);
}

/* MAIN */
.main{
    padding:90px 16px 30px;
    max-width:520px;
    margin:auto;
}

/* FILTERS */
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
    color:#fff;
    text-decoration:none;
    font-size:13px;
    font-weight:600;
    white-space:nowrap;
}

.filters a.active{
    background:#fff;
    color:#1d2671;
}

/* SUMMARY */
.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:12px;
    margin-bottom:22px;
}

.summary-card{
    background:rgba(255,255,255,.95);
    border-radius:16px;
    padding:16px;
    text-align:center;
    box-shadow:0 20px 40px rgba(0,0,0,.3);
}

.summary-card h4{
    font-size:12px;
    margin-bottom:6px;
    color:#64748b;
}

.summary-card .value{
    font-size:22px;
    font-weight:800;
    color:#1d2671;
}

/* CARD */
.card{
    background:rgba(255,255,255,.97);
    border-radius:20px;
    padding:20px;
    margin-bottom:18px;
    box-shadow:0 25px 60px rgba(0,0,0,.35);
    animation:fadeUp .4s ease;
}

@keyframes fadeUp{
    from{opacity:0;transform:translateY(20px)}
    to{opacity:1;transform:translateY(0)}
}

.card-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
    font-size:13px;
    color:#64748b;
}

/* BADGE */
.badge{
    padding:6px 14px;
    border-radius:20px;
    font-size:12px;
    font-weight:700;
    color:#fff;
}

.approved{background:linear-gradient(135deg,#16a34a,#22c55e)}
.rejected{background:linear-gradient(135deg,#dc2626,#ef4444)}
.pending{background:linear-gradient(135deg,#f59e0b,#fbbf24)}

.qty{
    font-size:18px;
    font-weight:800;
    margin-bottom:10px;
    color:#1d2671;
}

.row{
    font-size:14px;
    margin-bottom:6px;
}

.row b{
    font-weight:700;
}

/* EMPTY */
.empty{
    background:#fff;
    padding:30px 20px;
    border-radius:20px;
    text-align:center;
    box-shadow:0 25px 60px rgba(0,0,0,.35);
}
.empty h3{margin-bottom:6px}
.empty p{color:#64748b;font-size:13px}
</style>
</head>

<body>

<header class="header">
<div class="header-left">
    <img src="../assets/images/dblogo.png" class="logo">
    <div class="header-title">Department Bulk Orders</div>
</div>
<a href="../dashboard/employee.php" class="icon-btn">⬅</a>
</header>

<div class="main">

<div class="filters">
    <a href="?filter=today"  class="<?= $filter=='today'?'active':'' ?>">Today</a>
    <a href="?filter=week"   class="<?= $filter=='week'?'active':'' ?>">Week</a>
    <a href="?filter=month"  class="<?= $filter=='month'?'active':'' ?>">Month</a>
    <a href="?filter=3month" class="<?= $filter=='3month'?'active':'' ?>">3 Months</a>
</div>

<div class="summary">
    <div class="summary-card">
        <h4>Breakfast</h4>
        <div class="value"><?= $totals['Breakfast'] ?></div>
    </div>
    <div class="summary-card">
        <h4>Lunch</h4>
        <div class="value"><?= $totals['Lunch'] ?></div>
    </div>
    <div class="summary-card">
        <h4>Dinner</h4>
        <div class="value"><?= $totals['Dinner'] ?></div>
    </div>
</div>

<?php if ($orders->num_rows === 0): ?>
<div class="empty">
    <h3>No Bulk Orders Found</h3>
    <p>No department orders in this period.</p>
</div>
<?php endif; ?>

<?php while ($r = $orders->fetch_assoc()):
$statusClass = $r['status']=='Approved'
    ? 'approved'
    : ($r['status']=='Rejected' ? 'rejected' : 'pending');
?>
<div class="card">

    <div class="card-top">
        <div><?= date('d-m-Y',strtotime($r['order_date'])) ?></div>
        <div class="badge <?= $statusClass ?>"><?= htmlspecialchars($r['status']) ?></div>
    </div>

    <div class="qty">Quantity: <?= (int)$r['quantity'] ?></div>

    <div class="row"><b><?= htmlspecialchars($r['requested_by']) ?></b></div>
    <div class="row"><?= htmlspecialchars($r['meal_type']) ?> | <?= htmlspecialchars($r['shift']) ?> | <?= htmlspecialchars($r['serving_type']) ?></div>

    <?php if ($r['work_location']): ?>
        <div class="row">📍 <?= htmlspecialchars($r['work_location']) ?></div>
    <?php endif; ?>

    <?php if ($r['reason']): ?>
        <div class="row">📝 <?= htmlspecialchars($r['reason']) ?></div>
    <?php endif; ?>

</div>
<?php endwhile; ?>

</div>

</body>
</html>
