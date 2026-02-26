<?php
session_start();
require_once __DIR__ . '/../config/db.php';

/* =========================
   ADMIN SECURITY
========================= */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* =========================
   FILTERS
========================= */
$from       = $_GET['from'] ?? date('Y-m-d');
$to         = $_GET['to'] ?? date('Y-m-d');
$status     = $_GET['status'] ?? '';
$department = $_GET['department'] ?? '';
$meal_type  = $_GET['meal_type'] ?? '';
$serving    = $_GET['serving_type'] ?? '';

$sql = "
SELECT 
    bo.*,
    u.name AS requested_by,
    e.department
FROM bulk_orders bo
JOIN users u ON bo.requested_by_user_id = u.id
JOIN employees e ON bo.requested_by_employee_id = e.id
WHERE bo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

if ($status) {
    $sql .= " AND bo.status=?";
    $params[] = $status;
    $types .= "s";
}
if ($department) {
    $sql .= " AND e.department LIKE ?";
    $params[] = "%$department%";
    $types .= "s";
}
if ($meal_type) {
    $sql .= " AND bo.meal_type=?";
    $params[] = $meal_type;
    $types .= "s";
}
if ($serving) {
    $sql .= " AND bo.serving_type=?";
    $params[] = $serving;
    $types .= "s";
}

$sql .= " ORDER BY bo.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk Order Reports</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1500px;
    margin:40px auto;
    padding:0 20px;
}

/* HEADER */
.top-bar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.title {
    display:flex;
    align-items:center;
    gap:15px;
}

.title-icon {
    background:#6f42c1;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.badge {
    background:#e2e8f0;
    padding:6px 12px;
    border-radius:999px;
    font-weight:600;
}

.back {
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* FILTER CARD */
.filter-card {
    background:#fff;
    border-radius:18px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
}

.filter-card input,
.filter-card select {
    padding:10px;
    border-radius:8px;
    border:1px solid #cbd5e1;
}

.filter-card button {
    padding:10px 14px;
    border:none;
    border-radius:8px;
    background:#0d6efd;
    color:#fff;
    font-weight:600;
    cursor:pointer;
}

.export-btn {
    background:#16a34a;
    color:#fff;
    padding:10px 14px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
}

/* TABLE */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
}

thead th {
    background:#f8fafc;
    padding:14px;
    font-size:12px;
    text-transform:uppercase;
    border-bottom:2px solid #e2e8f0;
    text-align:center;
}

tbody td {
    padding:14px;
    border-bottom:1px solid #edf2f7;
    text-align:center;
    font-size:14px;
}

tbody tr:hover {
    background:#f3e8ff;
}

.status {
    padding:5px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-PendingHODApproval { background:#fef9c3; color:#854d0e; }
.status-PendingAdminApproval { background:#fef9c3; color:#854d0e; }
.status-SenttoVendor { background:#dbeafe; color:#1e40af; }
.status-Ready { background:#d1fae5; color:#065f46; }
.status-Delivered { background:#d1fae5; color:#065f46; }
.status-Rejected { background:#fee2e2; color:#991b1b; }

.empty {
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
            <h2>Bulk Order Reports</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Records</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" class="filter-card">
        <input type="date" name="from" value="<?= $from ?>" required>
        <input type="date" name="to" value="<?= $to ?>" required>

        <select name="status">
            <option value="">All Status</option>
            <option <?= $status=='Pending HOD Approval'?'selected':'' ?>>Pending HOD Approval</option>
            <option <?= $status=='Pending Admin Approval'?'selected':'' ?>>Pending Admin Approval</option>
            <option <?= $status=='Sent to Vendor'?'selected':'' ?>>Sent to Vendor</option>
            <option <?= $status=='Ready'?'selected':'' ?>>Ready</option>
            <option <?= $status=='Delivered'?'selected':'' ?>>Delivered</option>
            <option <?= $status=='Completed'?'selected':'' ?>>Completed</option>
            <option <?= $status=='Rejected'?'selected':'' ?>>Rejected</option>
        </select>

        <input type="text" name="department" placeholder="Department"
               value="<?= htmlspecialchars($department) ?>">

        <select name="meal_type">
            <option value="">Meal</option>
            <option <?= $meal_type=='Breakfast'?'selected':'' ?>>Breakfast</option>
            <option <?= $meal_type=='Lunch'?'selected':'' ?>>Lunch</option>
            <option <?= $meal_type=='Dinner'?'selected':'' ?>>Dinner</option>
        </select>

        <select name="serving_type">
            <option value="">Serving</option>
            <option <?= $serving=='Canteen'?'selected':'' ?>>Canteen</option>
            <option <?= $serving=='Parcel'?'selected':'' ?>>Parcel</option>
        </select>

        <button type="submit">Filter</button>

        <a class="export-btn"
           href="bulk_orders_export.php?<?= http_build_query($_GET) ?>">
           ⬇ Export Excel
        </a>
    </form>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Meal</th>
                    <th>Shift</th>
                    <th>Serving</th>
                    <th>Qty</th>
                    <th>Reason</th>
                    <th>Location</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($total === 0): ?>
                <tr>
                    <td colspan="10">
                        <div class="empty">
                            No bulk orders found.
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['order_date'] ?></td>
                <td><?= htmlspecialchars($row['requested_by']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= $row['meal_type'] ?></td>
                <td><?= $row['shift'] ?></td>
                <td><?= $row['serving_type'] ?></td>
                <td><strong><?= $row['quantity'] ?></strong></td>
                <td><?= htmlspecialchars($row['reason']) ?></td>
                <td><?= htmlspecialchars($row['work_location'] ?? '-') ?></td>
                <td>
                    <span class="status status-<?= str_replace(' ', '', $row['status']) ?>">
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
