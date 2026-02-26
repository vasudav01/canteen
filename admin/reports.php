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

/* Defaults */
$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

/* Enforce max 90 days */
if (strtotime($to) - strtotime($from) > 90 * 24 * 60 * 60) {
    die("Date range cannot exceed 90 days");
}

/* Filters */
$meal_type = $_GET['meal_type'] ?? '';
$status    = $_GET['status'] ?? '';
$serving   = $_GET['serving'] ?? '';
$shift     = $_GET['shift'] ?? '';
$employee  = $_GET['employee'] ?? '';
$emp_code  = $_GET['emp_code'] ?? '';

/* BASE SQL */
$sql = "
SELECT 
    eo.*,
    u.name AS employee_name,
    e.employee_code,
    e.date_of_joining
FROM employee_orders eo
JOIN users u ON eo.user_id = u.id
JOIN employees e ON e.user_id = u.id
WHERE eo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

/* Dynamic filters */
if ($meal_type) {
    $sql .= " AND eo.meal_type=?";
    $params[] = $meal_type;
    $types .= "s";
}
if ($status) {
    $sql .= " AND eo.status=?";
    $params[] = $status;
    $types .= "s";
}
if ($serving) {
    $sql .= " AND eo.serving_type=?";
    $params[] = $serving;
    $types .= "s";
}
if ($shift) {
    $sql .= " AND eo.shift=?";
    $params[] = $shift;
    $types .= "s";
}
if ($employee) {
    $sql .= " AND u.name LIKE ?";
    $params[] = "%$employee%";
    $types .= "s";
}
if ($emp_code) {
    $sql .= " AND e.employee_code LIKE ?";
    $params[] = "%$emp_code%";
    $types .= "s";
}

$sql .= " ORDER BY eo.order_date DESC, eo.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$total = $result->num_rows;

$exportQuery = http_build_query($_GET);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Reports</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1600px;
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
    background:#0d6efd;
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
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:1100px;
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
}

tbody tr:hover {
    background:#eff6ff;
}

.status {
    padding:5px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-Booked { background:#fef9c3; color:#854d0e; }
.status-Ready { background:#d1fae5; color:#065f46; }
.status-Collected { background:#dbeafe; color:#1e40af; }
.status-Delivered { background:#d1fae5; color:#065f46; }
.status-Outfordelivery { background:#fce7f3; color:#be185d; }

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
            <h2>Admin Order Reports</h2>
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

        <select name="meal_type">
            <option value="">All Meals</option>
            <option <?= $meal_type=='Breakfast'?'selected':'' ?>>Breakfast</option>
            <option <?= $meal_type=='Lunch'?'selected':'' ?>>Lunch</option>
            <option <?= $meal_type=='Dinner'?'selected':'' ?>>Dinner</option>
        </select>

        <select name="status">
            <option value="">All Status</option>
            <option <?= $status=='Booked'?'selected':'' ?>>Booked</option>
            <option <?= $status=='Ready'?'selected':'' ?>>Ready</option>
            <option <?= $status=='Collected'?'selected':'' ?>>Collected</option>
            <option <?= $status=='Out for delivery'?'selected':'' ?>>Out for delivery</option>
            <option <?= $status=='Delivered'?'selected':'' ?>>Delivered</option>
        </select>

        <select name="serving">
            <option value="">Serving</option>
            <option <?= $serving=='Parcel'?'selected':'' ?>>Parcel</option>
            <option <?= $serving=='Canteen'?'selected':'' ?>>Canteen</option>
        </select>

        <select name="shift">
            <option value="">Shift</option>
            <option <?= $shift=='General'?'selected':'' ?>>General</option>
            <option <?= $shift=='Hostel'?'selected':'' ?>>Hostel</option>
            <option <?= $shift=='A Shift'?'selected':'' ?>>A Shift</option>
            <option <?= $shift=='B Shift'?'selected':'' ?>>B Shift</option>
            <option <?= $shift=='C Shift'?'selected':'' ?>>C Shift</option>
        </select>

        <input type="text" name="employee"
               placeholder="Employee name"
               value="<?= htmlspecialchars($employee) ?>">

        <input type="text" name="emp_code"
               placeholder="Employee ID"
               value="<?= htmlspecialchars($emp_code) ?>">

        <button type="submit">Filter</button>

        <a class="export-btn"
           href="export_reports.php?<?= $exportQuery ?>">
           ⬇ Export Excel
        </a>

    </form>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee ID</th>
                    <th>Employee</th>
                    <th>DOJ</th>
                    <th>Meal</th>
                    <th>Shift</th>
                    <th>Serving</th>
                    <th>Status</th>
                    <th>Ordered At</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($total === 0): ?>
                <tr>
                    <td colspan="9">
                        <div class="empty">
                            No records found.
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['order_date'] ?></td>
                <td><?= htmlspecialchars($row['employee_code']) ?></td>
                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                <td>
                    <?= $row['date_of_joining']
                        ? date('d-m-Y', strtotime($row['date_of_joining']))
                        : '-' ?>
                </td>
                <td><?= $row['meal_type'] ?></td>
                <td><?= $row['shift'] ?></td>
                <td><?= $row['serving_type'] ?></td>
                <td>
                    <span class="status status-<?= str_replace(' ', '', $row['status']) ?>">
                        <?= $row['status'] ?>
                    </span>
                </td>
                <td><?= $row['created_at'] ?></td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
