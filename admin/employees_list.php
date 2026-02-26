<?php
session_start();
require_once "../config/db.php";

/* =========================
   SECURITY
========================= */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* =========================
   FETCH USERS
========================= */
$result = $conn->query("
    SELECT 
        u.id AS user_id,
        u.name,
        u.email,
        u.mobile,
        u.status,
        u.user_type,
        e.employee_code,
        e.department,
        e.designation,
        e.date_of_joining
    FROM users u
    JOIN employees e ON u.id = e.user_id
    WHERE u.is_approved = 1
    ORDER BY u.name
");

/* =========================
   SUMMARY COUNTS
========================= */
$total = $result->num_rows;
$active = 0;
$inactive = 0;

$result->data_seek(0);
while($r = $result->fetch_assoc()){
    if($r['status']=='active') $active++;
    else $inactive++;
}
$result->data_seek(0);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Employee Management</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 20px;
}

/* ================= HEADER ================= */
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
    background:#2563eb;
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

/* ================= SUMMARY CARDS ================= */
.summary-container {
    display:flex;
    gap:20px;
    margin-bottom:25px;
    flex-wrap:wrap;
}

.summary-card {
    flex:1;
    min-width:220px;
    background:#fff;
    padding:22px;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    transition:0.2s ease;
}

.summary-card:hover {
    transform:translateY(-4px);
}

.summary-card h3 {
    margin:0;
    font-size:32px;
}

.summary-card p {
    margin:5px 0 0;
    color:#64748b;
}

.green { border-left:6px solid #16a34a; }
.red { border-left:6px solid #dc2626; }

/* ================= CARD ================= */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
}

/* ================= TOOLBAR ================= */
.toolbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    margin-bottom:20px;
    flex-wrap:wrap;
}

.search {
    flex:1;
    display:flex;
    align-items:center;
    gap:10px;
    background:#fff;
    border:1px solid #cbd5e1;
    padding:12px 15px;
    border-radius:12px;
    box-shadow:0 3px 8px rgba(0,0,0,0.04);
}

.search input {
    border:none;
    outline:none;
    width:100%;
    font-size:14px;
}

.action-btn {
    padding:10px 16px;
    border-radius:10px;
    text-decoration:none;
    color:#fff;
    font-weight:600;
    font-size:13px;
}

.import { background:#0d6efd; }
.add { background:#198754; }

/* ================= TABLE ================= */
.table-wrap {
    overflow:auto;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
}

thead th {
    position:sticky;
    top:0;
    background:#f8fafc;
    padding:14px;
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:.5px;
    border-bottom:1px solid #e2e8f0;
}

tbody td {
    padding:14px;
    border-bottom:1px solid #edf2f7;
    font-size:14px;
}

tbody tr {
    transition:0.2s ease;
}

tbody tr:hover {
    background:#eef6ff;
}

.status {
    padding:5px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}

.status-active { background:#d1fae5; color:#065f46; }
.status-inactive { background:#fee2e2; color:#7f1d1d; }

.btn {
    padding:6px 10px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
    color:#fff;
    text-decoration:none;
}

.edit { background:#0ea5e9; }
.disable { background:#dc2626; }
.enable { background:#16a34a; }
.reset { background:#6f42c1; }

.action-wrap {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.role-select {
    padding:6px 8px;
    border-radius:6px;
    border:1px solid #cbd5e1;
    background:#f8fafc;
    font-size:12px;
}

/* Sticky action column */
thead th:last-child,
tbody td:last-child {
    position:sticky;
    right:0;
    background:#fff;
}

.alert-success {
    background:#d1e7dd;
    color:#0f5132;
    padding:12px;
    border-radius:10px;
    margin-bottom:15px;
    font-weight:600;
}

.alert-error {
    background:#f8d7da;
    color:#842029;
    padding:12px;
    border-radius:10px;
    margin-bottom:15px;
    font-weight:600;
}
</style>

</head>
<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">👥</div>
            <div>
                <h2>Employee Management</h2>
                <div class="hint">Manage users, roles & access control</div>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Employees</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="summary-container">
        <div class="summary-card">
            <h3><?= $total ?></h3>
            <p>Total Employees</p>
        </div>

        <div class="summary-card green">
            <h3><?= $active ?></h3>
            <p>Active Employees</p>
        </div>

        <div class="summary-card red">
            <h3><?= $inactive ?></h3>
            <p>Inactive Employees</p>
        </div>
    </div>

    <!-- MAIN CARD -->
    <div class="card">

        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert-success"><?= $_SESSION['flash_success'] ?></div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="alert-error"><?= $_SESSION['flash_error'] ?></div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <!-- TOOLBAR -->
        <div class="toolbar">
            <div class="search">
                🔎
                <input type="text" id="searchInput" placeholder="Search name, code, email, department...">
            </div>

            <div style="display:flex;gap:10px;">
                <a href="import_employees.php" class="action-btn import">Import</a>
                <a href="add_employee.php" class="action-btn add">Add Employee</a>
            </div>
        </div>

        <!-- TABLE -->
        <div class="table-wrap">
            <table id="employeesTable">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Name</th>
                        <th>Emp ID</th>
                        <th>DOJ</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="10" style="text-align:center;padding:40px;">
                            No employees found
                        </td>
                    </tr>
                <?php endif; ?>

                <?php $sn=1; while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['employee_code']) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['date_of_joining'])) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['mobile']) ?></td>
                        <td><?= htmlspecialchars($row['department']) ?></td>
                        <td><?= htmlspecialchars($row['designation']) ?></td>
                        <td>
                            <span class="status <?= $row['status']=='active'?'status-active':'status-inactive' ?>">
                                <?= ucfirst($row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-wrap">
                                <a class="btn edit" href="edit_employee.php?id=<?= $row['user_id'] ?>">Edit</a>

                                <?php if ($row['status']=='active'): ?>
                                    <a class="btn disable" href="update_employee.php?id=<?= $row['user_id'] ?>&action=disable">Disable</a>
                                <?php else: ?>
                                    <a class="btn enable" href="update_employee.php?id=<?= $row['user_id'] ?>&action=enable">Enable</a>
                                <?php endif; ?>

                                <a class="btn reset" href="update_employee.php?id=<?= $row['user_id'] ?>&action=reset">Reset</a>

                                <form method="POST" action="update_user_role.php">
                                    <input type="hidden" name="user_id" value="<?= $row['user_id'] ?>">
                                    <select name="user_type" class="role-select" onchange="this.form.submit()">
                                        <option value="employee" <?= $row['user_type']=='employee'?'selected':'' ?>>Employee</option>
                                        <option value="vendor" <?= $row['user_type']=='vendor'?'selected':'' ?>>Vendor</option>
                                        <option value="admin" <?= $row['user_type']=='admin'?'selected':'' ?>>Admin</option>
                                    </select>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const s = document.getElementById('searchInput');
const t = document.getElementById('employeesTable').getElementsByTagName('tbody')[0];

s.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    Array.from(t.rows).forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

</body>
</html>
