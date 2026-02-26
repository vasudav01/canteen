<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

/* ===== TODAY DATE ===== */
$today = date('Y-m-d');

/* ===== TODAY SUMMARY COUNTS ===== */
$summary = [
    'total' => 0,
    'Breakfast' => 0,
    'Lunch' => 0,
    'Dinner' => 0
];

$q = $conn->prepare("
    SELECT meal_type, COUNT(*) total
    FROM employee_orders
    WHERE order_date = ?
    GROUP BY meal_type
");
$q->bind_param("s", $today);
$q->execute();
$res = $q->get_result();

while ($row = $res->fetch_assoc()) {
    $summary[$row['meal_type']] = (int)$row['total'];
    $summary['total'] += (int)$row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<title>Vendor Dashboard</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    -webkit-tap-highlight-color: transparent;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
    min-height: 100vh;
    color: #1a2332;
}

/* ===== HEADER ===== */
.header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
    box-shadow: 0 4px 20px rgba(30, 58, 138, 0.3);
    z-index: 1000;
    padding: 0 16px;
}

.header-content {
    max-width: 480px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 64px;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: white;
    padding: 6px;
}

.header-info {
    display: flex;
    flex-direction: column;
}

.header-title {
    font-size: 18px;
    font-weight: 700;
    color: white;
    letter-spacing: -0.3px;
}

.header-subtitle {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.85);
    font-weight: 500;
}

.logout-btn {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.logout-btn:active {
    transform: scale(0.96);
    background: rgba(255, 255, 255, 0.25);
}

/* ===== MAIN CONTENT ===== */
.main-content {
    padding: 80px 16px 24px;
    max-width: 480px;
    margin: 0 auto;
}

/* ===== DATE BANNER ===== */
.date-banner {
    background: white;
    border-radius: 16px;
    padding: 16px;
    margin-bottom: 20px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    text-align: center;
}

.date-label {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.date-value {
    font-size: 20px;
    font-weight: 700;
    color: #1e40af;
}

/* ===== SUMMARY CARDS ===== */
.summary-section {
    margin-bottom: 24px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.summary-card {
    background: white;
    border-radius: 16px;
    padding: 20px 16px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.summary-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--accent-color), var(--accent-color-light));
}

.summary-card.total {
    --accent-color: #1e40af;
    --accent-color-light: #3b82f6;
    grid-column: 1 / -1;
}

.summary-card.breakfast {
    --accent-color: #ea580c;
    --accent-color-light: #fb923c;
}

.summary-card.lunch {
    --accent-color: #16a34a;
    --accent-color-light: #4ade80;
}

.summary-card.dinner {
    --accent-color: #7c3aed;
    --accent-color-light: #a78bfa;
}

.summary-card:active {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
}

.summary-icon {
    font-size: 28px;
    margin-bottom: 8px;
}

.summary-label {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 4px;
}

.summary-value {
    font-size: 32px;
    font-weight: 800;
    color: var(--accent-color);
    line-height: 1;
}

/* ===== SECTION ===== */
.section {
    margin-bottom: 24px;
}

.section-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    padding: 0 4px;
}

.section-icon {
    font-size: 20px;
}

.section-title {
    font-size: 15px;
    font-weight: 700;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* ===== ACTION CARDS ===== */
.action-card {
    background: white;
    border-radius: 16px;
    padding: 16px;
    margin-bottom: 12px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 14px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.action-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--card-color);
    transition: width 0.3s ease;
}

.action-card:active::before {
    width: 8px;
}

.action-card:active {
    transform: translateX(4px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
}

.action-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--card-bg);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
}

.action-content {
    flex: 1;
}

.action-title {
    font-size: 15px;
    font-weight: 700;
    color: #1a2332;
    margin-bottom: 2px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.action-subtitle {
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
}

.action-badge {
    background: var(--card-color);
    color: white;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    min-width: 28px;
    text-align: center;
}

.action-arrow {
    color: #cbd5e1;
    font-size: 18px;
    transition: transform 0.3s ease;
}

.action-card:active .action-arrow {
    transform: translateX(4px);
}

/* ===== COLOR THEMES ===== */
.action-card.blue {
    --card-color: #1e40af;
    --card-bg: #dbeafe;
}

.action-card.green {
    --card-color: #16a34a;
    --card-bg: #dcfce7;
}

.action-card.orange {
    --card-color: #ea580c;
    --card-bg: #ffedd5;
}

.action-card.gray {
    --card-color: #475569;
    --card-bg: #f1f5f9;
}

.action-card.teal {
    --card-color: #0d9488;
    --card-bg: #ccfbf1;
}

.action-card.amber {
    --card-color: #d97706;
    --card-bg: #fef3c7;
}

/* ===== MEAL BUTTONS ===== */
.meal-buttons {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.meal-btn {
    background: white;
    border-radius: 14px;
    padding: 18px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.meal-btn::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, var(--meal-color), var(--meal-color-light));
    opacity: 0.08;
    transition: opacity 0.3s ease;
}

.meal-btn:active {
    transform: scale(0.98);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
}

.meal-btn:active::after {
    opacity: 0.15;
}

.meal-btn.breakfast {
    --meal-color: #ea580c;
    --meal-color-light: #fb923c;
}

.meal-btn.lunch {
    --meal-color: #16a34a;
    --meal-color-light: #4ade80;
}

.meal-btn.dinner {
    --meal-color: #7c3aed;
    --meal-color-light: #a78bfa;
}

.meal-icon-wrap {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--meal-color), var(--meal-color-light));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    flex-shrink: 0;
    position: relative;
    z-index: 1;
}

.meal-info {
    flex: 1;
    position: relative;
    z-index: 1;
}

.meal-title {
    font-size: 16px;
    font-weight: 700;
    color: #1a2332;
    margin-bottom: 2px;
}

.meal-count {
    font-size: 13px;
    color: #64748b;
    font-weight: 600;
}

.meal-count-badge {
    background: linear-gradient(135deg, var(--meal-color), var(--meal-color-light));
    color: white;
    padding: 4px 12px;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 800;
    position: relative;
    z-index: 1;
    min-width: 44px;
    text-align: center;
}

/* ===== ANIMATIONS ===== */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.summary-card,
.action-card,
.meal-btn,
.date-banner {
    animation: fadeInUp 0.5s ease-out backwards;
}

.summary-card:nth-child(1) { animation-delay: 0.05s; }
.summary-card:nth-child(2) { animation-delay: 0.1s; }
.summary-card:nth-child(3) { animation-delay: 0.15s; }
.summary-card:nth-child(4) { animation-delay: 0.2s; }

/* ===== RESPONSIVE ===== */
@media (max-width: 360px) {
    .summary-value {
        font-size: 28px;
    }

    .header-title {
        font-size: 16px;
    }

    .action-title {
        font-size: 14px;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header class="header">
    <div class="header-content">
        <div class="header-left">
            <img src="../assets/images/dblogo.png" alt="Logo" class="logo">
            <div class="header-info">
                <div class="header-title">Vendor Portal</div>
                <div class="header-subtitle">Canteen Management</div>
            </div>
        </div>
        <a href="../auth/logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<!-- MAIN CONTENT -->
<main class="main-content">

    <!-- DATE BANNER -->
    <div class="date-banner">
        <div class="date-label">Today's Date</div>
        <div class="date-value"><?= date('l, F j, Y') ?></div>
    </div>

    <!-- SUMMARY SECTION -->
    <section class="summary-section">
        <div class="summary-grid">
            <div class="summary-card total">
                <div class="summary-icon">📊</div>
                <div class="summary-label">Total Orders</div>
                <div class="summary-value"><?= $summary['total'] ?></div>
            </div>

            <div class="summary-card breakfast">
                <div class="summary-icon">🍳</div>
                <div class="summary-label">Breakfast</div>
                <div class="summary-value"><?= $summary['Breakfast'] ?></div>
            </div>

            <div class="summary-card lunch">
                <div class="summary-icon">🍛</div>
                <div class="summary-label">Lunch</div>
                <div class="summary-value"><?= $summary['Lunch'] ?></div>
            </div>

            <div class="summary-card dinner">
                <div class="summary-icon">🌙</div>
                <div class="summary-label">Dinner</div>
                <div class="summary-value"><?= $summary['Dinner'] ?></div>
            </div>
        </div>
    </section>

    <!-- QUICK ACTIONS -->
    <section class="section">
        <div class="section-header">
            <span class="section-icon">⚡</span>
            <h2 class="section-title">Quick Actions</h2>
        </div>

        <div class="meal-buttons">
            <a href="../vendor/todays_orders.php?meal=Breakfast" class="meal-btn breakfast">
                <div class="meal-icon-wrap">🍳</div>
                <div class="meal-info">
                    <div class="meal-title">Breakfast Orders</div>
                    <div class="meal-count">View all breakfast orders</div>
                </div>
                <div class="meal-count-badge"><?= $summary['Breakfast'] ?></div>
            </a>

            <a href="../vendor/todays_orders.php?meal=Lunch" class="meal-btn lunch">
                <div class="meal-icon-wrap">🍛</div>
                <div class="meal-info">
                    <div class="meal-title">Lunch Orders</div>
                    <div class="meal-count">View all lunch orders</div>
                </div>
                <div class="meal-count-badge"><?= $summary['Lunch'] ?></div>
            </a>

            <a href="../vendor/todays_orders.php?meal=Dinner" class="meal-btn dinner">
                <div class="meal-icon-wrap">🌙</div>
                <div class="meal-info">
                    <div class="meal-title">Dinner Orders</div>
                    <div class="meal-count">View all dinner orders</div>
                </div>
                <div class="meal-count-badge"><?= $summary['Dinner'] ?></div>
            </a>
        </div>
    </section>

    <!-- ORDERS MANAGEMENT -->
    <section class="section">
        <div class="section-header">
            <span class="section-icon">📦</span>
            <h2 class="section-title">Orders Management</h2>
        </div>

        <a href="../vendor/todays_orders.php" class="action-card blue">
            <div class="action-icon">📋</div>
            <div class="action-content">
                <div class="action-title">
                    Today's Orders
                    <span class="action-badge"><?= $summary['total'] ?></span>
                </div>
                <div class="action-subtitle">View all orders for today</div>
            </div>
            <span class="action-arrow">→</span>
        </a>

        <a href="../vendor/upcoming_orders.php" class="action-card teal">
            <div class="action-icon">📅</div>
            <div class="action-content">
                <div class="action-title">Upcoming Orders</div>
                <div class="action-subtitle">View future scheduled orders</div>
            </div>
            <span class="action-arrow">→</span>
        </a>

        <a href="../vendor/old_orders.php" class="action-card gray">
            <div class="action-icon">🗂️</div>
            <div class="action-content">
                <div class="action-title">Order History</div>
                <div class="action-subtitle">View past orders</div>
            </div>
            <span class="action-arrow">→</span>
        </a>
    </section>

    <!-- BULK & GUEST ORDERS -->
    <section class="section">
        <div class="section-header">
            <span class="section-icon">🍽️</span>
            <h2 class="section-title">Bulk & Guest Orders</h2>
        </div>

        <a href="../vendor/bulk_orders.php" class="action-card green">
            <div class="action-icon">📦</div>
            <div class="action-content">
                <div class="action-title">Bulk Orders</div>
                <div class="action-subtitle">Manage large quantity orders</div>
            </div>
            <span class="action-arrow">→</span>
        </a>

        <a href="../vendor/bulk_orders_history.php" class="action-card gray">
            <div class="action-icon">📜</div>
            <div class="action-content">
                <div class="action-title">Bulk Order History</div>
                <div class="action-subtitle">View past bulk orders</div>
            </div>
            <span class="action-arrow">→</span>
        </a>

        <a href="../vendor/guest_orders.php" class="action-card orange">
            <div class="action-icon">👥</div>
            <div class="action-content">
                <div class="action-title">Guest Orders</div>
                <div class="action-subtitle">Manage visitor meal orders</div>
            </div>
            <span class="action-arrow">→</span>
        </a>
    </section>

    <!-- PAYMENTS -->
    <section class="section">
        <div class="section-header">
            <span class="section-icon">💰</span>
            <h2 class="section-title">Payment Management</h2>
        </div>

        <a href="../vendor/employee_payment_add.php" class="action-card blue">
            <div class="action-icon">💳</div>
            <div class="action-content">
                <div class="action-title">Payment Entry</div>
                <div class="action-subtitle">Record new payment</div>
            </div>
            <span class="action-arrow">→</span>
        </a>

        <a href="../vendor/vendor_employee_payment_report.php" class="action-card amber">
            <div class="action-icon">📊</div>
            <div class="action-content">
                <div class="action-title">Payment Reports</div>
                <div class="action-subtitle">View payment history & analytics</div>
            </div>
            <span class="action-arrow">→</span>
        </a>
    </section>

    <!-- REPORTS -->
    <section class="section">
        <div class="section-header">
            <span class="section-icon">📈</span>
            <h2 class="section-title">Analytics & Reports</h2>
        </div>

        <a href="../vendor/reports.php" class="action-card gray">
            <div class="action-icon">📑</div>
            <div class="action-content">
                <div class="action-title">View Reports</div>
                <div class="action-subtitle">Access detailed analytics</div>
            </div>
            <span class="action-arrow">→</span>
        </a>
    </section>

</main>

</body>
</html>
