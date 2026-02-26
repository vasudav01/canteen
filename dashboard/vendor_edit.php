<?php
require 'admin.php';

$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM vendors WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$vendor = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("
        UPDATE vendors 
        SET vendor_name=?, email=?, contact_person=?, mobile=?, status=? 
        WHERE id=?
    ");
    $stmt->bind_param(
        "ssssii",
        $_POST['vendor_name'],
        $_POST['email'],
        $_POST['contact_person'],
        $_POST['mobile'],
        $_POST['status'],
        $id
    );
    $stmt->execute();

    header("Location: vendor_list.php");
    exit;
}
?>

<h2>Edit Vendor</h2>

<form method="post">

    Vendor Name: <input name="vendor_name" value="<?= $vendor['vendor_name']; ?>"><br><br>
    Email: <input name="email" value="<?= $vendor['email']; ?>"><br><br>
    Contact Person: <input name="contact_person" value="<?= $vendor['contact_person']; ?>"><br><br>
    Mobile: <input name="mobile" value="<?= $vendor['mobile']; ?>"><br><br>
    New Password (leave blank to keep unchanged):<br>
    <input type="password" name="password"><br><br>
    Status:
    <select name="status">
        <option value="1" <?= $vendor['status']==1?'selected':''; ?>>Active</option>
        <option value="0" <?= $vendor['status']==0?'selected':''; ?>>Inactive</option>
    </select><br><br>
    <button type="submit">Update Vendor</button>
</form>
