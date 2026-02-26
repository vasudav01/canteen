<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$msg = "";
$preview = null;

/* =========================
   STEP 1: CALCULATE PREVIEW
========================= */
if (isset($_POST['calculate'])) {

    $employee_id = intval($_POST['employee_id']);
    $from_date   = $_POST['from_date'];
    $to_date     = $_POST['to_date'];

    /* Fetch DOJ */
    $stmt = $conn->prepare("
        SELECT date_of_joining 
        FROM employees 
        WHERE id=?
    ");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();

    if (!$emp) {
        die("Invalid employee");
    }

    $years = (int)((strtotime($from_date) - strtotime($emp['date_of_joining'])) / (365*24*60*60));

    /* Meal pricing */
    $prices = [];
    $res = $conn->query("
        SELECT meal_type, employee_price, company_price
        FROM meal_pricing
        WHERE status='Active'
    ");
    while ($r = $res->fetch_assoc()) {
        $prices[$r['meal_type']] = $r;
    }

    /* Meal quantities */
    $stmt = $conn->prepare("
        SELECT meal_type, COUNT(*) qty
        FROM employee_orders
        WHERE employee_id=?
        AND order_date BETWEEN ? AND ?
        AND status IN ('Collected','Delivered','Consumed')
        GROUP BY meal_type
    ");
    $stmt->bind_param("iss", $employee_id, $from_date, $to_date);
    $stmt->execute();
    $res = $stmt->get_result();

    $b = $l = $d = 0;
    $empAmt = 0;
    $compAmt = 0;

    while ($o = $res->fetch_assoc()) {

        $meal = $o['meal_type'];
        $qty  = (int)$o['qty'];

        if ($meal === 'Breakfast') $b = $qty;
        if ($meal === 'Lunch')     $l = $qty;
        if ($meal === 'Dinner')    $d = $qty;

        if ($years >= 5) {
            // Full subsidy
            $compAmt += ($prices[$meal]['employee_price'] + $prices[$meal]['company_price']) * $qty;
        } else {
            $empAmt  += $prices[$meal]['employee_price'] * $qty;
            $compAmt += $prices[$meal]['company_price'] * $qty;
        }
    }

    $preview = compact(
        'employee_id','from_date','to_date',
        'b','l','d','empAmt','compAmt'
    );
}

/* =========================
   STEP 2: SAVE PAYMENT
========================= */
if (isset($_POST['save'])) {

    /* 🔐 Prevent duplicate month entry */
    $check = $conn->prepare("
        SELECT id FROM employee_payments
        WHERE employee_id=? AND from_date=? AND to_date=?
    ");
    $check->bind_param("iss", $_POST['employee_id'], $_POST['from_date'], $_POST['to_date']);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        die("Payment already exists for this period");
    }

    $stmt = $conn->prepare("
        INSERT INTO employee_payments
        (
            employee_id, from_date, to_date,
            breakfast_qty, lunch_qty, dinner_qty,
            employee_amount, company_amount,
            payment_mode, payment_status,
            vendor_marked_by, vendor_marked_at,
            remarks
        )
        VALUES (?,?,?,?,?,?,?,?,?,'Pending Admin Verification',?,NOW(),?)
    ");

    if (!$stmt) {
        die("SQL ERROR: " . $conn->error);
    }

    /* ✅ CORRECT TYPE STRING */
    $stmt->bind_param(
        "issiiiddsis",
        $_POST['employee_id'],
        $_POST['from_date'],
        $_POST['to_date'],
        $_POST['b'],
        $_POST['l'],
        $_POST['d'],
        $_POST['employee_amount'],
        $_POST['company_amount'],
        $_POST['payment_mode'],
        $_SESSION['user_id'],
        $_POST['remarks']
    );

    $stmt->execute();
    $msg = "✅ Payment entry submitted to Admin for verification";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Employee Payment Entry</title>
<style>
body { font-family: Arial; background:#f4f6f8; }
.container {
    width:520px;
    margin:50px auto;
    background:#fff;
    padding:25px;
    border-radius:8px;
}
input, select, textarea {
    width:100%;
    padding:8px;
    margin-bottom:10px;
}
button {
    width:100%;
    padding:10px;
    background:#007bff;
    color:#fff;
    border:none;
    border-radius:4px;
}
.preview {
    background:#f1f3f5;
    padding:12px;
    border-radius:6px;
    margin-bottom:12px;
}
.success { color:green; font-weight:bold; }
</style>
</head>

<body>
<div class="container">

<h2>Employee Payment Entry</h2>

<?php if ($msg): ?>
<p class="success"><?= $msg ?></p>
<?php endif; ?>

<form method="POST">

<select name="employee_id" required>
    <option value="">Select Employee</option>
    <?php
    $emps = $conn->query("
        SELECT e.id, u.name 
        FROM employees e
        JOIN users u ON u.id=e.user_id
        ORDER BY u.name
    ");
    while ($e = $emps->fetch_assoc()) {
        $sel = ($preview && $preview['employee_id']==$e['id']) ? 'selected' : '';
        echo "<option value='{$e['id']}' $sel>{$e['name']}</option>";
    }
    ?>
</select>

<input type="date" name="from_date" required value="<?= $preview['from_date'] ?? '' ?>">
<input type="date" name="to_date" required value="<?= $preview['to_date'] ?? '' ?>">

<?php if (!$preview): ?>
<button name="calculate">Calculate Meals</button>
<?php endif; ?>

<?php if ($preview): ?>
<div class="preview">
<b>Meal Count</b><br>
Breakfast: <?= $preview['b'] ?><br>
Lunch: <?= $preview['l'] ?><br>
Dinner: <?= $preview['d'] ?><br><br>

<b>Amounts</b><br>
Employee Pays: ₹<?= number_format($preview['empAmt'],2) ?><br>
Company Pays: ₹<?= number_format($preview['compAmt'],2) ?>
</div>

<input type="hidden" name="b" value="<?= $preview['b'] ?>">
<input type="hidden" name="l" value="<?= $preview['l'] ?>">
<input type="hidden" name="d" value="<?= $preview['d'] ?>">
<input type="hidden" name="employee_amount" value="<?= $preview['empAmt'] ?>">
<input type="hidden" name="company_amount" value="<?= $preview['compAmt'] ?>">

<select name="payment_mode" required>
    <option value="">Payment Mode</option>
    <option>Cash</option>
    <option>UPI</option>
    <option>Monthly Adjustment</option>
</select>

<textarea name="remarks" placeholder="Remarks"></textarea>

<button name="save">Confirm Payment Entry</button>
<?php endif; ?>

</form>

<br>
<a href="../dashboard/vendor.php">⬅ Back</a>

</div>
</body>
</html>
