<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$view = $_GET['view'] ?? 'active';
$today = date('Y-m-d');

/* FETCH TODAY GUEST ORDERS GROUPED */
$stmt = $conn->prepare("
    SELECT gv.id as visit_id,
           gv.guest_name,
           gv.guest_type,
           go.id as order_id,
           go.meal_type,
           go.status
    FROM guest_orders go
    JOIN guest_visits gv ON gv.id = go.guest_visit_id
    WHERE go.order_date = ?
    ORDER BY gv.id DESC
");

$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();

$visits = [];

while ($row = $result->fetch_assoc()) {
    $visitId = $row['visit_id'];

    if (!isset($visits[$visitId])) {
        $visits[$visitId] = [
            'guest_name' => $row['guest_name'],
            'guest_type' => $row['guest_type'],
            'meals' => []
        ];
    }

    $visits[$visitId]['meals'][$row['meal_type']] = [
        'id' => $row['order_id'],
        'status' => $row['status']
    ];
}
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Guest Orders</title>

<style>
*{margin:0;padding:0;box-sizing:border-box}

body{
    font-family:Inter, system-ui, -apple-system;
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
    z-index:1000;
}

.back{
    color:#fff;
    text-decoration:none;
    font-size:13px;
    font-weight:600;
}

.title{
    font-size:15px;
    font-weight:700;
}

.main{
    padding:76px 12px 20px;
    max-width:520px;
    margin:auto;
}

/* Tabs */
.tabs{
    display:flex;
    background:#ffffff;
    border-radius:18px;
    overflow:hidden;
    margin-bottom:14px;
}

.tabs a{
    flex:1;
    text-align:center;
    padding:9px;
    text-decoration:none;
    font-weight:600;
    font-size:13px;
    color:#1d2671;
}

.tabs a.active{
    background:linear-gradient(135deg,#1d2671,#2a3eb1);
    color:#fff;
}

/* Guest Card */
.card{
    background:#ffffff;
    border-radius:16px;
    padding:12px;
    margin-bottom:10px;
    box-shadow:0 10px 25px rgba(0,0,0,.25);
}

/* Dynamic border */
.pending{border-left:5px solid #f59e0b;}
.completed-border{border-left:5px solid #16a34a;}

.card-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:8px;
}

.guest-name{
    font-weight:700;
    font-size:14px;
}

.guest-type{
    font-size:11px;
    color:#64748b;
}

.progress{
    font-size:11px;
    font-weight:600;
}

/* Meal Row Compact */
.meals{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:6px;
}

.meal-box{
    background:#f8fafc;
    border-radius:10px;
    padding:8px;
    text-align:center;
    font-size:12px;
}

.meal-title{
    font-weight:600;
    margin-bottom:4px;
}

/* Status Colors */
.approved{color:#d97706;}
.ready{color:#2563eb;}
.completed-text{color:#16a34a;font-weight:600;}

.action-btn{
    margin-top:5px;
    padding:4px 6px;
    font-size:11px;
    border:none;
    border-radius:8px;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    color:#fff;
    width:100%;
}

.empty{
    text-align:center;
    color:#fff;
    margin-top:40px;
}
</style>
</head>
<body>

<div class="header">
    <div class="title">Guest Orders - Today</div>
    <div style="width:40px;"></div>
    <a href="../dashboard/vendor.php" class="back">⬅ Back</a>
</div>

<div class="main">

<div class="tabs">
    <a href="?view=active" class="<?= $view=='active'?'active':'' ?>">Active</a>
    <a href="?view=completed" class="<?= $view=='completed'?'active':'' ?>">Completed</a>
</div>

<?php if(empty($visits)): ?>
<div class="empty">No Guest Orders Today</div>
<?php endif; ?>

<?php foreach($visits as $visit):

$total = count($visit['meals']);
$completedCount = 0;

foreach($visit['meals'] as $m){
    if($m['status']=='Completed') $completedCount++;
}

$allCompleted = ($completedCount == $total);

if($view=='active' && $allCompleted) continue;
if($view=='completed' && !$allCompleted) continue;

$cardClass = $allCompleted ? 'completed-border' : 'pending';
?>

<div class="card <?= $cardClass ?>">

    <div class="card-header">
        <div>
            <div class="guest-name"><?= htmlspecialchars($visit['guest_name']) ?></div>
            <div class="guest-type"><?= htmlspecialchars($visit['guest_type']) ?></div>
        </div>
        <div class="progress">
            <?= $completedCount ?>/<?= $total ?>
        </div>
    </div>

    <div class="meals">

    <?php foreach(['Breakfast','Lunch','Dinner'] as $meal):

    if(!isset($visit['meals'][$meal])) continue;

    $mealData = $visit['meals'][$meal];
    ?>

    <div class="meal-box">
        <div class="meal-title"><?= substr($meal,0,1) ?></div>

        <?php if($mealData['status']=='Completed'): ?>
            <div class="completed-text">✔</div>
        <?php else: ?>
            <div class="<?= strtolower($mealData['status']) ?>">
                <?= $mealData['status'] ?>
            </div>

            <form method="POST" action="guest_order_update.php">
                <input type="hidden" name="id" value="<?= $mealData['id'] ?>">
                <?php if($mealData['status']=='Approved'): ?>
                    <input type="hidden" name="status" value="Ready">
                    <button class="action-btn">Mark Ready</button>
                <?php elseif($mealData['status']=='Ready'): ?>
                    <input type="hidden" name="status" value="Completed">
                    <button class="action-btn">Mark Done</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>

    </div>

    <?php endforeach; ?>

    </div>

</div>

<?php endforeach; ?>

</div>
</body>
</html>