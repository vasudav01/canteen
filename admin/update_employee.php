<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

/* ===========================
   POST → UPDATE EMPLOYEE
=========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)$_POST['id'];

    $employee_code = trim($_POST['employee_code']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $department = trim($_POST['department']);
    $designation = trim($_POST['designation']);
    $doj = $_POST['date_of_joining'];
    $status = $_POST['status'];
    $hostel = $_POST['hostel_resident'];

    if (!$id || !$employee_code || !$name || !$email) {
        $_SESSION['flash_error'] = "Invalid request";
        header("Location: employees_list.php");
        exit;
    }

    /* DUPLICATE CHECK FOR EMPLOYEE CODE */
    $chk = $conn->prepare("
        SELECT id FROM employees
        WHERE employee_code = ? AND user_id != ?
    ");
    $chk->bind_param("si", $employee_code, $id);
    $chk->execute();
    $chk->store_result();

    if ($chk->num_rows > 0) {
        $_SESSION['flash_error'] = "Employee Code already exists";
        header("Location: edit_employee.php?id=".$id);
        exit;
    }

    /* UPDATE USERS */
    $u = $conn->prepare("
        UPDATE users 
        SET name=?, email=?, mobile=?, status=? 
        WHERE id=?
    ");
    $u->bind_param("ssssi", $name, $email, $mobile, $status, $id);
    $u->execute();

    /* UPDATE EMPLOYEES */
    $e = $conn->prepare("
        UPDATE employees
        SET employee_code=?, department=?, designation=?, date_of_joining=?, hostel_resident=?
        WHERE user_id=?
    ");
    $e->bind_param(
        "sssssi",
        $employee_code,
        $department,
        $designation,
        $doj,
        $hostel,
        $id
    );
    $e->execute();

    /* ✅ SUCCESS MESSAGE */
    $_SESSION['flash_success'] = "Employee updated successfully";

    header("Location: employees_list.php");
    exit;
}

/* ===========================
   GET → STATUS / RESET
=========================== */
if (isset($_GET['id'], $_GET['action'])) {

    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'disable') {
        $conn->query("UPDATE users SET status='inactive' WHERE id=$id");
        $_SESSION['flash_success'] = "Employee disabled successfully";
    }

    if ($action === 'enable') {
        $conn->query("UPDATE users SET status='active' WHERE id=$id");
        $_SESSION['flash_success'] = "Employee enabled successfully";
    }

    if ($action === 'reset') {
        $pwd = password_hash("Welcome@123", PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password_hash=? WHERE id=?");
        $stmt->bind_param("si", $pwd, $id);
        $stmt->execute();
        $_SESSION['flash_success'] = "Password reset successfully";
    }

    header("Location: employees_list.php");
    exit;
}

die("Invalid request");
