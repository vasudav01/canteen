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

$msg = "";
$success = false;

/* =========================
   SAVE PRICING
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $meal      = $_POST['meal_type'] ?? '';
    $emp_price = $_POST['employee_price'] ?? 0;
    $cmp_price = $_POST['company_price'] ?? 0;
    $years     = $_POST['full_subsidy_after_years'] ?? 0;
    $effective = $_POST['effective_from'] ?? '';

    if (!$meal || !$effective) {
        $msg = "❌ All required fields must be filled.";
    } else {

        /* Deactivate old pricing */
        $stmt = $conn->prepare("
            UPDATE meal_pricing
            SET status='inactive'
            WHERE meal_type=?
        ");
        $stmt->bind_param("s", $meal);
        $stmt->execute();

        /* Insert new pricing */
        $stmt = $conn->prepare("
            INSERT INTO meal_pricing
            (
                meal_type,
                employee_price,
                company_price,
                full_subsidy_after_years,
                effective_from,
                status
            )
            VALUES (?, ?, ?, ?, ?, 'active')
        ");

        $stmt->bind_param(
            "sddis",
            $meal,
            $emp_price,
            $cmp_price,
            $years,
            $effective
        );

        $stmt->execute();

        $success = true;
        $msg = "Pricing saved successfully.";
    }
}

/* =========================
   FETCH HISTORY
========================= */
$pricing = $conn->query("
    SELECT *
    FROM meal_pricing
    ORDER BY effective_from DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Meal Pricing Setup</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1000px;
    margin:40px auto;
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
    background:#198754;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.back {
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* CARD */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:30px;
    margin-bottom:25px;
}

/* ALERT */
.alert-success {
    background:#d1e7dd;
    color:#0f5132;
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-weight:600;
}

.alert-error {
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-weight:600;
}

/* FORM */
.form-group {
    margin-bottom:18px;
}

label {
    font-weight:600;
    display:block;
    margin-bottom:6px;
}

input, select {
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    font-size:14px;
}

input:focus, select:focus {
    outline:none;
    border-color:#0d6efd;
    box-shadow:0 0 0 3px rgba(13,110,253,0.1);
}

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
}

button:hover {
    background:#0b5ed7;
}

/* TABLE */
table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
}

thead th {
    background:#f8fafc;
    padding:14px;
    font-size:12px;
    text-transform:uppercase;
    border-bottom:2px solid #e2e8f0;
    text-align:center;
}

tbody td {
    padding:14px;
    border-bottom:1px solid #edf2f7;
    text-align:center;
}

tbody tr:hover {
    background:#f0fdf4;
}

.status-active {
    background:#d1fae5;
    color:#065f46;
    padding:4px 8px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-inactive {
    background:#fee2e2;
    color:#991b1b;
    padding:4px 8px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}
</style>
</head>

<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">💰</div>
            <h2>Meal Pricing Setup</h2>
        </div>
        <a class="back" href="../dashboard/admin.php">← Dashboard</a>
    </div>

    <!-- FORM CARD -->
    <div class="card">

        <?php if ($msg): ?>
            <div class="<?= $success ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Meal Type</label>
                <select name="meal_type" required>
                    <option value="">Select Meal</option>
                    <option>Breakfast</option>
                    <option>Lunch</option>
                    <option>Dinner</option>
                </select>
            </div>

            <div class="form-group">
                <label>Employee Pays (₹)</label>
                <input type="number" step="0.01" name="employee_price" required>
            </div>

            <div class="form-group">
                <label>Company Pays (₹)</label>
                <input type="number" step="0.01" name="company_price" required>
            </div>

            <div class="form-group">
                <label>Full Subsidy After (Years)</label>
                <input type="number" name="full_subsidy_after_years" value="5">
            </div>

            <div class="form-group">
                <label>Effective From</label>
                <input type="date" name="effective_from" required>
            </div>

            <button type="submit">Save Pricing</button>

        </form>
    </div>

    <!-- HISTORY TABLE -->
    <div class="card">
        <h3 style="margin-top:0;">Pricing History</h3>

        <table>
            <thead>
                <tr>
                    <th>Meal</th>
                    <th>Employee ₹</th>
                    <th>Company ₹</th>
                    <th>Full Subsidy After</th>
                    <th>Effective From</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>

            <?php while ($row = $pricing->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['meal_type']) ?></td>
                <td><?= number_format($row['employee_price'], 2) ?></td>
                <td><?= number_format($row['company_price'], 2) ?></td>
                <td><?= htmlspecialchars($row['full_subsidy_after_years']) ?> yrs</td>
                <td><?= htmlspecialchars($row['effective_from']) ?></td>
                <td>
                    <span class="status-<?= $row['status'] ?>">
                        <?= ucfirst($row['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
