<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employee') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = "";

/* FETCH employee_id */
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Employee profile not found. Contact admin.");
}
$employee_id = $res->fetch_assoc()['id'];

/* FETCH MEAL CUTOFFS */
$cutoffs = [];
$res = $conn->query("SELECT meal_type, cutoff_time FROM meal_cutoff");
while ($r = $res->fetch_assoc()) {
    $cutoffs[$r['meal_type']] = $r['cutoff_time'];
}

/* HANDLE SUBMIT */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $meal_type     = $_POST['meal_type'] ?? '';
    $order_date    = $_POST['order_date'] ?? '';
    $shift         = $_POST['shift'] ?? '';
    $serving_type  = $_POST['serving_type'] ?? 'Canteen';
    $work_location = $_POST['work_location'] ?? null;

    if (!$meal_type || !$order_date || !$shift) {
        $msg = "❌ Missing required fields";
    }

    if (!$msg && $order_date === date('Y-m-d') && isset($cutoffs[$meal_type])) {
        if (date('H:i:s') > $cutoffs[$meal_type]) {
            $msg = "❌ Cutoff time crossed for $meal_type";
        }
    }

    if (!$msg) {
        if (in_array($shift, ['General','Hostel'])) {
            $serving_type = 'Canteen';
            $work_location = null;
        }
        if (in_array($shift,['A Shift','B Shift','C Shift']) && $serving_type==='Parcel' && !$work_location) {
            $msg = "❌ Control Room is required for Parcel orders";
        }
    }

    if (!$msg) {
        $stmt = $conn->prepare("
            SELECT id FROM employee_orders
            WHERE user_id=? AND meal_type=? AND order_date=?
        ");
        $stmt->bind_param("iss",$user_id,$meal_type,$order_date);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $msg = "❌ You already booked $meal_type for this date";
        }
    }

    if (!$msg) {
        $stmt = $conn->prepare("
            SELECT id FROM vendor_meals
            WHERE meal_type=? AND status='active'
            LIMIT 1
        ");
        $stmt->bind_param("s",$meal_type);
        $stmt->execute();
        $meal = $stmt->get_result()->fetch_assoc();
        if (!$meal) {
            $msg = "❌ Meal not available";
        } else {
            $vendor_meal_id = $meal['id'];
        }
    }

    if (!$msg) {
        $stmt = $conn->prepare("
            INSERT INTO employee_orders
            (user_id,employee_id,vendor_meal_id,order_date,meal_type,shift,serving_type,work_location,status)
            VALUES (?,?,?,?,?,?,?,?, 'Booked')
        ");
        $stmt->bind_param(
            "iiisssss",
            $user_id,
            $employee_id,
            $vendor_meal_id,
            $order_date,
            $meal_type,
            $shift,
            $serving_type,
            $work_location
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
<title>Place Meal Order</title>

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
    z-index:1000;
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

.card{
    background:#fff;
    border-radius:18px;
    padding:20px;
    box-shadow:0 15px 40px rgba(0,0,0,.25);
}

.field{margin-bottom:18px}

label{
    font-size:13px;
    font-weight:600;
    margin-bottom:6px;
    display:block;
    color:#334155;
}

select,input{
    width:100%;
    padding:14px;
    border-radius:12px;
    border:1px solid #cbd5e1;
    font-size:14px;
    background:#f8fafc;
}

select:focus,input:focus{
    outline:none;
    border-color:#1d2671;
    box-shadow:0 0 0 3px rgba(29,38,113,.15);
}

button{
    width:100%;
    padding:15px;
    border:none;
    border-radius:14px;
    background:linear-gradient(135deg,#1d2671,#c33764);
    color:#fff;
    font-weight:700;
    font-size:15px;
    cursor:pointer;
    transition:.3s;
}
button:active{transform:scale(.97)}

.error{
    background:#fee2e2;
    color:#b91c1c;
    padding:12px;
    border-radius:10px;
    margin-bottom:14px;
    font-weight:600;
    text-align:center;
}

.success{
    background:#dcfce7;
    color:#166534;
    padding:12px;
    border-radius:10px;
    margin-bottom:14px;
    font-weight:600;
    text-align:center;
}

.cutoff{
    font-size:12px;
    margin-top:6px;
    font-weight:600;
    color:#64748b;
}
</style>
</head>

<body>

<header class="header">
<div class="header-left">
    <img src="../assets/images/dblogo.png" class="logo">
    <div class="header-title">Place Meal Order</div>
</div>
<a href="../dashboard/employee.php" class="icon-btn">⬅</a>
</header>

<div class="main">
<div class="card">

<?php if($msg && $msg!=="SUCCESS"): ?>
<div class="error"><?= $msg ?></div>
<?php endif; ?>

<?php if($msg==="SUCCESS"): ?>
<div class="success">✅ Order placed successfully</div>
<script>
setTimeout(()=>{ location.href="../dashboard/employee.php"; },1500);
</script>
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
<div id="cutoffInfo" class="cutoff"></div>
</div>

<div class="field">
<label>Order Date</label>
<input type="date"
name="order_date"
value="<?= date('Y-m-d') ?>"
min="<?= date('Y-m-d') ?>"
required>
</div>

<div class="field">
<label>Shift</label>
<select name="shift" id="shift" onchange="updateOptions()" required>
<option value="">Select Shift</option>
<option>General</option>
<option>Hostel</option>
<option>A Shift</option>
<option>B Shift</option>
<option>C Shift</option>
</select>
</div>

<div class="field">
<label>Serving Type</label>
<select name="serving_type" id="serving" onchange="updateOptions()">
<option value="Canteen">Eat at Canteen</option>
<option value="Parcel">Parcel</option>
</select>
</div>

<div class="field" id="location" style="display:none">
<label>Control Room</label>
<select name="work_location">
<option value="">Select Control Room</option>
<option>CCR Control Room</option>
<option>AHP Control Room</option>
<option>CHP Control Room</option>
<option>Others</option>
</select>
</div>

<button type="submit">Confirm Order</button>

</form>
</div>
</div>

<script>
const cutoffs = <?= json_encode($cutoffs) ?>;

function updateOptions(){
    const shift=document.getElementById('shift').value;
    const serving=document.getElementById('serving');
    const location=document.getElementById('location');

    if(shift==='General'||shift==='Hostel'){
        serving.value='Canteen';
        serving.style.display='none';
        location.style.display='none';
    }else{
        serving.style.display='block';
        location.style.display=serving.value==='Parcel'?'block':'none';
    }
}

document.getElementById('meal_type').addEventListener('change',function(){
    const info=document.getElementById('cutoffInfo');
    if(!this.value){info.innerHTML='';return;}
    if(cutoffs[this.value]){
        info.innerHTML='⏰ Cutoff: '+cutoffs[this.value].substring(0,5);
    }else{
        info.innerHTML='⚠ Cutoff not configured';
    }
});
</script>

</body>
</html>
