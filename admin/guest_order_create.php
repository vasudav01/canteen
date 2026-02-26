<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$msg = "";
$error = "";

/* =========================
   DEFAULT TODAY DATE
========================= */
$today_display = date('d-m-Y');
$today_db      = date('Y-m-d');

/* =========================
   GET ACTIVE VENDOR
========================= */
$vendorRes = $conn->query("
    SELECT id FROM users 
    WHERE user_type='vendor' AND status='active'
    LIMIT 1
");

if ($vendorRes->num_rows === 0) {
    die("No active vendor found.");
}

$vendor_id = $vendorRes->fetch_assoc()['id'];

/* =========================
   LOAD ACTIVE PRICING
========================= */
$pricing = [];
$res = $conn->query("
    SELECT meal_type, (employee_price + company_price) AS full_price
    FROM meal_pricing
    WHERE status='active'
");

while ($r = $res->fetch_assoc()) {
    $pricing[$r['meal_type']] = $r['full_price'];
}

/* =========================
   SAVE GUEST ORDER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $guest_name = trim($_POST['guest_name']);
    $guest_type = $_POST['guest_type'];

    /* Convert dd-mm-yyyy to yyyy-mm-dd */
    $stay_from = DateTime::createFromFormat('d-m-Y', $_POST['stay_from'])->format('Y-m-d');
    $stay_to   = DateTime::createFromFormat('d-m-Y', $_POST['stay_to'])->format('Y-m-d');

    if ($stay_from > $stay_to) {
        $error = "Invalid stay period.";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO guest_visits
            (guest_name, guest_type, stay_from, stay_to, created_by)
            VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param(
            "ssssi",
            $guest_name,
            $guest_type,
            $stay_from,
            $stay_to,
            $_SESSION['user_id']
        );
        $stmt->execute();
        $visit_id = $conn->insert_id;

        $start = new DateTime($stay_from);
        $end   = new DateTime($stay_to);
        $end->modify('+1 day');

        $period = new DatePeriod($start, new DateInterval('P1D'), $end);

        foreach ($period as $dt) {

            $order_date = $dt->format('Y-m-d');

            foreach (['Breakfast','Lunch','Dinner'] as $meal) {

                $qty = (int)($_POST[$meal] ?? 0);
                if ($qty <= 0) continue;

                $unit  = $pricing[$meal] ?? 0;
                $total = $unit * $qty;

                $stmt = $conn->prepare("
                    INSERT INTO guest_orders
                    (
                        guest_visit_id,
                        order_date,
                        meal_type,
                        quantity,
                        serving_type,
                        guest_type,
                        vendor_id,
                        unit_price,
                        total_amount,
                        status,
                        created_by
                    )
                    VALUES (?,?,?,?, 'Canteen', ?, ?, ?, ?, 'Approved', ?)
                ");

                $stmt->bind_param(
                    "issisiddi",
                    $visit_id,
                    $order_date,
                    $meal,
                    $qty,
                    $guest_type,
                    $vendor_id,
                    $unit,
                    $total,
                    $_SESSION['user_id']
                );

                $stmt->execute();
            }
        }

        $msg = "Guest order created successfully.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Guest Order</title>

<style>
body { margin:0; font-family:system-ui; background:#f1f5f9; }
.page { max-width:500px; margin:40px auto; padding:0 20px; }
.card {
    background:#fff;
    padding:25px;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,.08);
}
h2 { text-align:center; margin-bottom:20px; }
label { font-size:13px; font-weight:600; margin-top:12px; display:block; }
input, select {
    width:100%;
    padding:11px;
    margin-top:6px;
    border-radius:10px;
    border:1px solid #cbd5e1;
}
.meals { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
button {
    width:100%;
    margin-top:20px;
    padding:12px;
    background:#2563eb;
    color:#fff;
    border:none;
    border-radius:12px;
    font-weight:700;
    cursor:pointer;
}
.alert-success {
    background:#dcfce7;
    color:#166534;
    padding:12px;
    border-radius:10px;
    margin-bottom:15px;
    text-align:center;
}
.alert-error {
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:10px;
    margin-bottom:15px;
    text-align:center;
}
.back { text-align:center; margin-top:15px; }
.back a { text-decoration:none; color:#2563eb; font-weight:600; }
</style>

<script>
/* Force dd-mm-yyyy format */
function formatDateInput(input) {
    let value = input.value.replace(/[^0-9]/g, '');
    if (value.length >= 2 && value.length <= 4)
        input.value = value.slice(0,2) + '-' + value.slice(2);
    else if (value.length > 4)
        input.value = value.slice(0,2) + '-' + value.slice(2,4) + '-' + value.slice(4,8);
}
</script>

</head>
<body>

<div class="page">
<div class="card">

<h2>🍽️ Create Guest Order</h2>

<?php if ($msg): ?><div class="alert-success"><?= $msg ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert-error"><?= $error ?></div><?php endif; ?>

<form method="POST">

<label>Guest Name</label>
<input type="text" name="guest_name" required>

<label>Guest Type</label>
<select name="guest_type" required>
    <option value="">Select</option>
    <option>Visitor</option>
    <option>Vendor</option>
    <option>Event</option>
    <option>Employee</option>
</select>

<label>Stay From (dd-mm-yyyy)</label>
<input type="text" name="stay_from"
       value="<?= $today_display ?>"
       onkeyup="formatDateInput(this)" required>

<label>Stay To (dd-mm-yyyy)</label>
<input type="text" name="stay_to"
       value="<?= $today_display ?>"
       onkeyup="formatDateInput(this)" required>

<label>Meals Per Day</label>
<div class="meals">
    <input type="number" name="Breakfast" placeholder="Breakfast Qty">
    <input type="number" name="Lunch" placeholder="Lunch Qty">
    <input type="number" name="Dinner" placeholder="Dinner Qty">
</div>

<button type="submit">Create Guest Order</button>

</form>

<div class="back">
    <a href="../dashboard/admin.php">⬅ Back to Dashboard</a>
</div>

</div>
</div>

</body>
</html>
