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
   FETCH PENDING USERS
========================= */
$result = $conn->query("
    SELECT u.id, u.name, u.email, u.mobile, u.created_at,
           e.department, e.designation
    FROM users u
    JOIN employees e ON u.id = e.user_id
    WHERE u.user_type='employee'
    AND u.is_approved=0
    AND u.status='inactive'
    ORDER BY u.created_at DESC
");

$total = $result->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pending Employee Approvals</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width: 1300px;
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
    background:#f59e0b;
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

/* ================= SUMMARY CARD ================= */
.summary-card {
    background:#fff;
    padding:22px;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
    margin-bottom:25px;
    border-left:6px solid #f59e0b;
}

.summary-card h3 {
    margin:0;
    font-size:32px;
}

.summary-card p {
    margin:5px 0 0;
    color:#64748b;
}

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
    background:#fff7ed;
}

/* Sticky action column */
thead th:last-child,
tbody td:last-child {
    position:sticky;
    right:0;
    background:#fff;
}

/* ================= BUTTONS ================= */
.btn {
    padding:7px 12px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
    color:#fff;
    text-decoration:none;
    transition:0.2s ease;
}

.btn:hover {
    opacity:.85;
    transform:translateY(-1px);
}

.approve { background:#16a34a; }
.reject { background:#dc2626; }

/* ================= EMPTY STATE ================= */
.empty-state {
    text-align:center;
    padding:50px 20px;
    color:#64748b;
}

.empty-state h3 {
    margin:10px 0 5px;
    color:#0f172a;
}
</style>

</head>
<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">⏳</div>
            <div>
                <h2>Pending Employee Approvals</h2>
                <div class="hint">Review and approve newly registered employees</div>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Pending</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- SUMMARY -->
    <div class="summary-card">
        <h3><?= $total ?></h3>
        <p>Employees Awaiting Approval</p>
    </div>

    <!-- MAIN CARD -->
    <div class="card">

        <!-- TOOLBAR -->
        <div class="toolbar">
            <div class="search">
                🔎
                <input type="text" id="searchInput" placeholder="Search name, email, mobile, department...">
            </div>
        </div>

        <!-- TABLE -->
        <div class="table-wrap">
            <table id="pendingTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Registered On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div style="font-size:40px;">✅</div>
                                <h3>No Pending Approvals</h3>
                                <p>All employees are approved.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['mobile']) ?></td>
                        <td><?= htmlspecialchars($row['department']) ?></td>
                        <td><?= htmlspecialchars($row['designation']) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <a class="btn approve" href="approve_employee.php?id=<?= $row['id'] ?>">Approve</a>
                            <a class="btn reject" href="reject_employee.php?id=<?= $row['id'] ?>" onclick="return confirm('Reject this employee?')">Reject</a>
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
const t = document.getElementById('pendingTable').getElementsByTagName('tbody')[0];

s.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    Array.from(t.rows).forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

</body>
</html>
