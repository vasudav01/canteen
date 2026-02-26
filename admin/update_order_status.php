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

if (!isset($_GET['id'], $_GET['action'])) {
    die("Invalid request");
}

$id = intval($_GET['id']);
$action = $_GET['action'];

/* =========================
   CANCEL ORDER
========================= */
if ($action === 'cancel') {

    $stmt = $conn->prepare("
        UPDATE employee_orders 
        SET status='Cancelled'
        WHERE id=?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: order.php");
    exit;
}

/* =========================
   OVERRIDE HANDLING
========================= */

$allowed_status = [
    'Ready',
    'Collected',
    'Out for delivery',
    'Delivered'
];

$error = "";

/* Handle POST first */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $status = $_POST['status'] ?? '';

    if (!in_array($status, $allowed_status)) {
        $error = "Invalid status selected.";
    } else {

        $field = match($status) {
            'Ready' => 'ready_at',
            'Collected' => 'collected_at',
            'Out for delivery' => 'delivered_at',
            'Delivered' => 'delivered_at',
            default => null
        };

        $sql = "
            UPDATE employee_orders 
            SET status=?, $field=NOW()
            WHERE id=?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();

        header("Location: order.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Override Order Status</title>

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

.card {
    background:#fff;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.06);
    padding:30px;
}

h2 {
    margin-top:0;
}

select {
    width:100%;
    padding:12px;
    border-radius:10px;
    border:1px solid #cbd5e1;
    font-size:14px;
    margin-bottom:20px;
}

select:focus {
    outline:none;
    border-color:#0d6efd;
}

button {
    width:100%;
    padding:12px;
    border:none;
    border-radius:12px;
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

.alert-error {
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-weight:600;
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
    <div class="card">

        <h2>Override Order Status</h2>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <select name="status" required>
                <option value="">Select Status</option>
                <option value="Ready">Ready</option>
                <option value="Collected">Collected</option>
                <option value="Out for delivery">Out for delivery</option>
                <option value="Delivered">Delivered</option>
            </select>

            <button type="submit">Update Status</button>

        </form>

        <a class="back" href="orders.php">← Back to Orders</a>

    </div>
</div>

</body>
</html>
