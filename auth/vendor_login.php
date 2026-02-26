$stmt = $conn->prepare("
    SELECT * FROM vendors 
    WHERE email = ? AND status = 1
");
