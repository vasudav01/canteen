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
   HANDLE ACTIONS
========================= */
if (isset($_GET['action'], $_GET['id'])) {

    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("
            UPDATE bulk_orders
            SET status='Sent to Vendor'
            WHERE id=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    if ($action === 'reject') {
        $stmt = $conn->prepare("
            UPDATE bulk_orders
            SET status='Rejected'
            WHERE id=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    header("Location: bulk_orders_admin.php");
    exit;
}

/* =========================
   FETCH PENDING ORDERS
========================= */
$stmt = $conn->prepare("
    SELECT 
        bo.*,
        u.name AS requested_by,
        e.department
    FROM bulk_orders bo
    JOIN users u ON bo.requested_by_user_id = u.id
    JOIN employees e ON bo.requested_by_employee_id = e.id
    WHERE bo.status='Pending Admin Approval'
    ORDER BY bo.created_at DESC
");
$stmt->execute();
$orders = $stmt->get_result();
$total = $orders->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk Orders – Admin Approval</title>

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
    background:#f59e0b;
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

/* CARD */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
}

/* TABLE */
.table-wrap {
    overflow-x:auto;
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
    background:#fff7ed;
}

/* BUTTONS */
.btn {
    padding:6px 10px;
    border-radius:6px;
    font-size:12px;
    font-weight:600;
    text-decoration:none;
    color:#fff;
    margin:2px;
}

.approve { background:#16a34a; }
.reject { background:#dc2626; }

.btn:hover {
    opacity:.85;
}

/* EMPTY */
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
            <div class="title-icon">📦</div>
            <h2>Bulk Orders – Admin Approval</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Pending</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Meal</th>
                        <th>Shift</th>
                        <th>Serving</th>
                        <th>Reason</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty">
                                No pending bulk orders.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($row = $orders->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['order_date']) ?></td>
                    <td><?= htmlspecialchars($row['requested_by']) ?></td>
                    <td><?= htmlspecialchars($row['department']) ?></td>
                    <td><?= htmlspecialchars($row['meal_type']) ?></td>
                    <td><?= htmlspecialchars($row['shift']) ?></td>
                    <td><?= htmlspecialchars($row['serving_type']) ?></td>
                    <td><?= htmlspecialchars($row['reason']) ?></td>
                    <td><?= htmlspecialchars($row['work_location'] ?? '-') ?></td>
                    <td>
                        <a class="btn approve"
                           href="?id=<?= $row['id'] ?>&action=approve"
                           onclick="return confirm('Send this order to vendor?')">
                           Send to Vendor
                        </a>
                        <a class="btn reject"
                           href="?id=<?= $row['id'] ?>&action=reject"
                           onclick="return confirm('Reject this order?')">
                           Reject
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
