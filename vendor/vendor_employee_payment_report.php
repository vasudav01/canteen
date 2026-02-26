<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');

/* =========================
   LOAD ACTIVE PRICING
========================= */
$pricing = [];
$res = $conn->query("
    SELECT meal_type, employee_price, company_price
    FROM meal_pricing
    WHERE status='Active'
");
while ($p = $res->fetch_assoc()) {
    $pricing[$p['meal_type']] = $p;
}

/* =========================
   FETCH EMPLOYEE MEAL COUNTS
========================= */
$stmt = $conn->prepare("
    SELECT 
        e.id AS employee_id,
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
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Employee Meal Payment Report (Vendor)</title>
<style>
body { font-family: Arial; background:#f4f6f8; }
.container { width:98%; margin:25px auto; background:#fff; padding:20px; }
table { width:100%; border-collapse:collapse; }
th, td { padding:8px; border:1px solid #ccc; text-align:center; font-size:13px; }
th { background:#2c3e50; color:#fff; }
</style>
</head>

<body>
<div class="container">

<h2>Employee Meal Payment Report (Vendor)</h2>

<form method="GET">
    From <input type="date" name="from" value="<?= $from ?>">
    To <input type="date" name="to" value="<?= $to ?>">
    <button type="submit">View</button>
</form>

<table>
<tr>
    <th>Month</th>
    <th>Emp Code</th>
    <th>Employee Name</th>
    <th>DOJ</th>
    <th>5+ Years</th>
    <th>Breakfast</th>
    <th>Lunch</th>
    <th>Dinner</th>
    <th>Employee ₹</th>
    <th>Company ₹</th>
</tr>

<?php while ($row = $result->fetch_assoc()) {

    $doj = new DateTime($row['date_of_joining']);
    $now = new DateTime();
    $fivePlus = ($doj->diff($now)->y >= 5);

    $empAmt = 0;
    $compAmt = 0;

    $meals = [
        'Breakfast' => $row['breakfast_qty'],
        'Lunch'     => $row['lunch_qty'],
        'Dinner'    => $row['dinner_qty']
    ];

    foreach ($meals as $meal => $qty) {
        if ($qty == 0) continue;

        $empPrice  = $pricing[$meal]['employee_price'];
        $compPrice = $pricing[$meal]['company_price'];

        if ($fivePlus) {
            // ✅ FULL MEAL COST PAID BY COMPANY
            $compAmt += ($empPrice + $compPrice) * $qty;
        } else {
            $empAmt  += $empPrice * $qty;
            $compAmt += $compPrice * $qty;
        }
    }
?>
<tr>
    <td><?= date('M Y', strtotime($from)) ?></td>
    <td><?= htmlspecialchars($row['employee_code']) ?></td>
    <td><?= htmlspecialchars($row['employee_name']) ?></td>
    <td><?= $row['date_of_joining'] ?></td>
    <td><?= $fivePlus ? 'YES' : 'NO' ?></td>
    <td><?= $row['breakfast_qty'] ?></td>
    <td><?= $row['lunch_qty'] ?></td>
    <td><?= $row['dinner_qty'] ?></td>
    <td>₹<?= number_format($empAmt, 2) ?></td>
    <td>₹<?= number_format($compAmt, 2) ?></td>
</tr>
<?php } ?>

</table>

<br>
<a href="../dashboard/vendor.php">⬅ Back</a>

</div>
</body>
</html>
