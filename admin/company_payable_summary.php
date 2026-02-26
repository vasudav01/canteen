<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');
$export = isset($_GET['export']);

/* =========================
   LOAD ACTIVE PRICING
========================= */
$pricing = [];
$res = $conn->query("
    SELECT meal_type, employee_price, company_price
    FROM meal_pricing
    WHERE status='active'
");
while ($p = $res->fetch_assoc()) {
    $pricing[$p['meal_type']] = $p;
}

/* =========================
   FETCH EMPLOYEE MEALS
========================= */
$stmt = $conn->prepare("
    SELECT 
        e.employee_code,
        e.date_of_joining,
        u.name AS employee_name,

        SUM(CASE WHEN eo.meal_type='Breakfast' THEN 1 ELSE 0 END) AS breakfast_qty,
        SUM(CASE WHEN eo.meal_type='Lunch' THEN 1 ELSE 0 END) AS lunch_qty,
        SUM(CASE WHEN eo.meal_type='Dinner' THEN 1 ELSE 0 END) AS dinner_qty

    FROM employees e
    JOIN users u ON u.id = e.user_id
    LEFT JOIN employee_orders eo 
        ON eo.employee_id = e.id
        AND eo.order_date BETWEEN ? AND ?
        AND eo.status IN ('Collected','Delivered','Consumed')

    GROUP BY e.id
    ORDER BY u.name
");
$stmt->bind_param("ss", $from, $to);
$stmt->execute();
$data = $stmt->get_result();

/* =========================
   CALCULATIONS
========================= */
$rows = [];
$grandEmp = 0;
$grandComp = 0;

while ($r = $data->fetch_assoc()) {

    $years = $r['date_of_joining']
        ? (new DateTime($r['date_of_joining']))->diff(new DateTime())->y
        : 0;

    $fivePlus = $years >= 5;

    $empAmt = 0;
    $compAmt = 0;

    foreach (['Breakfast','Lunch','Dinner'] as $meal) {

        $qty = $r[strtolower($meal) . '_qty'] ?? 0;
        if ($qty == 0) continue;

        $ep = $pricing[$meal]['employee_price'] ?? 0;
        $cp = $pricing[$meal]['company_price'] ?? 0;

        if ($fivePlus) {
            $compAmt += ($ep + $cp) * $qty;
        } else {
            $empAmt  += $ep * $qty;
            $compAmt += $cp * $qty;
        }
    }

    $grandEmp += $empAmt;
    $grandComp += $compAmt;

    $r['fivePlus'] = $fivePlus;
    $r['empAmt'] = $empAmt;
    $r['compAmt'] = $compAmt;

    $rows[] = $r;
}

/* =========================
   EXPORT MODE
========================= */
if ($export) {

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=company_payable_{$from}_to_{$to}.xls");

    echo "Month\tEmp Code\tEmployee\tDOJ\t5+ Years\tBreakfast\tLunch\tDinner\tEmployee ₹\tCompany ₹\n";

    foreach ($rows as $r) {
        echo date('M Y', strtotime($from)) . "\t"
           . $r['employee_code'] . "\t"
           . $r['employee_name'] . "\t"
           . $r['date_of_joining'] . "\t"
           . ($r['fivePlus'] ? 'YES' : 'NO') . "\t"
           . $r['breakfast_qty'] . "\t"
           . $r['lunch_qty'] . "\t"
           . $r['dinner_qty'] . "\t"
           . number_format($r['empAmt'],2) . "\t"
           . number_format($r['compAmt'],2) . "\n";
    }

    echo "\t\t\t\t\t\t\tTOTAL\t"
        . number_format($grandEmp,2) . "\t"
        . number_format($grandComp,2);

    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Company Payable Summary</title>

<style>
body {
    font-family: system-ui;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1600px;
    margin:40px auto;
    padding:0 20px;
}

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
    background:#0ea5e9;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.summary-cards {
    display:flex;
    gap:20px;
    margin-bottom:25px;
}

.card-box {
    background:#fff;
    padding:20px;
    border-radius:14px;
    box-shadow:0 10px 25px rgba(0,0,0,0.06);
    flex:1;
}

.card-box h4 {
    margin:0 0 10px;
    color:#64748b;
    font-weight:600;
}

.card-box .value {
    font-size:22px;
    font-weight:700;
}

.emp { color:#dc2626; }
.comp { color:#16a34a; }

.filter {
    background:#fff;
    padding:15px;
    border-radius:14px;
    margin-bottom:20px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
}

.filter input {
    padding:8px;
    margin-right:10px;
}

.filter button,
.export-btn {
    padding:8px 14px;
    border:none;
    border-radius:8px;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
}

.filter button { background:#0d6efd; color:#fff; }
.export-btn { background:#16a34a; color:#fff; }

.card {
    background:#fff;
    border-radius:18px;
    padding:20px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
}

table {
    width:100%;
    border-collapse:collapse;
}

th, td {
    padding:10px;
    border-bottom:1px solid #e2e8f0;
    text-align:center;
    font-size:13px;
}

th {
    background:#f8fafc;
    text-transform:uppercase;
    font-size:12px;
}

tfoot td {
    font-weight:700;
    background:#f1f5f9;
}
</style>
</head>

<body>

<div class="page">

    <div class="top-bar">
        <div class="title">
            <div class="title-icon">💰</div>
            <h2>Company Payable Summary</h2>
        </div>
        <a href="../dashboard/admin.php">← Dashboard</a>
    </div>

    <div class="summary-cards">
        <div class="card-box">
            <h4>Total Employee Contribution</h4>
            <div class="value emp">₹<?= number_format($grandEmp,2) ?></div>
        </div>
        <div class="card-box">
            <h4>Total Company Payable</h4>
            <div class="value comp">₹<?= number_format($grandComp,2) ?></div>
        </div>
    </div>

    <form method="GET" class="filter">
        From <input type="date" name="from" value="<?= $from ?>">
        To <input type="date" name="to" value="<?= $to ?>">
        <button type="submit">View</button>

        <a class="export-btn" href="?from=<?= $from ?>&to=<?= $to ?>&export=1">
            ⬇ Export Excel
        </a>
    </form>

    <div class="card">
        <table>
            <thead>
            <tr>
                <th>Month</th>
                <th>Emp Code</th>
                <th>Name</th>
                <th>DOJ</th>
                <th>5+ Years</th>
                <th>Breakfast</th>
                <th>Lunch</th>
                <th>Dinner</th>
                <th>Employee ₹</th>
                <th>Company ₹</th>
            </tr>
            </thead>

            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= date('M Y', strtotime($from)) ?></td>
                <td><?= htmlspecialchars($r['employee_code']) ?></td>
                <td><?= htmlspecialchars($r['employee_name']) ?></td>
                <td><?= $r['date_of_joining'] ?: '-' ?></td>
                <td><?= $r['fivePlus'] ? 'YES' : 'NO' ?></td>
                <td><?= $r['breakfast_qty'] ?></td>
                <td><?= $r['lunch_qty'] ?></td>
                <td><?= $r['dinner_qty'] ?></td>
                <td>₹<?= number_format($r['empAmt'],2) ?></td>
                <td>₹<?= number_format($r['compAmt'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>

            <tfoot>
            <tr>
                <td colspan="8">TOTAL</td>
                <td>₹<?= number_format($grandEmp,2) ?></td>
                <td>₹<?= number_format($grandComp,2) ?></td>
            </tr>
            </tfoot>

        </table>
    </div>

</div>

</body>
</html>
