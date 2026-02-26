<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$result = $conn->query("
    SELECT dh.department, u.name AS hod_name
    FROM department_hods dh
    JOIN employees e ON dh.hod_employee_id = e.id
    JOIN users u ON e.user_id = u.id
    ORDER BY dh.department
");

$total = $result->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Department HOD List</title>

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
    background:#0ea5e9;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
}

.title h2 {
    margin:0;
}

.badge {
    background:#e2e8f0;
    padding:6px 12px;
    border-radius:999px;
    font-weight:600;
}

.back {
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

/* SUMMARY CARD */
.summary-card {
    background:#fff;
    padding:22px;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    margin-bottom:25px;
    border-left:6px solid #0ea5e9;
}

.summary-card h3 {
    margin:0;
    font-size:28px;
}

/* CARD */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
}

/* TABLE */
table {
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
}

thead th {
    background:#f8fafc;
    padding:16px;
    font-size:13px;
    text-transform:uppercase;
    letter-spacing:.5px;
    border-bottom:2px solid #e2e8f0;
    text-align:center;
}

tbody td {
    padding:18px;
    font-size:15px;
    border-bottom:1px solid #edf2f7;
    text-align:center;
}

tbody tr:hover {
    background:#eef6ff;
}

/* Column sizing */
.col-dept { width:50%; font-weight:600; }
.col-hod { width:50%; }

/* Empty State */
.empty-state {
    text-align:center;
    padding:60px 20px;
    color:#64748b;
}
</style>

</head>
<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">🏢</div>
            <h2>Department HOD List</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Departments</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- SUMMARY -->
    <div class="summary-card">
        <h3><?= $total ?> Departments with Assigned HOD</h3>
    </div>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th class="col-dept">Department</th>
                    <th class="col-hod">Head of Department</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($total === 0): ?>
                <tr>
                    <td colspan="2">
                        <div class="empty-state">
                            No HOD assigned yet.
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td class="col-dept"><?= htmlspecialchars($row['department']) ?></td>
                    <td class="col-hod"><?= htmlspecialchars($row['hod_name']) ?></td>
                </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>
