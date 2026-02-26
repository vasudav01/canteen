<?php
session_start();
require_once __DIR__ . '/../config/db.php';

/* =========================
   ADMIN SECURITY
========================= */
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$success = false;

/* =========================
   UPDATE CUTOFF
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['cutoff']) && is_array($_POST['cutoff'])) {

        foreach ($_POST['cutoff'] as $meal => $time) {

            $stmt = $conn->prepare("
                UPDATE meal_cutoff 
                SET cutoff_time=? 
                WHERE meal_type=?
            ");
            $stmt->bind_param("ss", $time, $meal);
            $stmt->execute();
        }

        $success = true;
    }
}

/* =========================
   FETCH CUTOFF
========================= */
$result = $conn->query("SELECT * FROM meal_cutoff");

$cutoffs = [
    'Breakfast' => '',
    'Lunch' => '',
    'Dinner' => ''
];

while ($row = $result->fetch_assoc()) {
    $cutoffs[$row['meal_type']] = $row['cutoff_time'];
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Meal Cutoff Settings</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:600px;
    margin:60px auto;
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
    background:#0d6efd;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

/* CARD */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:30px;
}

/* ALERT */
.alert-success {
    background:#d1e7dd;
    color:#0f5132;
    padding:12px;
    border-radius:8px;
    margin-bottom:20px;
    text-align:center;
    font-weight:600;
}

/* FORM */
.form-group {
    margin-bottom:20px;
}

label {
    font-weight:600;
    display:block;
    margin-bottom:8px;
}

input[type="time"] {
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    font-size:14px;
}

input[type="time"]:focus {
    outline:none;
    border-color:#0d6efd;
    box-shadow:0 0 0 3px rgba(13,110,253,0.1);
}

/* BUTTON */
button {
    width:100%;
    padding:14px;
    border-radius:12px;
    border:none;
    background:#0d6efd;
    color:#fff;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    transition:.2s;
}

button:hover {
    background:#0b5ed7;
}

.back {
    display:inline-block;
    margin-top:15px;
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}
</style>
</head>

<body>

<div class="page">

    <div class="top-bar">
        <div class="title">
            <div class="title-icon">⏰</div>
            <h2>Meal Cutoff Time Settings</h2>
        </div>
    </div>

    <div class="card">

        <?php if ($success): ?>
            <div class="alert-success">
                ✅ Cutoff time updated successfully
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Breakfast</label>
                <input type="time" name="cutoff[Breakfast]" 
                       value="<?= htmlspecialchars($cutoffs['Breakfast']) ?>" required>
            </div>

            <div class="form-group">
                <label>Lunch</label>
                <input type="time" name="cutoff[Lunch]" 
                       value="<?= htmlspecialchars($cutoffs['Lunch']) ?>" required>
            </div>

            <div class="form-group">
                <label>Dinner</label>
                <input type="time" name="cutoff[Dinner]" 
                       value="<?= htmlspecialchars($cutoffs['Dinner']) ?>" required>
            </div>

            <button type="submit">Save Cutoff</button>

        </form>

        <a class="back" href="../dashboard/admin.php">← Back to Dashboard</a>

    </div>

</div>

</body>
</html>
