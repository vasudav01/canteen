<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

$meal   = $_GET['meal'] ?? '';
$type   = $_GET['type'] ?? 'all';
$search = trim($_GET['search'] ?? '');

if (!$meal) {
    header("Location: ../dashboard/vendor.php");
    exit;
}

$mealEncoded   = urlencode($meal);
$typeEncoded   = urlencode($type);
$searchEncoded = urlencode($search);

/* =========================
   BULK UPDATE HANDLER
   (Only for Canteen & Parcel)
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['bulk_status']) 
    && in_array($type, ['canteen','parcel'])) {

    $bulkStatus = $_POST['bulk_status'];
    $selectedOrders = $_POST['order_ids'] ?? [];

    if (!empty($selectedOrders)) {

        foreach ($selectedOrders as $id) {

            $id = (int)$id;

            $checkStmt = $conn->prepare("
                SELECT status, serving_type
                FROM employee_orders
                WHERE id=?
            ");
            $checkStmt->bind_param("i", $id);
            $checkStmt->execute();
            $orderData = $checkStmt->get_result()->fetch_assoc();

            if (!$orderData) continue;

            $currentStatus = $orderData['status'];
            $servingType   = $orderData['serving_type'];

            /* DO NOT MODIFY FINAL STATES */
            if (
                ($servingType === 'Canteen' && $currentStatus === 'Collected') ||
                ($servingType === 'Parcel'  && $currentStatus === 'Delivered')
            ) {
                continue;
            }

            $sql = null;

            /* CANTEEN FLOW */
            if ($servingType === 'Canteen') {

                if ($currentStatus === 'Booked' && $bulkStatus === 'Ready') {
                    $sql = "UPDATE employee_orders SET status='Ready', ready_at=NOW() WHERE id=?";
                }
                elseif ($currentStatus === 'Ready' && $bulkStatus === 'Collected') {
                    $sql = "UPDATE employee_orders SET status='Collected', collected_at=NOW() WHERE id=?";
                }

            }

            /* PARCEL FLOW */
            elseif ($servingType === 'Parcel') {

                if ($currentStatus === 'Booked' && $bulkStatus === 'Ready') {
                    $sql = "UPDATE employee_orders SET status='Ready', ready_at=NOW() WHERE id=?";
                }
                elseif ($currentStatus === 'Ready' && $bulkStatus === 'Out for delivery') {
                    $sql = "UPDATE employee_orders SET status='Out for delivery' WHERE id=?";
                }
                elseif ($currentStatus === 'Out for delivery' && $bulkStatus === 'Delivered') {
                    $sql = "UPDATE employee_orders SET status='Delivered', delivered_at=NOW() WHERE id=?";
                }

            }

            if ($sql) {
                $stmtUpdate = $conn->prepare($sql);
                $stmtUpdate->bind_param("i", $id);
                $stmtUpdate->execute();
            }
        }
    }

    header("Location: manage_today_orders.php?meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded");
    exit;
}

/* =========================
   TYPE FILTER
========================= */
$typeFilter = "";
if ($type === 'canteen') {
    $typeFilter = "AND eo.serving_type='Canteen'";
}
elseif ($type === 'parcel') {
    $typeFilter = "AND eo.serving_type='Parcel'";
}

/* =========================
   STATUS FILTER
========================= */
if ($type === 'completed') {
    $statusFilter = "AND eo.status IN ('Collected','Delivered')";
} else {
    $statusFilter = "AND eo.status NOT IN ('Collected','Delivered')";
}

/* =========================
   SEARCH FILTER
========================= */
$searchFilter = "";
if (!empty($search)) {
    $searchFilter = "AND (u.name LIKE ? OR e.employee_code LIKE ?)";
}

/* =========================
   FETCH ORDERS
========================= */
$query = "
    SELECT eo.id,
           eo.shift,
           eo.serving_type,
           eo.status,
           u.name AS employee_name,
           e.employee_code
    FROM employee_orders eo
    JOIN users u ON eo.user_id = u.id
    JOIN employees e ON eo.employee_id = e.id
    WHERE eo.order_date = CURDATE()
      AND eo.meal_type = ?
      $typeFilter
      $statusFilter
      $searchFilter
    ORDER BY eo.created_at ASC
";

$stmt = $conn->prepare($query);

if (!empty($search)) {
    $like = "%$search%";
    $stmt->bind_param("sss", $meal, $like, $like);
} else {
    $stmt->bind_param("s", $meal);
}

$stmt->execute();
$orders = $stmt->get_result();

// Count for badges
$totalCount = $orders->num_rows;
$bookedCount = 0;
$readyCount = 0;
$outCount = 0;
$completedCount = 0;

$orders->data_seek(0);
while($row = $orders->fetch_assoc()) {
    if($row['status'] == 'Booked') $bookedCount++;
    elseif($row['status'] == 'Ready') $readyCount++;
    elseif($row['status'] == 'Out for delivery') $outCount++;
    elseif(in_array($row['status'], ['Collected', 'Delivered'])) $completedCount++;
}
$orders->data_seek(0);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= htmlspecialchars($meal) ?> Orders</title>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    -webkit-tap-highlight-color: transparent;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    background: #0f172a;
    color: #e2e8f0;
}

/* Mobile-first container */
.app {
    max-width: 100%;
    min-height: 100vh;
    background: #0f172a;
    padding-bottom: 20px;
}

/* Header */
.header {
    position: sticky;
    top: 0;
    z-index: 100;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #334155;
    backdrop-filter: blur(10px);
}

.header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-left h1 {
    font-size: 18px;
    font-weight: 600;
}

.meal-chip {
    background: #3b82f6;
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 500;
}

.header-right {
    display: flex;
    gap: 8px;
}

.header-btn {
    width: 40px;
    height: 40px;
    border-radius: 30px;
    background: rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: white;
    font-size: 18px;
}

/* Main content */
.content {
    padding: 12px;
}

/* Order type tabs - scrollable */
.type-tabs {
    display: flex;
    gap: 6px;
    overflow-x: auto;
    padding: 4px 0 12px;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.type-tabs::-webkit-scrollbar {
    display: none;
}

.type-tab {
    padding: 8px 16px;
    border-radius: 30px;
    background: #1e293b;
    color: #94a3b8;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 4px;
}

.type-tab.active {
    background: #3b82f6;
    color: white;
}

.type-tab .count {
    background: rgba(255,255,255,0.2);
    padding: 2px 6px;
    border-radius: 20px;
    font-size: 11px;
    margin-left: 4px;
}

/* Search section - collapsible */
.search-section {
    margin-bottom: 12px;
}

.search-toggle {
    width: 100%;
    padding: 12px;
    background: #1e293b;
    border: none;
    border-radius: 30px;
    color: #94a3b8;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.search-toggle i {
    font-size: 16px;
}

.search-box {
    display: none;
    margin-top: 8px;
    gap: 8px;
}

.search-box.active {
    display: flex;
}

.search-box input {
    flex: 1;
    padding: 14px 16px;
    border: none;
    border-radius: 30px;
    background: #1e293b;
    color: white;
    font-size: 14px;
    outline: none;
}

.search-box button {
    padding: 14px 20px;
    border: none;
    border-radius: 30px;
    background: #3b82f6;
    color: white;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
}

/* Filter chips row */
.filter-row {
    display: flex;
    gap: 6px;
    overflow-x: auto;
    padding: 4px 0 12px;
    scrollbar-width: none;
}

.filter-row::-webkit-scrollbar {
    display: none;
}

.filter-chip {
    padding: 8px 16px;
    border-radius: 30px;
    background: #1e293b;
    color: #94a3b8;
    border: none;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 4px;
    cursor: pointer;
}

.filter-chip.active {
    background: #3b82f6;
    color: white;
}

.filter-chip i {
    font-size: 12px;
}

/* Bulk actions - compact */
.bulk-bar {
    background: #1e293b;
    border-radius: 30px;
    padding: 8px 12px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.bulk-btn {
    padding: 8px 14px;
    border: none;
    border-radius: 20px;
    background: #334155;
    color: white;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 4px;
    cursor: pointer;
    white-space: nowrap;
}

.bulk-select {
    flex: 1;
    min-width: 130px;
    padding: 8px 12px;
    border: none;
    border-radius: 20px;
    background: #334155;
    color: white;
    font-size: 12px;
    font-weight: 500;
    outline: none;
}

.bulk-select option {
    background: #1e293b;
}

.apply-btn {
    padding: 8px 16px;
    border: none;
    border-radius: 20px;
    background: #10b981;
    color: white;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 4px;
    cursor: pointer;
    white-space: nowrap;
}

/* Orders list */
.orders-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Order card - compact */
.order-card {
    background: #1e293b;
    border-radius: 16px;
    padding: 14px;
    position: relative;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 8px;
}

.emp-info h3 {
    font-size: 15px;
    font-weight: 600;
    color: white;
    margin-bottom: 2px;
}

.emp-code {
    font-size: 12px;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Status badges - compact */
.status-badge {
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.status-badge.Booked {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.Ready {
    background: #dbeafe;
    color: #1e40af;
}

.status-badge.Outfordelivery {
    background: #ffedd5;
    color: #9a3412;
}

.status-badge.Collected,
.status-badge.Delivered {
    background: #dcfce7;
    color: #166534;
}

/* Meta row - compact */
.meta-row {
    display: flex;
    gap: 6px;
    margin: 8px 0;
    flex-wrap: wrap;
}

.meta-item {
    background: #334155;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    color: #cbd5e1;
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Action row */
.action-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #334155;
}

.action-btn {
    flex: 1;
    padding: 10px;
    background: #3b82f6;
    color: white;
    text-decoration: none;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
}

/* Checkbox - compact */
.checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
}

.checkbox-wrap input[type="checkbox"] {
    width: 20px;
    height: 20px;
    accent-color: #3b82f6;
}

.checkbox-wrap label {
    font-size: 11px;
    color: #94a3b8;
    white-space: nowrap;
}

/* Empty state */
.empty-state {
    background: #1e293b;
    border-radius: 16px;
    padding: 40px 20px;
    text-align: center;
    color: #94a3b8;
}

.empty-state i {
    font-size: 40px;
    margin-bottom: 10px;
    opacity: 0.5;
}

/* Count indicator */
.count-indicator {
    background: #3b82f6;
    color: white;
    padding: 2px 6px;
    border-radius: 12px;
    font-size: 10px;
    margin-left: 4px;
}

/* Hidden class */
.hidden {
    display: none !important;
}

/* Two-line filter row for status and bulk */
.filter-group {
    margin-bottom: 12px;
}

.filter-label {
    font-size: 11px;
    color: #94a3b8;
    margin-bottom: 6px;
    padding-left: 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
</style>
</head>
<body>
<div class="app">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>Today's Orders</h1>
            <span class="meal-chip"><?= htmlspecialchars($meal) ?></span>
        </div>
        <div class="header-right">
            <a href="#" class="header-btn" onclick="document.querySelector('.search-toggle').click()">
                <i>🔍</i>
            </a>
            <a href="../dashboard/vendor.php" class="header-btn">←</a>
        </div>
    </div>

    <div class="content">
        <!-- Order Type Tabs -->
        <div class="type-tabs">
            <a href="?meal=<?= $mealEncoded ?>&type=all" class="type-tab <?= $type==='all'?'active':'' ?>">
                <span>All</span>
                <span class="count"><?= $totalCount ?></span>
            </a>
            <a href="?meal=<?= $mealEncoded ?>&type=canteen" class="type-tab <?= $type==='canteen'?'active':'' ?>">
                <span>🍽️ Canteen</span>
            </a>
            <a href="?meal=<?= $mealEncoded ?>&type=parcel" class="type-tab <?= $type==='parcel'?'active':'' ?>">
                <span>📦 Parcel</span>
            </a>
            <a href="?meal=<?= $mealEncoded ?>&type=completed" class="type-tab <?= $type==='completed'?'active':'' ?>">
                <span>✅ Completed</span>
            </a>
        </div>

        <!-- Collapsible Search -->
        <div class="search-section">
            <button class="search-toggle" onclick="toggleSearch()">
                <i>🔍</i> Tap to search employees...
            </button>
            <form method="GET" class="search-box" id="searchBox">
                <input type="hidden" name="meal" value="<?= $meal ?>">
                <input type="hidden" name="type" value="<?= $type ?>">
                <input type="text" name="search" placeholder="Name or employee code" 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Go</button>
            </form>
        </div>

        <!-- Status Filter Row -->
        <div class="filter-group">
            <div class="filter-label">STATUS FILTER</div>
            <div class="filter-row">
                <button class="filter-chip active" onclick="filterStatus('all')">
                    <span>All</span>
                    <span class="count-indicator"><?= $totalCount ?></span>
                </button>
                <button class="filter-chip" onclick="filterStatus('Booked')">
                    <span>📅 Booked</span>
                    <span class="count-indicator"><?= $bookedCount ?></span>
                </button>
                <button class="filter-chip" onclick="filterStatus('Ready')">
                    <span>🔥 Ready</span>
                    <span class="count-indicator"><?= $readyCount ?></span>
                </button>
                <?php if($type === 'parcel'): ?>
                <button class="filter-chip" onclick="filterStatus('Out for delivery')">
                    <span>🚚 Out</span>
                    <span class="count-indicator"><?= $outCount ?></span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bulk Actions (only for canteen/parcel) -->
        <?php if(in_array($type, ['canteen', 'parcel'])): ?>
        <form method="POST">
            <div class="filter-group">
                <div class="filter-label">BULK ACTIONS</div>
                <div class="bulk-bar">
                    <button type="button" class="bulk-btn" onclick="toggleAll(true)">
                        <span>✅</span> All
                    </button>
                    <button type="button" class="bulk-btn" onclick="toggleAll(false)">
                        <span>❌</span> Clear
                    </button>
                    <select name="bulk_status" class="bulk-select" required>
                        <option value="">Update Status</option>
                        <?php if($type === 'canteen'): ?>
                            <option value="Ready">Mark Ready</option>
                            <option value="Collected">Mark Collected</option>
                        <?php else: ?>
                            <option value="Ready">Mark Ready</option>
                            <option value="Out for delivery">Mark Out</option>
                            <option value="Delivered">Mark Delivered</option>
                        <?php endif; ?>
                    </select>
                    <button type="submit" class="apply-btn">
                        <span>✓</span> Apply
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Orders List -->
        <div class="orders-list">
            <?php if($orders->num_rows === 0): ?>
                <div class="empty-state">
                    <i>🍽️</i>
                    <p>No orders found</p>
                </div>
            <?php endif; ?>

            <?php while($row = $orders->fetch_assoc()): ?>
            <div class="order-card" data-status="<?= htmlspecialchars($row['status']) ?>">
                <!-- Card Header -->
                <div class="card-header">
                    <div class="emp-info">
                        <h3><?= htmlspecialchars($row['employee_name']) ?></h3>
                        <div class="emp-code">
                            <span>🆔</span> <?= htmlspecialchars($row['employee_code']) ?>
                        </div>
                    </div>
                    <div class="status-badge <?= str_replace(' ', '', $row['status']) ?>">
                        <?php
                        $icon = '';
                        if($row['status'] == 'Booked') $icon = '📅';
                        elseif($row['status'] == 'Ready') $icon = '🔥';
                        elseif($row['status'] == 'Out for delivery') $icon = '🚚';
                        elseif(in_array($row['status'], ['Collected', 'Delivered'])) $icon = '✅';
                        echo $icon . ' ' . htmlspecialchars($row['status']);
                        ?>
                    </div>
                </div>

                <!-- Meta Info -->
                <div class="meta-row">
                    <span class="meta-item">
                        <span>⏰</span> <?= htmlspecialchars($row['shift']) ?>
                    </span>
                    <span class="meta-item">
                        <span><?= $row['serving_type'] == 'Canteen' ? '🍽️' : '📦' ?></span>
                        <?= htmlspecialchars($row['serving_type']) ?>
                    </span>
                </div>

                <!-- Action Row -->
                <?php if($type !== 'completed'): ?>
                <div class="action-row">
                    <?php
                    $id = (int)$row['id'];
                    $status = $row['status'];
                    $serving = $row['serving_type'];

                    if ($serving === 'Canteen') {
                        if ($status === 'Booked')
                            echo "<a href='update_order_status.php?id=$id&action=ready&meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded' class='action-btn'>🔥 Ready</a>";
                        elseif ($status === 'Ready')
                            echo "<a href='update_order_status.php?id=$id&action=collected&meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded' class='action-btn'>✅ Collected</a>";
                    }
                    elseif ($serving === 'Parcel') {
                        if ($status === 'Booked')
                            echo "<a href='update_order_status.php?id=$id&action=ready&meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded' class='action-btn'>🔥 Ready</a>";
                        elseif ($status === 'Ready')
                            echo "<a href='update_order_status.php?id=$id&action=out_for_delivery&meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded' class='action-btn'>🚚 Out</a>";
                        elseif ($status === 'Out for delivery')
                            echo "<a href='update_order_status.php?id=$id&action=delivered&meal=$mealEncoded&type=$typeEncoded&search=$searchEncoded' class='action-btn'>✅ Delivered</a>";
                    }
                    ?>

                    <?php if(in_array($type, ['canteen', 'parcel'])): ?>
                    <div class="checkbox-wrap">
                        <input type="checkbox" name="order_ids[]" value="<?= $id ?>" id="order_<?= $id ?>">
                        <label for="order_<?= $id ?>">Select</label>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </div>

        <?php if(in_array($type, ['canteen', 'parcel'])): ?>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle search box
function toggleSearch() {
    document.getElementById('searchBox').classList.toggle('active');
}

// Toggle all checkboxes
function toggleAll(state) {
    document.querySelectorAll('input[type="checkbox"][name="order_ids[]"]')
        .forEach(cb => cb.checked = state);
}

// Filter by status
function filterStatus(status) {
    const cards = document.querySelectorAll('.order-card');
    const chips = document.querySelectorAll('.filter-chip');
    
    cards.forEach(card => {
        if(status === 'all' || card.dataset.status === status) {
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    });
    
    chips.forEach(chip => {
        chip.classList.remove('active');
        if((status === 'all' && chip.textContent.includes('All')) ||
           (status === 'Booked' && chip.textContent.includes('Booked')) ||
           (status === 'Ready' && chip.textContent.includes('Ready')) ||
           (status === 'Out for delivery' && chip.textContent.includes('Out'))) {
            chip.classList.add('active');
        }
    });
}

// Auto-hide search if clicked outside
document.addEventListener('click', function(e) {
    const searchBox = document.getElementById('searchBox');
    const searchToggle = document.querySelector('.search-toggle');
    
    if (!searchBox.contains(e.target) && !searchToggle.contains(e.target)) {
        searchBox.classList.remove('active');
    }
});

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    filterStatus('all');
    
    // Show search if has value
    if(document.querySelector('input[name="search"]').value) {
        document.getElementById('searchBox').classList.add('active');
    }
});
</script>
</body>
</html>