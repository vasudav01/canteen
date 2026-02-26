<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$today = date('Y-m-d');
$view  = $_GET['view'] ?? 'active';
$search = $_GET['search'] ?? '';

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

    header("Location: bulk_orders.php?view=".$view);
    exit;
}

/* ==========================
   BUILD QUERY
========================== */

$query = "
SELECT 
    bo.*,
    u.name AS requested_by,
    e.employee_code,
    e.department,
    e.designation
FROM bulk_orders bo
JOIN users u ON bo.requested_by_user_id = u.id
JOIN employees e ON bo.requested_by_employee_id = e.id
WHERE bo.order_date = ?
";

$params = [$today];
$types  = "s";

/* TAB FILTER */
if ($view == 'active') {
    $query .= " AND bo.status != 'Completed'";
} else {
    $query .= " AND bo.status = 'Completed'";
}

/* SEARCH */
if (!empty($search)) {
    $query .= " AND (
        u.name LIKE ? OR
        e.employee_code LIKE ? OR
        e.department LIKE ?
    )";

    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

$query .= " ORDER BY bo.created_at DESC";

$stmt = $conn->prepare($query);

if (!$stmt) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk Orders</title>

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

/* Tabs */
.tabs{
    display:flex;
    background:#fff;
    border-radius:18px;
    overflow:hidden;
    margin-bottom:12px;
}

.tabs a{
    flex:1;
    text-align:center;
    padding:10px;
    text-decoration:none;
    font-weight:600;
    font-size:13px;
    color:#1d2671;
}

.tabs a.active{
    background:linear-gradient(135deg,#1d2671,#2a3eb1);
    color:#fff;
}

/* Search */
.search-box{
    background:#fff;
    padding:10px;
    border-radius:16px;
    margin-bottom:12px;
}

.search-box input{
    width:100%;
    padding:8px;
    border-radius:8px;
    border:1px solid #ccc;
    margin-bottom:8px;
    font-size:12px;
}

.search-box button{
    width:100%;
    padding:8px;
    border:none;
    border-radius:10px;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    color:#fff;
    font-weight:600;
}

/* Card */
.card{
    background:#fff;
    border-radius:14px;
    padding:12px;
    margin-bottom:10px;
    box-shadow:0 10px 25px rgba(0,0,0,.25);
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

.date{
    font-size:11px;
    color:#2563eb;
    font-weight:600;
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
</style>
</head>
<body>

<div class="header">
    <div>📦 Bulk Orders</div>
    <a href="../dashboard/vendor.php" style="color:#fff;text-decoration:none;">⬅ Back</a>
</div>

<div class="main">

<div class="tabs">
    <a href="?view=active" class="<?= $view=='active'?'active':'' ?>">Active</a>
    <a href="?view=completed" class="<?= $view=='completed'?'active':'' ?>">Completed</a>
</div>

<div class="search-box">
<form method="GET">
    <input type="hidden" name="view" value="<?= $view ?>">
    <input type="text" name="search"
        placeholder="Search Name / Emp Code / Dept"
        value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
</form>
</div>

<?php if ($orders->num_rows === 0): ?>
<div class="empty">No Orders Found Today</div>
<?php endif; ?>

<?php while ($row = $orders->fetch_assoc()): ?>

<div class="card">

    <div class="card-header">
        <?= htmlspecialchars($row['requested_by']) ?>
        (<?= htmlspecialchars($row['employee_code']) ?>)
    </div>

    <div class="date">
        Today - <?= date('d M Y', strtotime($row['order_date'])) ?>
    </div>

    <div class="meta">
        <?= htmlspecialchars($row['department']) ?> • <?= $row['meal_type'] ?>
    </div>

    <div class="detail">Shift: <?= $row['shift'] ?> | <?= $row['serving_type'] ?></div>
    <div class="detail">Location: <?= htmlspecialchars($row['work_location'] ?? '-') ?></div>
    <div class="detail">Reason: <?= htmlspecialchars($row['reason']) ?></div>

    <div class="status">Status: <?= $row['status'] ?></div>

    <?php if ($view == 'active'): ?>

        <?php if ($row['status'] === 'Sent to Vendor'): ?>
            <a class="action-btn" href="?view=active&id=<?= $row['id'] ?>&action=ready">Mark Ready</a>

        <?php elseif ($row['status'] === 'Ready' && $row['serving_type'] === 'Parcel'): ?>
            <a class="action-btn" href="?view=active&id=<?= $row['id'] ?>&action=out">Out for Delivery</a>

        <?php elseif ($row['status'] === 'Out for Delivery'): ?>
            <a class="action-btn" href="?view=active&id=<?= $row['id'] ?>&action=delivered">Delivered</a>

        <?php elseif (
            ($row['status'] === 'Ready' && $row['serving_type'] === 'Canteen') ||
            $row['status'] === 'Delivered'
        ): ?>
            <a class="action-btn" href="?view=active&id=<?= $row['id'] ?>&action=complete">Completed</a>
        <?php endif; ?>

    <?php endif; ?>

</div>

<?php endwhile; ?>

</div>
</body>
</html>