<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    exit;
}

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-t');

/* =========================
   LOAD ACTIVE MEAL PRICING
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

/* =========================
   EXCEL HEADERS
========================= */
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Company_Payable_{$from}_to_{$to}.xls");
header("Pragma: no-cache");
header("Expires: 0");

/* Month / Range Label */
$monthLabel = (date('Y-m', strtotime($from)) === date('Y-m', strtotime($to)))
    ? date('M Y', strtotime($from))
    : date('d-m-Y', strtotime($from)) . " to " . date('d-m-Y', strtotime($to));

echo "Period\tEmp Code\tEmployee Name\tDOJ\t5+ Years\tBreakfast\tLunch\tDinner\tEmployee Amount\tCompany Amount\n";

$grandEmpTotal  = 0;
$grandCompTotal = 0;

while ($row = $result->fetch_assoc()) {

    $doj = new DateTime($row['date_of_joining']);
    $now = new DateTime();
    $fivePlus = ($doj->diff($now)->y >= 5);

    $empAmt  = 0;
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
            // ✅ FULL COST TO COMPANY
            $compAmt += ($empPrice + $compPrice) * $qty;
        } else {
            $empAmt  += $empPrice * $qty;
            $compAmt += $compPrice * $qty;
        }
    }

    $grandEmpTotal  += $empAmt;
    $grandCompTotal += $compAmt;

    echo
        $monthLabel . "\t" .
        $row['employee_code'] . "\t" .
        $row['employee_name'] . "\t" .
        $row['date_of_joining'] . "\t" .
        ($fivePlus ? 'YES' : 'NO') . "\t" .
        $row['breakfast_qty'] . "\t" .
        $row['lunch_qty'] . "\t" .
        $row['dinner_qty'] . "\t" .
        number_format($empAmt, 2) . "\t" .
        number_format($compAmt, 2) . "\n";
}

/* =========================
   GRAND TOTAL (ACCOUNTS)
========================= */
echo "\t\t\t\t\t\tTOTAL\t" .
     number_format($grandEmpTotal, 2) . "\t" .
     number_format($grandCompTotal, 2);

exit;
