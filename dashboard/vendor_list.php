<?php
require 'admin_auth.php';

$result = $conn->query("
    SELECT v.id, v.vendor_name, v.contact_person, v.mobile, u.email
    FROM vendors v
    JOIN users u ON u.id = v.user_id
");
?>

<h2>Vendors</h2>

<table border="1" cellpadding="5">
<tr>
    <th>Name</th>
    <th>Email</th>
    <th>Contact</th>
    <th>Mobile</th>
    <th>Action</th>
</tr>

<?php while ($row = $result->fetch_assoc()) { ?>
<tr>
    <td><?= $row['vendor_name'] ?></td>
    <td><?= $row['email'] ?></td>
    <td><?= $row['contact_person'] ?></td>
    <td><?= $row['mobile'] ?></td>
    <td>
        <a href="vendor_edit.php?id=<?= $row['id'] ?>">Edit</a>
    </td>
</tr>
<?php } ?>
</table>
