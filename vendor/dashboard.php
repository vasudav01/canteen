<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'vendor') {
    header("Location: ../index.php");
    exit;
}

<a href="todays_orders.php">?? Today’s Orders</a>
<a href="old_orders.php">?? Old Orders</a>
<a href="reports.php">?? Reports</a>
<a href="../auth/logout.php" class="logout">?? Logout</a>


header("Location: todays_orders.php");
exit;
