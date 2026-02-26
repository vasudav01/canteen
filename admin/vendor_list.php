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

/* =========================
   FETCH VENDORS
========================= */
$result = $conn->query("
    SELECT v.id, v.vendor_name, v.contact_person, v.mobile, u.email
    FROM vendors v
    JOIN users u ON u.id = v.user_id
    ORDER BY v.vendor_name ASC
");

$total = $result->num_rows;
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vendor Management</title>

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI, Arial;
    background:#f1f5f9;
    margin:0;
    color:#0f172a;
}

.page {
    max-width:1200px;
    margin:40px auto;
    padding:0 20px;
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
    background:#198754;
    color:#fff;
    padding:14px;
    border-radius:14px;
    font-size:20px;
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

/* ================= CARD ================= */
.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:25px;
}

/* ================= TABLE ================= */
.table-wrap {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    table-layout:fixed;
}

thead th {
    background:#f8fafc;
    padding:16px;
    font-size:13px;
    text-transform:uppercase;
    letter-spacing:.5px;
    border-bottom:2px solid #e2e8f0;
    text-align:left;
}

tbody td {
    padding:18px 16px;
    border-bottom:1px solid #edf2f7;
    font-size:14px;
    vertical-align:middle;
    word-wrap:break-word;
}

tbody tr:hover {
    background:#f0fdf4;
}

/* Column widths */
.col-name { width:25%; font-weight:600; }
.col-email { width:25%; }
.col-contact { width:20%; }
.col-mobile { width:15%; }
.col-action { width:15%; text-align:center; }

/* Button */
.btn {
    padding:6px 12px;
    border-radius:6px;
    font-size:12px;
    font-weight:600;
    text-decoration:none;
    color:#fff;
    background:#0d6efd;
    transition:0.2s ease;
}

.btn:hover {
    background:#0b5ed7;
}

.action-wrap {
    display:flex;
    justify-content:center;
}

/* EMPTY STATE */
.empty {
    text-align:center;
    padding:50px 20px;
    color:#64748b;
}
</style>
</head>

<body>

<div class="page">

    <!-- HEADER -->
    <div class="top-bar">
        <div class="title">
            <div class="title-icon">🏪</div>
            <h2>Vendor Management</h2>
        </div>

        <div style="display:flex;align-items:center;gap:20px;">
            <span class="badge"><?= $total ?> Vendors</span>
            <a class="back" href="../dashboard/admin.php">← Dashboard</a>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th class="col-name">Vendor Name</th>
                        <th class="col-email">Email</th>
                        <th class="col-contact">Contact Person</th>
                        <th class="col-mobile">Mobile</th>
                        <th class="col-action">Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty">
                                No vendors found.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td class="col-name"><?= htmlspecialchars($row['vendor_name']) ?></td>
                    <td class="col-email"><?= htmlspecialchars($row['email']) ?></td>
                    <td class="col-contact"><?= htmlspecialchars($row['contact_person']) ?></td>
                    <td class="col-mobile"><?= htmlspecialchars($row['mobile']) ?></td>
                    <td class="col-action">
                        <div class="action-wrap">
                            <a class="btn" href="vendor_edit.php?id=<?= $row['id'] ?>">
                                Edit
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
