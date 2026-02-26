<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* FILTER LOGIC */
$filter = $_GET['filter'] ?? '7days';

switch ($filter) {
    case '7days':
        $whereDate = "AND eo.order_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        break;
    case '30days':
        $whereDate = "AND eo.order_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'all':
        $whereDate = "AND eo.order_date > CURDATE()";
        break;
    default:
        $whereDate = "AND eo.order_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        $filter = '7days';
}

/* FETCH UPCOMING ORDERS */
$stmt = $conn->prepare("
    SELECT 
        eo.order_date,
        eo.meal_type,
        eo.shift,
        eo.serving_type,
        eo.status,
        u.name AS employee_name,
        e.employee_code
    FROM employee_orders eo
    JOIN users u ON eo.user_id = u.id
    JOIN employees e ON eo.employee_id = e.id
    WHERE eo.order_date > CURDATE()
    $whereDate
    ORDER BY eo.order_date ASC, eo.meal_type ASC, eo.shift ASC
");

$stmt->execute();
$result = $stmt->get_result();

/* GROUP BY DATE + MEAL */
$grouped = [];
while ($row = $result->fetch_assoc()) {
    $grouped[$row['order_date']][$row['meal_type']][] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upcoming Orders</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:system-ui,-apple-system;
    background:linear-gradient(135deg,#1d2671,#2a3eb1,#0f2027);
    min-height:100vh;
}

/* HEADER */
.header{
    position:fixed;
    top:0;left:0;right:0;
    height:60px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 16px;
    background:rgba(0,0,0,.6);
    backdrop-filter:blur(10px);
    color:#fff;
    z-index:1000;
}

.header-title{font-weight:600;font-size:15px}
.icon-btn{
    width:36px;height:36px;
    display:flex;align-items:center;justify-content:center;
    background:rgba(255,255,255,.15);
    border-radius:8px;
    text-decoration:none;color:#fff;
}

/* MAIN */
.main{
    padding:80px 14px 30px;
    max-width:480px;
    margin:auto;
}

/* FILTERS */
.filters{
    display:flex;
    gap:8px;
    overflow-x:auto;
    margin-bottom:16px;
}

.filters a{
    padding:6px 14px;
    border-radius:20px;
    background:rgba(255,255,255,.2);
    color:#fff;
    text-decoration:none;
    font-size:12px;
    font-weight:600;
    white-space:nowrap;
}

.filters a.active{
    background:#fff;
    color:#1d2671;
}

/* DATE BLOCK */
.date-block{
    background:#fff;
    border-radius:14px;
    padding:14px;
    margin-bottom:14px;
    box-shadow:0 10px 25px rgba(0,0,0,.25);
}

.date-header{
    font-weight:700;
    font-size:14px;
    display:flex;
    justify-content:space-between;
    margin-bottom:10px;
}

.count{
    background:#1d2671;
    color:#fff;
    padding:2px 8px;
    border-radius:10px;
    font-size:11px;
}

/* MEAL HEADER */
.meal-header{
    font-weight:600;
    font-size:13px;
    margin:10px 0 6px;
    display:flex;
    justify-content:space-between;
}

/* MINI ROW */
.mini-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:6px 0;
    border-bottom:1px solid #f1f5f9;
    font-size:12px;
}

.emp{
    font-weight:600;
}

.code{
    color:#64748b;
    font-size:11px;
}

.meta{
    color:#64748b;
    font-size:11px;
}

/* SMALL STATUS */
.status{
    padding:2px 6px;
    border-radius:6px;
    font-size:10px;
    font-weight:700;
}

.Booked{background:#fef3c7;color:#92400e}
.Ready{background:#dbeafe;color:#1e40af}
.Collected,.Delivered{background:#dcfce7;color:#166534}
.Cancelled{background:#fee2e2;color:#991b1b}

/* EMPTY */
.empty{
    background:#fff;
    padding:20px;
    border-radius:14px;
    text-align:center;
}
</style>
</head>

<body>

<div class="header">
    <div class="header-title">Upcoming Orders</div>
    <a href="../dashboard/vendor.php" class="icon-btn">⬅</a>
</div>

<div class="main">

<div class="filters">
    <a href="?filter=7days"  class="<?= $filter==='7days'?'active':'' ?>">7 Days</a>
    <a href="?filter=30days" class="<?= $filter==='30days'?'active':'' ?>">30 Days</a>
    <a href="?filter=all"    class="<?= $filter==='all'?'active':'' ?>">All</a>
</div>

<?php if (empty($grouped)): ?>
<div class="empty">
    No upcoming orders
</div>
<?php endif; ?>

<?php foreach ($grouped as $date => $meals): ?>
<div class="date-block">

    <div class="date-header">
        <?= date('d M Y', strtotime($date)) ?>
        <span class="count">
            <?= array_sum(array_map('count', $meals)) ?>
        </span>
    </div>

    <?php foreach ($meals as $meal => $orders): ?>
    <div class="meal-header">
        🍽 <?= $meal ?>
        <span><?= count($orders) ?></span>
    </div>

    <?php foreach ($orders as $row): ?>
    <div class="mini-row">

        <div>
            <div class="emp">
                <?= htmlspecialchars($row['employee_name']) ?>
                <span class="code">
                    (<?= htmlspecialchars($row['employee_code']) ?>)
                </span>
            </div>
            <div class="meta">
                <?= htmlspecialchars($row['shift']) ?> • 
                <?= htmlspecialchars($row['serving_type']) ?>
            </div>
        </div>

        <div class="status <?= str_replace(' ','',$row['status']) ?>">
            <?= htmlspecialchars($row['status']) ?>
        </div>

    </div>
    <?php endforeach; ?>

    <?php endforeach; ?>

</div>
<?php endforeach; ?>

</div>

</body>
</html>