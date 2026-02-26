<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$view = $_GET['view'] ?? 'all';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');

/* ===============================
   QUERY LOGIC
================================ */

if ($view === 'completed') {

    /* COMPLETED GUEST WISE ONLY */
    $stmt = $conn->prepare("
        SELECT
            go.order_date,
            gv.guest_name,
            gv.guest_type,

            COUNT(CASE WHEN go.meal_type='Breakfast' THEN 1 END) AS breakfast_qty,
            COUNT(CASE WHEN go.meal_type='Lunch' THEN 1 END) AS lunch_qty,
            COUNT(CASE WHEN go.meal_type='Dinner' THEN 1 END) AS dinner_qty,

            SUM(go.total_amount) AS company_amount

        FROM guest_orders go
        JOIN guest_visits gv ON gv.id = go.guest_visit_id
        WHERE go.order_date BETWEEN ? AND ?
        AND go.status = 'Completed'
        GROUP BY go.order_date, go.guest_visit_id
        HAVING COUNT(*) = SUM(CASE WHEN go.status='Completed' THEN 1 ELSE 0 END)
        ORDER BY go.order_date DESC, gv.guest_name
    ");

} else {

    /* DEFAULT (EXISTING LOGIC) */
    $stmt = $conn->prepare("
        SELECT
            go.order_date,
            gv.guest_name,
            gv.guest_type,

            COUNT(CASE WHEN go.meal_type='Breakfast' THEN 1 END) AS breakfast_qty,
            COUNT(CASE WHEN go.meal_type='Lunch' THEN 1 END) AS lunch_qty,
            COUNT(CASE WHEN go.meal_type='Dinner' THEN 1 END) AS dinner_qty,

            SUM(go.total_amount) AS company_amount,

            CASE
                WHEN SUM(CASE WHEN go.status != 'Completed' THEN 1 ELSE 0 END) = 0
                THEN 'Completed'
                ELSE 'In Progress'
            END AS final_status

        FROM guest_orders go
        JOIN guest_visits gv ON gv.id = go.guest_visit_id
        WHERE go.order_date BETWEEN ? AND ?
        GROUP BY go.order_date, go.guest_visit_id
        ORDER BY go.order_date DESC, gv.guest_name
    ");
}

if (!$stmt) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$result = $stmt->get_result();
$totalRecords = $result->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vendor Guest Order History</title>

<style>
body{
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
}
.page{
    max-width:1400px;
    margin:40px auto;
    padding:0 20px;
}
.top-bar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}
.title{
    display:flex;
    align-items:center;
    gap:15px;
}
.title-icon{
    background:#7c3aed;
    color:#fff;
    padding:14px;
    border-radius:14px;
}
.badge{
    background:#e2e8f0;
    padding:6px 12px;
    border-radius:999px;
}
.back{
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* TABS */
.tabs{
    display:flex;
    margin-bottom:20px;
    background:#e2e8f0;
    border-radius:30px;
    overflow:hidden;
}
.tabs a{
    flex:1;
    text-align:center;
    padding:10px;
    text-decoration:none;
    font-weight:700;
    font-size:13px;
    color:#334155;
}
.tabs a.active{
    background:#7c3aed;
    color:#fff;
}

.filter-card{
    background:#fff;
    border-radius:18px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}
.filter-card input{
    padding:10px;
    border-radius:8px;
    border:1px solid #cbd5e1;
}
.filter-card button{
    padding:10px 14px;
    border:none;
    border-radius:8px;
    background:#7c3aed;
    color:#fff;
    font-weight:600;
}

.card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
    overflow-x:auto;
}
table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
}
thead th{
    background:#f8fafc;
    padding:14px;
    font-size:12px;
    text-transform:uppercase;
    border-bottom:2px solid #e2e8f0;
    text-align:center;
}
tbody td{
    padding:14px;
    border-bottom:1px solid #edf2f7;
    text-align:center;
}
.status{
    padding:6px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}
.status-Completed{
    background:#d1fae5;
    color:#065f46;
}
.status-InProgress{
    background:#fef9c3;
    color:#854d0e;
}
.total-row{
    background:#ecfdf5;
    font-weight:700;
}
.empty{
    text-align:center;
    padding:40px;
    color:#64748b;
}
</style>
</head>

<body>
<div class="page">

<div class="top-bar">
    <div class="title">
        <div class="title-icon">👥</div>
        <h2>Vendor Guest Order History</h2>
    </div>

    <div style="display:flex;gap:20px;">
        <span class="badge"><?= $totalRecords ?> Records</span>
        <a class="back" href="../dashboard/vendor.php">← Dashboard</a>
    </div>
</div>

<!-- NEW TAB -->
<div class="tabs">
    <a href="?view=all&from=<?= $from ?>&to=<?= $to ?>"
       class="<?= $view=='all'?'active':'' ?>">All Orders</a>

    <a href="?view=completed&from=<?= $from ?>&to=<?= $to ?>"
       class="<?= $view=='completed'?'active':'' ?>">
       Completed Order (Guest Wise)
    </a>
</div>

<form method="GET" class="filter-card">
    <input type="hidden" name="view" value="<?= $view ?>">
    <input type="date" name="from" value="<?= $from ?>">
    <input type="date" name="to" value="<?= $to ?>">
    <button type="submit">Filter</button>
</form>

<div class="card">
<table>
<thead>
<tr>
    <th>Date</th>
    <th>Guest Name</th>
    <th>Guest Type</th>
    <th>Breakfast Qty</th>
    <th>Lunch Qty</th>
    <th>Dinner Qty</th>
    <?php if ($view === 'completed'): ?>
    <th>Total ₹</th>
    <?php endif; ?>
    <?php if ($view !== 'completed'): ?>
    <th>Status</th>
    <?php endif; ?>
</tr>
</thead>
<tbody>

<?php
$grandTotal = 0;
 
if ($totalRecords === 0):
?>
<tr>
    <td colspan="7"><div class="empty">No records found.</div></td>
</tr>
<?php
else:
while ($row = $result->fetch_assoc()):
    $grandTotal += $row['company_amount'];
?>
<tr>
    <td><?= date('d/m/Y', strtotime($row['order_date'])) ?></td>
    <td><?= htmlspecialchars($row['guest_name']) ?></td>
    <td><?= htmlspecialchars($row['guest_type']) ?></td>
    <td><?= $row['breakfast_qty'] ?></td>
    <td><?= $row['lunch_qty'] ?></td>
    <td><?= $row['dinner_qty'] ?></td>
    <?php if ($view === 'completed'): ?>
    <td><strong>₹<?= number_format($row['company_amount'],2) ?></strong></td>
    <?php endif; ?>

    <?php if ($view !== 'completed'): ?>
    <td>
        <span class="status status-<?= str_replace(' ','',$row['final_status']) ?>">
            <?= $row['final_status'] ?>
        </span>
    </td>
    <?php endif; ?>
</tr>
<?php endwhile; endif; ?>

<tr class="total-row">
    <td colspan="6">TOTAL COMPANY PAYABLE</td>
    <td colspan="1">
        ₹<?= number_format($grandTotal,2) ?>
    </td>
</tr>

</tbody>
</table>
</div>

</div>
</body>
</html>
