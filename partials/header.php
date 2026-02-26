<!DOCTYPE html>
<html>
<head>
    <title>Canteen Management</title>
    <link rel="stylesheet" href="/canteen/assets/css/style.css">
</head>
<body>

<div class="topbar">
    <div class="logo">🍽 Canteen System</div>
    <div class="user">
        Welcome, <?php echo $_SESSION['name']; ?> |
        <a href="/canteen/auth/logout.php">Logout</a>
    </div>
</div>

<div class="container">
