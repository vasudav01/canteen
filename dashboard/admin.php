<?php
require 'admin_auth.php';
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.tailwindcss.com; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
header('Cache-Control: no-store, max-age=0');

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd   = date('Y-m-t');

$scalar = function($sql, $types = '', $params = []) use ($conn) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) { return 0; }
    if ($types) {
        $refs = [];
        foreach ($params as $k => $v) { $refs[$k] = &$params[$k]; }
        call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $refs));
    }
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res) { return 0; }
    $row = $res->fetch_assoc();
    if (!$row) { return 0; }
    if (isset($row['total'])) return (int)$row['total'];
    if (isset($row['qty'])) return (int)$row['qty'];
    $values = array_values($row);
    return (int)$values[0];
};

$pendingEmployees = $scalar("SELECT COUNT(*) total FROM users WHERE user_type='employee' AND is_approved=0");
$activeEmployees  = $scalar("SELECT COUNT(*) total FROM users WHERE user_type='employee' AND is_approved=1 AND status='active'");
$vendors          = $scalar("SELECT COUNT(*) total FROM users WHERE user_type='vendor'");

$todayPendingOrders     = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date=? AND status IN ('Booked','Ready','Out for delivery')", "s", [$today]);
$upcomingOrders         = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date > ?", "s", [$today]);
$todayCanteenCompleted  = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date=? AND status='Collected' AND serving_type='Canteen'", "s", [$today]);
$todayParcelCompleted   = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date=? AND status='Delivered' AND serving_type='Parcel'", "s", [$today]);

$todayPendingBulk     = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date=? AND status IN ('Sent to Vendor','Ready','Pending Admin Approval')", "s", [$today]);
$todayBulkCompleted   = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date=? AND status IN ('Consumed','Delivered','Completed')", "s", [$today]);
$todayBulkParcel      = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date=? AND serving_type='Parcel' AND status='Completed'", "s", [$today]);

$vendorNormalPending = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date=? AND status IN ('Ready','Out for delivery')", "s", [$today]);
$vendorBulkPending   = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date=? AND status IN ('Ready','Out for delivery')", "s", [$today]);
$vendorPendingTotal  = (int)$vendorNormalPending + (int)$vendorBulkPending;

$monthlyNormalCanteen        = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date BETWEEN ? AND ? AND serving_type='Canteen' AND status IN ('Consumed','Collected','Delivered')", "ss", [$monthStart, $monthEnd]);
$monthlyNormalParcel         = $scalar("SELECT COUNT(*) total FROM employee_orders WHERE order_date BETWEEN ? AND ? AND serving_type='Parcel' AND status='Delivered'", "ss", [$monthStart, $monthEnd]);
$monthlyBulkOrders           = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date BETWEEN ? AND ? AND status IN ('Delivered','Completed')", "ss", [$monthStart, $monthEnd]);
$monthlyBulkMealQty          = $scalar("SELECT IFNULL(SUM(quantity),0) qty FROM bulk_orders WHERE order_date BETWEEN ? AND ? AND status IN ('Delivered','Completed')", "ss", [$monthStart, $monthEnd]);
$monthlyBulkParcelOrders     = $scalar("SELECT COUNT(*) total FROM bulk_orders WHERE order_date BETWEEN ? AND ? AND serving_type='Parcel' AND status='Completed'", "ss", [$monthStart, $monthEnd]);
$monthlyBulkParcelMealQty    = $scalar("SELECT IFNULL(SUM(quantity),0) qty FROM bulk_orders WHERE order_date BETWEEN ? AND ? AND serving_type='Parcel' AND status='Completed'", "ss", [$monthStart, $monthEnd]);

$todayGuestPending   = $scalar("SELECT COUNT(*) total FROM guest_orders WHERE order_date=? AND status IN ('Approved','Ready')", "s", [$today]);
$todayGuestCompleted = $scalar("SELECT COUNT(*) total FROM guest_orders WHERE order_date=? AND status='Completed'", "s", [$today]);

$monthlyGuestOrders = $scalar("SELECT COUNT(*) total FROM guest_orders WHERE order_date BETWEEN ? AND ?", "ss", [$monthStart, $monthEnd]);
$monthlyGuestMeals  = $scalar("SELECT IFNULL(SUM(quantity),0) qty FROM guest_orders WHERE order_date BETWEEN ? AND ?", "ss", [$monthStart, $monthEnd]);
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#5b21b6">
<meta name="format-detection" content="telephone=no">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<title>Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 min-h-screen">

<header class="fixed top-0 left-0 right-0 z-50 w-full bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white shadow-xl" style="padding-top: env(safe-area-inset-top)">
    <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <img src="../assets/images/dblogo.png" alt="Logo" class="h-14 w-14 md:h-16 md:w-16 rounded-xl bg-white p-2 ring-2 ring-white/50 shadow-lg object-contain">
            <div>
                <div class="text-lg font-bold">Admin Portal</div>
                <div class="text-sm opacity-80">Canteen System</div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="hidden md:block text-sm">Welcome <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></span>
            <a href="../auth/logout.php" class="px-3 py-2 bg-white/20 rounded-lg border border-white/30 hover:bg-white/30 transition">Logout</a>
        </div>
    </div>
    <div class="h-2 bg-gradient-to-r from-indigo-600 via-cyan-500 to-teal-500 opacity-60"></div>
</header>

<div class="pt-28 md:pt-32 pb-24">
    <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-[16rem,1fr] gap-6">
        <aside class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 h-fit">
            <h2 class="text-xl font-bold mb-6">Admin Panel</h2>
            <nav class="space-y-6 text-sm font-medium">
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Users</div>
                    <div class="space-y-1">
                        <a href="../admin/pending_employees.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Employee Approvals</a>
                        <a href="../admin/employees_list.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Manage Employees</a>
                        <a href="../admin/assign_hod.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Assign HOD</a>
                        <a href="../admin/hod_list.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">HOD Mapped Details</a>
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Guest</div>
                    <div class="space-y-1">
                        <a href="../admin/guest_order_create.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Place Guest Order</a>
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Orders</div>
                    <div class="space-y-1">
                        <a href="../admin/orders.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Order Control</a>
                        <a href="../admin/bulk_orders_admin.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Bulk Approvals</a>
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Reports</div>
                    <div class="space-y-1">
                        <a href="../admin/reports.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Standard Order Reports</a>
                        <a href="../admin/bulk_orders_audit.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Bulk Order Reports</a>
                        <a href="../admin/guest_orders_accounts.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Guest Order Reports</a>
                        <a href="../admin/company_payable_summary.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Company/Employee Payable Summary</a>         
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Meals & Pricing</div>
                    <div class="space-y-1">
                        <a href="../admin/meal_cutoff.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Meal Cutoff</a>
                        <a href="../admin/meal_pricing.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Meal Pricing</a>
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Vendors</div>
                    <div class="space-y-1">
                        <a href="../admin/admin_vendor_add.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Add Vendor</a>
                        <a href="../admin/vendor_list.php" class="block px-3 py-2 rounded-lg hover:bg-indigo-50 hover:text-indigo-700 transition">Manage Vendors</a>
                    </div>
                </div>
                
                
                
                
                <div>
                    <a href="../auth/logout.php" class="block px-3 py-2 rounded-lg bg-red-50 text-red-700 hover:bg-red-100 transition">Logout</a>
                </div>
            </nav>
        </aside>

        <main class="space-y-10">
            <section class="bg-gradient-to-r from-teal-600 to-cyan-600 text-white rounded-2xl shadow-lg p-6">
                <div class="text-sm opacity-90">Monthly Summary — <?= date('F Y') ?></div>
                <div class="text-2xl md:text-3xl font-bold mt-1">Dashboard Overview</div>
                <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="rounded-xl bg-white/10 border border-white/20 p-4">
                        <div class="text-xs opacity-90">Normal Canteen</div>
                        <div class="text-3xl font-bold"><?= $monthlyNormalCanteen ?></div>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/20 p-4">
                        <div class="text-xs opacity-90">Normal Parcel</div>
                        <div class="text-3xl font-bold"><?= $monthlyNormalParcel ?></div>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/20 p-4">
                        <div class="text-xs opacity-90">Bulk Orders</div>
                        <div class="text-3xl font-bold"><?= $monthlyBulkOrders ?></div>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/20 p-4">
                        <div class="text-xs opacity-90">Guest Orders</div>
                        <div class="text-3xl font-bold"><?= $monthlyGuestOrders ?></div>
                    </div>
                </div>
            </section>

            <section>
                <h3 class="font-semibold text-lg mb-4">User Management</h3>
                <div class="grid md:grid-cols-3 gap-4">
                    <div onclick="location.href='../admin/pending_employees.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">User Management</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Pending Approval</div>
                        <div class="text-2xl font-bold mt-1"><?= $pendingEmployees ?></div>
                    </div>
                    <div onclick="location.href='../admin/employees_list.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">User Management</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Active Employees</div>
                        <div class="text-2xl font-bold mt-1"><?= $activeEmployees ?></div>
                    </div>
                    <div onclick="location.href='../dashboard/vendor_list.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">User Management</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Vendors</div>
                        <div class="text-2xl font-bold mt-1"><?= $vendors ?></div>
                    </div>
                </div>
            </section>

            <section>
                <h3 class="font-semibold text-lg mb-4">Today — Normal Orders</h3>
                <div class="grid md:grid-cols-4 gap-4">
                    <div onclick="location.href='../admin/orders.php'" class="cursor-pointer rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Normal Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Pending</div>
                        <div class="text-2xl font-bold text-amber-600 mt-1"><?= $todayPendingOrders ?></div>
                    </div>
                    <div onclick="location.href='../admin/orders.php'" class="cursor-pointer rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Normal Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Upcoming</div>
                        <div class="text-2xl font-bold text-cyan-600 mt-1"><?= $upcomingOrders ?></div>
                    </div>
                    <div onclick="location.href='../admin/orders.php'" class="cursor-pointer rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Normal Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Canteen Completed</div>
                        <div class="text-2xl font-bold text-emerald-600 mt-1"><?= $todayCanteenCompleted ?></div>
                    </div>
                    <div onclick="location.href='../admin/orders.php'" class="cursor-pointer rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Normal Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Parcel Completed</div>
                        <div class="text-2xl font-bold text-emerald-600 mt-1"><?= $todayParcelCompleted ?></div>
                    </div>
                </div>
            </section>

            <section>
                <h3 class="font-semibold text-lg mb-4">Today — Bulk Orders</h3>
                <div class="grid md:grid-cols-3 gap-4">
                    <div onclick="location.href='../admin/bulk_orders_admin.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Today — Bulk Orders</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Pending Bulk</div>
                        <div class="text-2xl font-bold mt-1"><?= $todayPendingBulk ?></div>
                    </div>
                    <div onclick="location.href='../admin/bulk_orders_audit.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-emerald-500 to-green-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Today — Bulk Orders</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Completed Bulk</div>
                        <div class="text-2xl font-bold mt-1"><?= $todayBulkCompleted ?></div>
                    </div>
                    <div onclick="location.href='../admin/bulk_orders_audit.php'" class="cursor-pointer rounded-2xl bg-gradient-to-br from-cyan-500 to-teal-600 text-white p-4 shadow-md hover:shadow-xl hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Today — Bulk Orders</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Bulk Parcel</div>
                        <div class="text-2xl font-bold mt-1"><?= $todayBulkParcel ?></div>
                    </div>
                </div>
            </section>

            <section>
                <h3 class="font-semibold text-lg mb-4">Today — Guest Orders</h3>
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Guest Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Pending Guest</div>
                        <div class="text-2xl font-bold text-amber-600 mt-1"><?= $todayGuestPending ?></div>
                    </div>
                    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:shadow-lg hover:-translate-y-1 transition">
                        <div class="text-[11px] uppercase tracking-wide text-slate-600">Today — Guest Orders</div>
                        <div class="text-[13px] text-slate-600 mt-0.5">Completed Guest</div>
                        <div class="text-2xl font-bold text-emerald-600 mt-1"><?= $todayGuestCompleted ?></div>
                    </div>
                </div>
            </section>

            <section>
                <h3 class="font-semibold text-lg mb-4">Monthly Consumption</h3>
                <div class="grid md:grid-cols-5 gap-4">
                    <div class="rounded-2xl bg-gradient-to-br from-teal-500 to-teal-600 text-white p-4 shadow-md">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Monthly Consumption</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Normal Canteen</div>
                        <div class="text-2xl font-bold mt-1"><?= $monthlyNormalCanteen ?></div>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-cyan-500 to-cyan-600 text-white p-4 shadow-md">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Monthly Consumption</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Normal Parcel</div>
                        <div class="text-2xl font-bold mt-1"><?= $monthlyNormalParcel ?></div>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-500 to-violet-600 text-white p-4 shadow-md">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Monthly Consumption</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Bulk Canteen</div>
                        <div class="text-2xl font-bold mt-1"><?= $monthlyBulkOrders ?> <span class="text-white/80">(<?= $monthlyBulkMealQty ?>)</span></div>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-fuchsia-500 to-fuchsia-600 text-white p-4 shadow-md">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Monthly Consumption</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Bulk Parcel</div>
                        <div class="text-2xl font-bold mt-1"><?= $monthlyBulkParcelOrders ?> <span class="text-white/80">(<?= $monthlyBulkParcelMealQty ?>)</span></div>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white p-4 shadow-md">
                        <div class="text-[11px] uppercase tracking-wide opacity-80">Monthly Consumption</div>
                        <div class="text-[13px] opacity-90 mt-0.5">Guest Orders</div>
                        <div class="text-2xl font-bold mt-1"><?= $monthlyGuestOrders ?> <span class="text-white/80">(<?= $monthlyGuestMeals ?>)</span></div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

<nav class="fixed bottom-0 left-0 right-0 z-50 md:hidden">
    <div class="bg-white/95 backdrop-blur-md border-t border-slate-200" style="padding-bottom: env(safe-area-inset-bottom)">
        <div class="max-w-7xl mx-auto grid grid-cols-5 text-xs">
            <a href="../admin/orders.php" class="flex flex-col items-center justify-center py-3 hover:bg-slate-50">
                <span class="text-lg">📦</span>
                <span>Orders</span>
            </a>
            <a href="../admin/bulk_orders_admin.php" class="flex flex-col items-center justify-center py-3 hover:bg-slate-50">
                <span class="text-lg">🧳</span>
                <span>Bulk</span>
            </a>
            <a href="../admin/employees_list.php" class="flex flex-col items-center justify-center py-3 hover:bg-slate-50">
                <span class="text-lg">👥</span>
                <span>Users</span>
            </a>
            <a href="../admin/reports.php" class="flex flex-col items-center justify-center py-3 hover:bg-slate-50">
                <span class="text-lg">📈</span>
                <span>Reports</span>
            </a>
            <a href="../auth/logout.php" class="flex flex-col items-center justify-center py-3 hover:bg-slate-50 text-red-600">
                <span class="text-lg">🚪</span>
                <span>Logout</span>
            </a>
        </div>
    </div>
</nav>

</body>
</html>
