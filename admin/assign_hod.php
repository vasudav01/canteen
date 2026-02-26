<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$msg = "";
$msg_type = "";

/* Fetch all employees */
$employees = $conn->query("
    SELECT e.id, u.name, e.department
    FROM employees e
    JOIN users u ON e.user_id = u.id
    ORDER BY u.name
");

/* Fetch distinct departments */
$departments = $conn->query("
    SELECT DISTINCT department
    FROM employees
    WHERE department IS NOT NULL AND department != ''
    ORDER BY department
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $hod_employee_id = intval($_POST['hod_employee_id'] ?? 0);
    $selected_departments = $_POST['departments'] ?? [];

    if (!$hod_employee_id || empty($selected_departments)) {
        $msg = "Please select employee and at least one department.";
        $msg_type = "error";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO department_hods (department, hod_employee_id)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE hod_employee_id = ?
        ");

        if (!$stmt) {
            die("SQL ERROR: " . $conn->error);
        }

        foreach ($selected_departments as $dept) {
            $stmt->bind_param("sii", $dept, $hod_employee_id, $hod_employee_id);
            $stmt->execute();
        }

        $msg = "HOD assigned successfully.";
        $msg_type = "success";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assign HOD</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:900px;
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
    background:#7c3aed;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.title h2 {
    margin:0;
}

.hint {
    font-size:13px;
    color:#64748b;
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
}

/* ALERTS */
.alert {
    padding:14px;
    border-radius:10px;
    margin-bottom:20px;
    font-weight:600;
}

.alert-success {
    background:#d1e7dd;
    color:#0f5132;
}

.alert-error {
    background:#f8d7da;
    color:#842029;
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

select {
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    font-size:14px;
    background:#fff;
}

select:focus {
    outline:none;
    border-color:#7c3aed;
}

/* CHECKBOX GROUP */
.checkbox-group {
    border:1px solid #cbd5e1;
    border-radius:12px;
    padding:15px;
    max-height:220px;
    overflow-y:auto;
    background:#f8fafc;
}

.checkbox-group label {
    display:flex;
    align-items:center;
    gap:8px;
    font-weight:500;
    margin-bottom:8px;
    cursor:pointer;
}

/* BUTTON */
button {
    width:100%;
    padding:12px;
    border-radius:12px;
    border:none;
    background:#7c3aed;
    color:#fff;
    font-weight:600;
    font-size:15px;
    cursor:pointer;
    transition:0.2s ease;
}

button:hover {
    background:#6d28d9;
    transform:translateY(-2px);
}
</style>

</head>
<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">👑</div>
            <div>
                <h2>Assign Head of Department</h2>
                <div class="hint">Manage department leadership assignments</div>
            </div>
        </div>

        <a class="back" href="../dashboard/admin.php">← Dashboard</a>
    </div>

    <!-- CARD -->
    <div class="card">

        <?php if ($msg): ?>
            <div class="alert <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Select Employee (HOD)</label>
                <select name="hod_employee_id" required>
                    <option value="">-- Select Employee --</option>
                    <?php while ($e = $employees->fetch_assoc()) { ?>
                        <option value="<?= $e['id'] ?>">
                            <?= htmlspecialchars($e['name']) ?> 
                            (<?= htmlspecialchars($e['department']) ?>)
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="form-group">
                <label>Select Department(s)</label>
                <div class="checkbox-group">
                    <?php while ($d = $departments->fetch_assoc()) { ?>
                        <label>
                            <input type="checkbox" name="departments[]" 
                                   value="<?= htmlspecialchars($d['department']) ?>">
                            <?= htmlspecialchars($d['department']) ?>
                        </label>
                    <?php } ?>
                </div>
            </div>

            <button type="submit">Assign HOD</button>

        </form>

    </div>
</div>

</body>
</html>
