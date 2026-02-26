<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$today = date('Y-m-d');

/* ==========================
   HANDLE STATUS UPDATE
========================== */
if (isset($_GET['id'], $_GET['action'])) {

    $id = intval($_GET['id']);
    $action = $_GET['action'];

    $allowed = [
        'ready'     => 'Ready',
        'out'       => 'Out for Delivery',
        'delivered' => 'Delivered',
        'complete'  => 'Completed'
    ];

    if (isset($allowed[$action])) {
        $stmt = $conn->prepare("UPDATE bulk_orders SET status=? WHERE id=?");
        $stmt->bind_param("si", $allowed[$action], $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: bulk_orders_upcoming.php");
    exit;
}

/* ==========================
   FETCH UPCOMING BULK ORDERS
========================== */
$stmt = $conn->prepare("
    SELECT 
        bo.*,
        u.name AS requested_by,
        e.department,
        e.employee_code
    FROM bulk_orders bo
    JOIN users u ON bo.requested_by_user_id = u.id
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.order_date > ?
    AND bo.status IN (
        'Sent to Vendor',
        'Ready',
        'Out for Delivery',
        'Delivered'
    )
    ORDER BY bo.order_date ASC, bo.created_at ASC
");

$stmt->bind_param("s", $today);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Upcoming Bulk Orders</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
*{margin:0;padding:0;box-sizing:border-box}

body{
    font-family:Inter, system-ui;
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
}

.main{
    padding:76px 12px 20px;
    max-width:520px;
    margin:auto;
}

/* Date Badge */
.date-group{
    font-size:12px;
    font-weight:700;
    color:#fff;
    margin:12px 0 6px;
}

/* Card */
.card{
    background:#fff;
    border-radius:14px;
    padding:12px;
    margin-bottom:10px;
    box-shadow:0 10px 25px rgba(0,0,0,.25);
    border-left:5px solid #2563eb;
}

.card-header{
    font-weight:700;
    font-size:14px;
    margin-bottom:4px;
}

.meta{
    font-size:11px;
    color:#64748b;
    margin-bottom:6px;
}

.detail{
    font-size:12px;
    margin-bottom:4px;
}

.status{
    font-weight:600;
    margin-bottom:6px;
}

.action-btn{
    display:block;
    width:100%;
    padding:6px;
    border:none;
    border-radius:8px;
    background:linear-gradient(135deg,#1d2671,#2a3eb1);
    color:#fff;
    font-size:12px;
    text-align:center;
    text-decoration:none;
}

.empty{
    text-align:center;
    color:#fff;
    margin-top:40px;
}

.back{
    text-align:center;
    margin-top:20px;
}

.back a{
    text-decoration:none;
    font-weight:600;
    color:#fff;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    padding:8px 14px;
    border-radius:10px;
}
</style>
</head>

<body>

<div class="header">
    <div>📦 Upcoming Bulk Orders</div>
    <a href="../dashboard/vendor.php" style="color:#fff;text-decoration:none;">⬅ Back</a>
</div>

<div class="main">

<?php
$currentDate = '';
if ($orders->num_rows === 0): ?>
<div class="empty">No upcoming bulk orders</div>
<?php endif; ?>

<?php while ($row = $orders->fetch_assoc()): ?>

<?php
$orderDateFormatted = date('d M Y', strtotime($row['order_date']));

if ($currentDate != $orderDateFormatted):
    $currentDate = $orderDateFormatted;
?>
<div class="date-group">📅 <?= $currentDate ?></div>
<?php endif; ?>

<div class="card">

    <div class="card-header">
        <?= htmlspecialchars($row['requested_by']) ?>
        (<?= htmlspecialchars($row['employee_code']) ?>)
    </div>

    <div class="meta">
        <?= htmlspecialchars($row['department']) ?> • <?= $row['meal_type'] ?>
    </div>

    <div class="detail">
        Shift: <?= $row['shift'] ?> | <?= $row['serving_type'] ?>
    </div>

    <div class="detail">
        Location: <?= htmlspecialchars($row['work_location'] ?? '-') ?>
    </div>

    <div class="detail">
        Reason: <?= htmlspecialchars($row['reason']) ?>
    </div>

    <div class="status">
        Status: <?= $row['status'] ?>
    </div>

    <?php if ($row['status'] === 'Sent to Vendor'): ?>
        <a class="action-btn" href="?id=<?= $row['id'] ?>&action=ready">Mark Ready</a>

    <?php elseif ($row['status'] === 'Ready' && $row['serving_type'] === 'Parcel'): ?>
        <a class="action-btn" href="?id=<?= $row['id'] ?>&action=out">Out for Delivery</a>

    <?php elseif ($row['status'] === 'Out for Delivery'): ?>
        <a class="action-btn" href="?id=<?= $row['id'] ?>&action=delivered">Delivered</a>

    <?php elseif (
        ($row['status'] === 'Ready' && $row['serving_type'] === 'Canteen') ||
        $row['status'] === 'Delivered'
    ): ?>
        <a class="action-btn" href="?id=<?= $row['id'] ?>&action=complete">Completed</a>
    <?php endif; ?>

</div>

<?php endwhile; ?>

<div class="back">
    <a href="../dashboard/vendor.php">Back to Dashboard</a>
</div>

</div>
</body>
</html>