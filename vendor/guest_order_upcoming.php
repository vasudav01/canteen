<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$title = "Upcoming Guest Orders";

/* FETCH UPCOMING VISITS */
$visitResult = $conn->query("
    SELECT 
        gv.id,
        gv.guest_name,
        gv.guest_type,
        gv.stay_from,
        gv.stay_to
    FROM guest_visits gv
    WHERE gv.stay_to >= CURDATE()
    ORDER BY gv.stay_from ASC
");

$visits = [];

while ($visit = $visitResult->fetch_assoc()) {

    $visitId = (int)$visit['id'];

    $mealQuery = $conn->query("
        SELECT 
            meal_type,
            SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) AS availed,
            SUM(CASE WHEN status IN ('Approved','Ready') THEN 1 ELSE 0 END) AS approved
        FROM guest_orders
        WHERE guest_visit_id = $visitId
        GROUP BY meal_type
    ");

    $meals = [];
    while ($m = $mealQuery->fetch_assoc()) {
        $meals[$m['meal_type']] = $m;
    }

    $visits[] = [
        'guest_name' => $visit['guest_name'],
        'guest_type' => $visit['guest_type'],
        'stay_from'  => $visit['stay_from'],
        'stay_to'    => $visit['stay_to'],
        'meals'      => $meals
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
<title><?= $title ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
*{margin:0;padding:0;box-sizing:border-box}

body{
    font-family:Inter, system-ui;
    background:linear-gradient(135deg,#1d2671,#2a3eb1,#0f2027);
    background-size:300% 300%;
    animation:bgMove 15s ease infinite;
    min-height:100vh;
}

@keyframes bgMove{
    0%{background-position:0% 50%}
    50%{background-position:100% 50%}
    100%{background-position:0% 50%}
}

.header{
    position:fixed;
    top:0;left:0;right:0;
    height:56px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 14px;
    background:rgba(0,0,0,.6);
    backdrop-filter:blur(10px);
    color:#fff;
}

.main{
    padding:76px 12px 20px;
    max-width:520px;
    margin:auto;
}

/* Guest Card */
.card{
    background:#fff;
    border-radius:16px;
    padding:14px;
    margin-bottom:12px;
    box-shadow:0 12px 30px rgba(0,0,0,.25);
    border-left:5px solid #2563eb;
}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:6px;
}

.guest-name{
    font-weight:700;
    font-size:15px;
}

.guest-type{
    font-size:11px;
    color:#64748b;
}

.stay-badge{
    font-size:10px;
    background:#e0f2fe;
    color:#0369a1;
    padding:4px 8px;
    border-radius:10px;
    font-weight:600;
}

/* Meal Grid Compact */
.meals{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:8px;
    margin-top:10px;
}

.meal-box{
    background:#f8fafc;
    border-radius:12px;
    padding:8px;
    text-align:center;
}

.meal-title{
    font-size:12px;
    font-weight:700;
    margin-bottom:4px;
}

.count{
    font-size:11px;
    font-weight:600;
}

.availed{
    color:#16a34a;
}

.approved{
    color:#f97316;
}

.empty{
    text-align:center;
    color:#fff;
    margin-top:40px;
}

.back{
    text-align:center;
    margin-top:20px;
}

.back a{
    text-decoration:none;
    font-weight:600;
    color:#fff;
    background:linear-gradient(135deg,#1d2671,#2a3eb1);
    padding:8px 14px;
    border-radius:10px;
}
</style>
</head>

<body>

<div class="header">
    <div>📅 <?= $title ?></div>
    <a href="../dashboard/vendor.php" style="color:#fff;text-decoration:none;">⬅ Back</a>
</div>

<div class="main">

<?php if (empty($visits)): ?>
<div class="empty">No upcoming guest orders</div>
<?php endif; ?>

<?php foreach ($visits as $visit): ?>

<div class="card">

    <div class="card-header">
        <div>
            <div class="guest-name"><?= htmlspecialchars($visit['guest_name']) ?></div>
            <div class="guest-type"><?= htmlspecialchars($visit['guest_type']) ?></div>
        </div>
        <div class="stay-badge">
            <?= date('d M', strtotime($visit['stay_from'])) ?>
            →
            <?= date('d M', strtotime($visit['stay_to'])) ?>
        </div>
    </div>

    <div class="meals">
        <?php foreach (['Breakfast','Lunch','Dinner'] as $meal):
            if (!isset($visit['meals'][$meal])) continue;

            $availed  = (int)$visit['meals'][$meal]['availed'];
            $approved = (int)$visit['meals'][$meal]['approved'];
        ?>

        <div class="meal-box">
            <div class="meal-title"><?= substr($meal,0,1) ?></div>
            <div class="count">
                <span class="availed"><?= $availed ?> A</span> /
                <span class="approved"><?= $approved ?> Ap</span>
            </div>
        </div>

        <?php endforeach; ?>
    </div>

</div>

<?php endforeach; ?>

<div class="back">
    <a href="../dashboard/vendor.php">Back to Dashboard</a>
</div>

</div>
</body>
</html>