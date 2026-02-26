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

$from   = $_GET['from']   ?? date('Y-m-d');
$to     = $_GET['to']     ?? date('Y-m-d');
$search = trim($_GET['search'] ?? '');

$sql = "
SELECT 
    eo.*,
    u.name AS employee_name
FROM employee_orders eo
JOIN users u ON eo.user_id = u.id
WHERE eo.order_date BETWEEN ? AND ?
";

$params = [$from, $to];
$types  = "ss";

if ($search !== '') {
    $sql .= " AND (
        u.name LIKE ? OR
        eo.meal_type LIKE ? OR
        eo.shift LIKE ? OR
        eo.serving_type LIKE ? OR
        eo.status LIKE ?
    )";

    $searchParam = "%$search%";
    $params = array_merge($params, [
        $searchParam,
        $searchParam,
        $searchParam,
        $searchParam,
        $searchParam
    ]);
    $types .= "sssss";
}

$sql .= " ORDER BY eo.order_date DESC, eo.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();
$total = $orders->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Order Control</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1400px;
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
    background:#dc3545;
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
    border-radius:14px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
}

.filter-card input {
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

.filter-card button:hover {
    background:#0b5ed7;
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
    padding:16px;
    font-size:12px;
    text-transform:uppercase;
    border-bottom:2px solid #e2e8f0;
    text-align:center;
}

tbody td {
    padding:16px;
    border-bottom:1px solid #edf2f7;
    text-align:center;
    font-size:14px;
}

tbody tr:hover {
    background:#fff1f2;
}

.status {
    padding:5px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-Cancelled { background:#fee2e2; color:#991b1b; }
.status-Confirmed { background:#d1fae5; color:#065f46; }
.status-Pending { background:#fef9c3; color:#854d0e; }

.btn {
    padding:6px 10px;
    border-radius:6px;
    font-size:12px;
    font-weight:600;
    text-decoration:none;
    color:#fff;
    margin:2px;
}

.cancel { background:#dc3545; }
.override { background:#0d6efd; }

.empty {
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
            <div class="title-icon">📋</div>
            <h2>Admin Order Control</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Orders</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- FILTER + SEARCH -->
    <form method="GET" class="filter-card">
        From:
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" required>

        To:
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" required>

        <input type="text" name="search"
               placeholder="Search employee, meal, shift, status..."
               value="<?= htmlspecialchars($search) ?>">

        <button type="submit">Filter</button>
    </form>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Meal</th>
                    <th>Shift</th>
                    <th>Serving</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($total === 0): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            No orders found.
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $orders->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['order_date']) ?></td>
                <td><?= htmlspecialchars($row['employee_name']) ?></td>
                <td><?= htmlspecialchars($row['meal_type']) ?></td>
                <td><?= htmlspecialchars($row['shift']) ?></td>
                <td><?= htmlspecialchars($row['serving_type']) ?></td>
                <td>
                    <span class="status status-<?= str_replace(' ', '', $row['status']) ?>">
                        <?= htmlspecialchars($row['status']) ?>
                    </span>
                </td>
                <td>
                    <?php if ($row['status'] !== 'Cancelled'): ?>
                        <a class="btn cancel"
                           href="update_order_status.php?id=<?= $row['id'] ?>&action=cancel"
                           onclick="return confirm('Cancel this order?')">
                           Cancel
                        </a>
                        <a class="btn override"
                           href="update_order_status.php?id=<?= $row['id'] ?>&action=override">
                           Override
                        </a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
