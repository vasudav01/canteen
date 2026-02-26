<?php
session_start();
require_once __DIR__ . '/../config/db.php';

/* =========================
   SECURITY
========================= */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* =========================
   FILTERS
========================= */
$from   = $_GET['from'] ?? date('Y-m-01');
$to     = $_GET['to']   ?? date('Y-m-t');
$export = isset($_GET['export']);

/* =========================
   FETCH DATA
========================= */
$stmt = $conn->prepare("
    SELECT
        go.order_date,
        gv.guest_name,
        gv.guest_type,

        SUM(CASE WHEN go.meal_type='Breakfast' THEN go.quantity ELSE 0 END) AS breakfast_qty,
        SUM(CASE WHEN go.meal_type='Lunch' THEN go.quantity ELSE 0 END) AS lunch_qty,
        SUM(CASE WHEN go.meal_type='Dinner' THEN go.quantity ELSE 0 END) AS dinner_qty,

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
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$result = $stmt->get_result();
$totalRecords = $result->num_rows;

/* =========================
   EXPORT MODE
========================= */
if ($export) {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=guest_orders_{$from}_to_{$to}.xls");

    echo "Date\tGuest Name\tGuest Type\tBreakfast\tLunch\tDinner\tCompany Amount\tStatus\n";

    while ($r = $result->fetch_assoc()) {
        echo date('d/m/Y', strtotime($r['order_date'])) . "\t"
           . $r['guest_name'] . "\t"
           . $r['guest_type'] . "\t"
           . $r['breakfast_qty'] . "\t"
           . $r['lunch_qty'] . "\t"
           . $r['dinner_qty'] . "\t"
           . number_format($r['company_amount'],2) . "\t"
           . $r['final_status'] . "\n";
    }
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Guest Order Report</title>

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
    background:#7c3aed;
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

/* FILTER */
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

.status-Completed {
    background:#d1fae5;
    color:#065f46;
}

.status-InProgress {
    background:#fef9c3;
    color:#854d0e;
}

.total-row {
    background:#ecfdf5;
    font-weight:700;
    font-size:15px;
}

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
            <h2>Guest Order Reports</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $totalRecords ?> Records</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" class="filter-card">
        <input type="date" name="from" value="<?= $from ?>">
        <input type="date" name="to" value="<?= $to ?>">

        <button type="submit">View</button>

        <a class="export-btn"
           href="?from=<?= $from ?>&to=<?= $to ?>&export=1">
           ⬇ Export Excel
        </a>
    </form>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Guest Name</th>
                    <th>Guest Type</th>
                    <th>Breakfast</th>
                    <th>Lunch</th>
                    <th>Dinner</th>
                    <th>Company ₹</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>

            <?php
            $grandTotal = 0;
            if ($totalRecords === 0):
            ?>
                <tr>
                    <td colspan="8">
                        <div class="empty">No records found.</div>
                    </td>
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
                <td><strong>₹<?= number_format($row['company_amount'],2) ?></strong></td>
                <td>
                    <span class="status status-<?= str_replace(' ', '', $row['final_status']) ?>">
                        <?= $row['final_status'] ?>
                    </span>
                </td>
            </tr>
            <?php endwhile; endif; ?>

            <tr class="total-row">
                <td colspan="6">TOTAL COMPANY PAYABLE</td>
                <td colspan="2">₹<?= number_format($grandTotal,2) ?></td>
            </tr>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
