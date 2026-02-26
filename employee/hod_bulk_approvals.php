<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

/* Get HOD employee_id */
$stmt = $conn->prepare("SELECT id, department FROM employees WHERE user_id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$hod = $stmt->get_result()->fetch_assoc();

if (!$hod) die("Employee record not found");

$hod_employee_id = $hod['id'];
$department = $hod['department'];

/* Verify HOD */
$stmt = $conn->prepare("
    SELECT 1 FROM department_hods
    WHERE department=? AND hod_employee_id=?
");
$stmt->bind_param("si", $department, $hod_employee_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) die("Access denied");

/* Handle Approve / Reject */
if (isset($_GET['action'], $_GET['id'])) {

    $id = (int)$_GET['id'];
    $status = ($_GET['action'] === 'approve')
        ? 'Pending Admin Approval'
        : 'Rejected';

    $stmt = $conn->prepare("UPDATE bulk_orders SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    header("Location: hod_bulk_approvals.php"); // ✅ FIXED
    exit;
}

/* Fetch pending bulk orders */
$stmt = $conn->prepare("
    SELECT bo.*, u.name AS requested_by
    FROM bulk_orders bo
    JOIN users u ON bo.requested_by_user_id = u.id
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.status='Pending HOD Approval'
      AND e.department=?
    ORDER BY bo.created_at DESC
");
$stmt->bind_param("s", $department);
$stmt->execute();
$orders = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HOD Bulk Approvals</title>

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

/* TITLE */
.page-title{
    font-size:18px;
    font-weight:800;
    margin-bottom:18px;
    color:#fff;
}

/* CARD */
.card{
    background:rgba(255,255,255,.96);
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
    background:linear-gradient(135deg,#f59e0b,#fbbf24);
    color:#fff;
}

/* QTY */
.qty{
    font-size:20px;
    font-weight:800;
    margin-bottom:12px;
    color:#1d2671;
}

/* ROW */
.row{
    margin-bottom:8px;
    font-size:14px;
}

.label{
    font-weight:600;
    color:#64748b;
}

/* ACTIONS */
.actions{
    display:flex;
    gap:12px;
    margin-top:18px;
}

.btn{
    flex:1;
    padding:14px;
    border-radius:14px;
    text-align:center;
    text-decoration:none;
    font-weight:700;
    font-size:14px;
    color:white;
    transition:.2s;
}

.btn:active{transform:scale(.97)}

.approve{
    background:linear-gradient(135deg,#16a34a,#22c55e);
}

.reject{
    background:linear-gradient(135deg,#dc2626,#ef4444);
}

/* EMPTY */
.empty{
    background:white;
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
    <div class="header-title">HOD Approvals</div>
</div>
<a href="../dashboard/employee.php" class="icon-btn">⬅</a>
</header>

<div class="main">

<div class="page-title">Pending Bulk Orders</div>

<?php if ($orders->num_rows === 0): ?>
<div class="empty">
    <h3>No Pending Requests</h3>
    <p>All bulk orders have been processed.</p>
</div>
<?php endif; ?>

<?php while($r = $orders->fetch_assoc()): ?>
<div class="card">

    <div class="card-top">
        <div><?= date('d-m-Y', strtotime($r['order_date'])) ?></div>
        <div class="badge">Pending</div>
    </div>

    <div class="qty">
        Quantity: <?= (int)$r['quantity'] ?>
    </div>

    <div class="row">
        <span class="label">Requested By:</span>
        <b><?= htmlspecialchars($r['requested_by']) ?></b>
    </div>

    <div class="row">
        <span class="label">Meal:</span>
        <?= htmlspecialchars($r['meal_type']) ?> | <?= htmlspecialchars($r['shift']) ?>
    </div>

    <div class="row">
        <span class="label">Serving:</span>
        <?= htmlspecialchars($r['serving_type']) ?>
    </div>

    <?php if (!empty($r['work_location'])): ?>
    <div class="row">
        <span class="label">Location:</span>
        <?= htmlspecialchars($r['work_location']) ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($r['reason'])): ?>
    <div class="row">
        <span class="label">Reason:</span>
        <?= htmlspecialchars($r['reason']) ?>
    </div>
    <?php endif; ?>

    <div class="actions">
        <a class="btn approve"
           href="?id=<?= $r['id'] ?>&action=approve"
           onclick="return confirm('Approve this bulk order?')">
           Approve
        </a>

        <a class="btn reject"
           href="?id=<?= $r['id'] ?>&action=reject"
           onclick="return confirm('Reject this bulk order?')">
           Reject
        </a>
    </div>

</div>
<?php endwhile; ?>

</div>

</body>
</html>
