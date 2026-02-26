<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = "";

/* FETCH EMPLOYEE */
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
if (!$emp) die("Employee profile missing");
$employee_id = $emp['id'];

/* HOD CHECK */
$stmt = $conn->prepare("SELECT 1 FROM department_hods WHERE hod_employee_id=?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$is_hod = $stmt->get_result()->num_rows > 0;

/* MEAL CUTOFFS */
$cutoffs = [];
$res = $conn->query("SELECT meal_type, cutoff_time FROM meal_cutoff");
while ($r = $res->fetch_assoc()) {
    $cutoffs[$r['meal_type']] = $r['cutoff_time'];
}

/* FORM SUBMIT */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $order_date = $_POST['order_date_iso'] ?? '';
    $meal_type = $_POST['meal_type'] ?? '';
    $shift = $_POST['shift'] ?? '';
    $quantity = intval($_POST['quantity'] ?? 0);
    $serving_type = $_POST['serving_type'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $work_location = $_POST['work_location'] ?? null;

    if (!$meal_type || !$order_date || !$shift || !$quantity || !$reason) {
        $msg = "❌ All fields are required";
    }

    if (
        !$msg &&
        $order_date === date('Y-m-d') &&
        isset($cutoffs[$meal_type]) &&
        date('H:i:s') > $cutoffs[$meal_type]
    ) {
        $msg = "❌ Cutoff time crossed for $meal_type";
    }

    if ($serving_type === 'Parcel' && !$work_location) {
        $msg = "❌ Work location required for Parcel";
    }

    if (!$msg) {
        $status = $is_hod ? 'Pending Admin Approval' : 'Pending HOD Approval';

        $stmt = $conn->prepare("
            INSERT INTO bulk_orders
            (requested_by_user_id, requested_by_employee_id, order_date, meal_type, shift,
             quantity, serving_type, reason, work_location, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iisssissss",
            $user_id,
            $employee_id,
            $order_date,
            $meal_type,
            $shift,
            $quantity,
            $serving_type,
            $reason,
            $work_location,
            $status
        );

        $stmt->execute();
        $msg = "SUCCESS";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bulk Meal Order</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;
    background:linear-gradient(135deg,#1d2671 0%,#2a3eb1 40%,#0f2027 100%);
    min-height:100vh;
}

/* HEADER */
.header{
    position:fixed;
    top:0;left:0;right:0;
    height:64px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 16px;
    background:rgba(0,0,0,.6);
    backdrop-filter:blur(12px);
    color:#fff;
}

.header-left{display:flex;align-items:center;gap:10px}
.logo{height:34px}
.header-title{font-weight:600;font-size:15px}

.icon-btn{
    width:38px;height:38px;
    border-radius:8px;
    display:flex;align-items:center;justify-content:center;
    text-decoration:none;color:#fff;
    background:rgba(255,255,255,.15);
}

/* MAIN */
.main{
    padding:90px 16px 30px;
    max-width:480px;
    margin:auto;
}

/* INFO */
.info-banner{
    background:#dcfce7;
    color:#065f46;
    padding:12px;
    border-radius:12px;
    margin-bottom:16px;
    font-size:13px;
    font-weight:600;
}

/* CARD */
.card{
    background:#fff;
    border-radius:20px;
    padding:22px;
    box-shadow:0 20px 50px rgba(0,0,0,.35);
    animation:fadeUp .5s ease;
}

@keyframes fadeUp{
    from{opacity:0;transform:translateY(20px)}
    to{opacity:1;transform:translateY(0)}
}

.field{margin-bottom:18px}

label{
    display:block;
    font-size:13px;
    font-weight:600;
    margin-bottom:6px;
    color:#334155;
}

input,select,textarea{
    width:100%;
    padding:14px;
    border-radius:14px;
    border:1px solid #e2e8f0;
    background:#f8fafc;
    font-size:14px;
}

textarea{resize:none;height:90px}

button{
    width:100%;
    padding:15px;
    border:none;
    border-radius:16px;
    background:linear-gradient(135deg,#1d2671,#c33764);
    color:#fff;
    font-weight:700;
    font-size:15px;
    margin-top:10px;
}

.error{
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:12px;
    margin-bottom:12px;
    text-align:center;
    font-weight:600;
}
</style>
</head>

<body>

<header class="header">
<div class="header-left">
    <img src="../assets/images/dblogo.png" class="logo">
    <div class="header-title">Bulk Meal Order</div>
</div>
<a href="../dashboard/employee.php" class="icon-btn">⬅</a>
</header>

<div class="main">

<div class="info-banner">
<?= $is_hod ? 'You are HOD – Order goes directly to Admin.' : 'Order goes to HOD for approval.' ?>
</div>

<div class="card">

<?php if ($msg && $msg !== "SUCCESS"): ?>
<div class="error"><?= $msg ?></div>
<?php endif; ?>

<form method="POST">

<div class="field">
<label>Meal Type</label>
<select name="meal_type" id="meal_type" required>
<option value="">Select Meal</option>
<option>Breakfast</option>
<option>Lunch</option>
<option>Dinner</option>
</select>
</div>

<div class="field">
<label>Order Date</label>
<input type="date" name="order_date_iso" value="<?= date('Y-m-d') ?>" required>
</div>

<div class="field">
<label>Shift</label>
<select name="shift" required>
<option value="">Select Shift</option>
<option>General</option>
<option>Hostel</option>
<option>A Shift</option>
<option>B Shift</option>
<option>C Shift</option>
</select>
</div>

<div class="field">
<label>Quantity</label>
<input type="number" name="quantity" min="1" required>
</div>

<div class="field">
<label>Serving Type</label>
<select name="serving_type" id="serving_type" required>
<option value="">Select</option>
<option value="Canteen">Eat at Canteen</option>
<option value="Parcel">Parcel</option>
</select>
</div>

<div class="field" id="location_field" style="display:none;">
<label>Work Location</label>
<input type="text" name="work_location">
</div>

<div class="field">
<label>Reason</label>
<textarea name="reason" required></textarea>
</div>

<button type="submit">Submit Bulk Order</button>

</form>
</div>
</div>

<?php if ($msg === "SUCCESS"): ?>
<script>
alert("Bulk order submitted successfully");
window.location.href="../dashboard/employee.php";
</script>
<?php endif; ?>

<script>
document.getElementById('serving_type').addEventListener('change',function(){
    document.getElementById('location_field').style.display =
        this.value==='Parcel'?'block':'none';
});
</script>

</body>
</html>
