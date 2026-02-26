<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* =========================
   FILTERS
========================= */

$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = "";

/* Date filter */
if (!empty($from)) {
    $where[] = "bo.order_date >= ?";
    $params[] = $from;
    $types .= "s";
}

if (!empty($to)) {
    $where[] = "bo.order_date <= ?";
    $params[] = $to;
    $types .= "s";
}

/* Status filter */
if (!empty($status)) {
    $where[] = "bo.status = ?";
    $params[] = $status;
    $types .= "s";
}

/* Build WHERE clause */
$whereSQL = "";
if (!empty($where)) {
    $whereSQL = "WHERE " . implode(" AND ", $where);
}

/* =========================
   FETCH DATA
========================= */

$query = "
    SELECT 
        bo.*,
        u.name AS requested_by,
        e.department,
        e.employee_code
    FROM bulk_orders bo
    JOIN users u ON bo.requested_by_user_id = u.id
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.status != 'Pending Admin Approval'
    " . (!empty($whereSQL) ? " AND " . substr($whereSQL, 6) : "") . "
    ORDER BY bo.order_date DESC, bo.created_at DESC
";


$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$orders = $stmt->get_result();
$total = $orders->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vendor Bulk Orders History</title>

<style>
body{
    font-family: system-ui;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page{
    max-width:1400px;
    margin:30px auto;
    padding:0 20px;
}

/* HEADER */
.top-bar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.title{
    display:flex;
    align-items:center;
    gap:12px;
}

.title-icon{
    background:#2563eb;
    color:#fff;
    padding:12px;
    border-radius:12px;
}

.badge{
    background:#e2e8f0;
    padding:6px 12px;
    border-radius:999px;
    font-weight:600;
}

.back{
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* FILTER CARD */
.filter-card{
    background:#fff;
    padding:20px;
    border-radius:16px;
    margin-bottom:20px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
}

.filter-card input,
.filter-card select{
    padding:10px;
    border-radius:8px;
    border:1px solid #cbd5e1;
}

.filter-card button{
    padding:10px 16px;
    border:none;
    border-radius:8px;
    background:#2563eb;
    color:#fff;
    font-weight:600;
    cursor:pointer;
}

/* TABLE CARD */
.card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:20px;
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

tbody tr:hover{
    background:#eff6ff;
}

/* STATUS BADGES */
.status{
    padding:6px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-Sent\ to\ Vendor{ background:#e0f2fe; color:#0369a1; }
.status-Ready{ background:#fde68a; color:#92400e; }
.status-Completed{ background:#dcfce7; color:#166534; }
.status-Rejected{ background:#fee2e2; color:#991b1b; }

.empty{
    text-align:center;
    padding:40px;
    color:#64748b;
}
</style>
</head>

<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">📊</div>
            <h2>Vendor Bulk Orders</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Records</span>
            <a class="back" href="../dashboard/vendor.php">← Dashboard</a>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" class="filter-card">

        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">

        <select name="status">
            <option value="">All Status</option>
            <option value="Sent to Vendor" <?= $status=="Sent to Vendor"?"selected":"" ?>>Sent to Vendor</option>
            <option value="Ready" <?= $status=="Ready"?"selected":"" ?>>Ready</option>
            <option value="Completed" <?= $status=="Completed"?"selected":"" ?>>Completed</option>
            <option value="Rejected" <?= $status=="Rejected"?"selected":"" ?>>Rejected</option>
        </select>

        <button type="submit">Filter</button>

    </form>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee ID</th>
                    <th>Requested By</th>
                    <th>Department</th>
                    <th>Meal</th>
                    <th>Shift</th>
                    <th>Qty</th>
                    <th>Serving</th>
                    <th>Location</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($total === 0): ?>
                <tr>
                    <td colspan="11">
                        <div class="empty">No records found.</div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $orders->fetch_assoc()): ?>
            <tr>
                <td><?= date('d-m-Y', strtotime($row['order_date'])) ?></td>
                <td><?= htmlspecialchars($row['employee_code']) ?></td>
                <td><?= htmlspecialchars($row['requested_by']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= $row['meal_type'] ?></td>
                <td><?= $row['shift'] ?></td>
                <td><?= $row['quantity'] ?></td>
                <td><?= $row['serving_type'] ?></td>
                <td><?= htmlspecialchars($row['work_location'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['reason']) ?></td>
                <td>
                    <span class="status status-<?= str_replace(' ','\\ ', $row['status']) ?>">
                        <?= $row['status'] ?>
                    </span>
                </td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
