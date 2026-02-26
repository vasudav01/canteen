<?php
session_start();
require_once "../config/db.php";

/* ADMIN CHECK */
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$msg = "";
$skipReasons = [];

if (isset($_POST['import'])) {

    if (!isset($_FILES['excel']) || $_FILES['excel']['error'] !== 0) {
        $msg = "❌ Please select a valid CSV file";
    } else {

        $file = $_FILES['excel']['tmp_name'];

        if (($handle = fopen($file, "r")) !== false) {

            fgetcsv($handle); // skip header
            $rowNumber = 1;
            $added = 0;
            $skipped = 0;

            while (($row = fgetcsv($handle, 1000, ",")) !== false) {
                $rowNumber++;

                if (count($row) < 8) {
                    $skipped++;
                    $skipReasons[] = "Row $rowNumber → Column count mismatch";
                    continue;
                }

                $name = preg_replace('/^\d+\s*/', '', trim($row[0]));
                $employee_code = trim($row[1]);
                $rawDoj = trim($row[2]);
                $email = trim($row[3]);
                $mobile = trim($row[4]);
                $department = trim($row[5]);
                $designation = trim($row[6]);

                $status = strtolower(trim($row[7]));
                if (!in_array($status, ['active','inactive'])) {
                    $status = 'active';
                }

                $doj = null;
                if ($rawDoj) {
                    $d = DateTime::createFromFormat('d/m/Y', $rawDoj);
                    if ($d) $doj = $d->format('Y-m-d');
                }

                if (!$name || !$email || !$employee_code || !$doj) {
                    $skipped++;
                    $skipReasons[] = "Row $rowNumber → Missing required fields";
                    continue;
                }

                $chk = $conn->prepare("
                    SELECT u.id FROM users u
                    JOIN employees e ON u.id = e.user_id
                    WHERE u.email=? OR e.employee_code=?
                ");
                $chk->bind_param("ss", $email, $employee_code);
                $chk->execute();
                $chk->store_result();

                if ($chk->num_rows > 0) {
                    $skipped++;
                    $skipReasons[] = "Row $rowNumber → Duplicate Email / Emp ID";
                    continue;
                }

                $password = password_hash("Welcome@123", PASSWORD_BCRYPT);

                $u = $conn->prepare("
                    INSERT INTO users
                    (name,email,mobile,password_hash,user_type,status,is_approved,created_at)
                    VALUES (?,?,?,?, 'employee', ?,1,NOW())
                ");
                $u->bind_param("sssss", $name, $email, $mobile, $password, $status);
                $u->execute();

                $user_id = $conn->insert_id;

                $e = $conn->prepare("
                    INSERT INTO employees
                    (user_id,employee_code,department,designation,date_of_joining)
                    VALUES (?,?,?,?,?)
                ");
                $e->bind_param("issss", $user_id, $employee_code, $department, $designation, $doj);
                $e->execute();

                $added++;
            }

            fclose($handle);
            $msg = "Imported: $added | Skipped: $skipped";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Import Employees</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body {
    font-family: system-ui, -apple-system, Segoe UI;
    background: #f1f5f9;
}

.card {
    max-width: 720px;
    margin: 40px auto;
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 10px 30px rgba(0,0,0,.08);
}

.header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.header h2 { margin:0; }

.back {
    text-decoration:none;
    color:#2563eb;
    font-weight:600;
}

input[type=file] {
    width:100%;
    padding:12px;
    border:1px dashed #94a3b8;
    border-radius:8px;
    background:#f8fafc;
}

button {
    width:100%;
    margin-top:15px;
    padding:12px;
    border:none;
    border-radius:8px;
    background:#2563eb;
    color:#fff;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
}

button:hover { background:#1d4ed8; }

.alert-success {
    margin-top:15px;
    background:#dcfce7;
    color:#166534;
    padding:10px;
    border-radius:6px;
    font-weight:600;
}

.alert-error {
    margin-top:15px;
    background:#fee2e2;
    color:#991b1b;
    padding:10px;
    border-radius:6px;
    font-weight:600;
}

.skip-box {
    margin-top:15px;
    background:#fff7ed;
    border:1px solid #fed7aa;
    border-radius:6px;
    padding:10px;
    max-height:180px;
    overflow:auto;
}

.skip-item {
    font-size:13px;
    color:#9a3412;
    margin-bottom:4px;
}

.footer {
    margin-top:18px;
    font-size:13px;
    color:#475569;
    line-height:1.6;
}
</style>
</head>

<body>

<div class="card">

<div class="header">
    <h2>📥 Import Employees</h2>
    <a class="back" href="employees_list.php">⬅ Back</a>
</div>

<form method="post" enctype="multipart/form-data">
    <input type="file" name="excel" accept=".csv" required>
    <button name="import">Import Employees</button>
</form>

<?php if ($msg): ?>
    <div class="<?= $added > 0 ? 'alert-success' : 'alert-error' ?>">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<?php if (!empty($skipReasons)): ?>
    <div class="skip-box">
        <strong>Skipped Rows</strong><br>
        <?php foreach ($skipReasons as $r): ?>
            <div class="skip-item">• <?= htmlspecialchars($r) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="footer">
    <b>CSV Format:</b><br>
    Name | Emp ID | DOJ (DD/MM/YYYY) | Email | Mobile | Department | Designation | Status<br>
    <b>Default Password:</b> Welcome@123
</div>

</div>

</body>
</html>
