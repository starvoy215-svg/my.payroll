<?php
session_start();

// Check if admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "payroll";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

$message = '';
$error = false;

$id = (int)$_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $advance_cash = (float)($_POST['advance_cash'] ?? 0);
    $other_deductions = (float)($_POST['other_deductions'] ?? 0);

    // Recalculate total_deductions and net_pay
    $stmt = mysqli_prepare($sql_connect, "SELECT gross_pay, ot_pay, total_late_minutes * rate_per_hour + total_undertime_minutes * rate_per_hour + leave_hours * rate_per_hour AS existing_deductions FROM payroll WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($row) {
        $gross_pay = (float)$row['gross_pay'];
        $ot_pay = (float)$row['ot_pay'];
        $existing_deductions = (float)$row['existing_deductions'];
        $total_deductions = $existing_deductions + $advance_cash + $other_deductions;
        $net_pay = $gross_pay + $ot_pay - $total_deductions;

        $update_stmt = mysqli_prepare($sql_connect, "UPDATE payroll SET advance_cash = ?, other_deductions = ?, total_deductions = ?, net_pay = ? WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "ddddi", $advance_cash, $other_deductions, $total_deductions, $net_pay, $id);
        if (mysqli_stmt_execute($update_stmt)) {
            $message = "Payslip updated successfully!";
            $error = false;
        } else {
            $message = "Update failed: " . htmlspecialchars(mysqli_error($sql_connect));
            $error = true;
        }
        mysqli_stmt_close($update_stmt);
    } else {
        $message = "Payslip not found.";
        $error = true;
    }
}

// Fetch current payslip
$stmt = mysqli_prepare($sql_connect, "SELECT p.*, e.name, e.position FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$payslip = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payslip</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .header { background: #28a745; color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 5px; margin-bottom: 20px; }
        .header a { color: white; text-decoration: none; background: #1e7e34; padding: 5px 10px; border-radius: 3px; margin-left: 10px; }
        .header a:hover { background: #155724; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .form-group { margin-bottom: 15px; }
        label { display: inline-block; width: 200px; font-weight: bold; }
        input { padding: 8px 12px; border: 1px solid #ddd; border-radius: 3px; }
        button { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer; }
        button:hover { background: #218838; }
        .message { padding: 10px; margin: 10px 0; border-radius: 3px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
    <div class="header">
        <div><h2>Edit Payslip</h2></div>
        <div>
            <a href="payroll.php">Back to Payslips</a>
            <a href="payslip_calculator.php">Calculator</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($payslip): ?>
            <h3>Editing Payslip for <?php echo htmlspecialchars($payslip['name']); ?> (<?php echo htmlspecialchars($payslip['position']); ?>)</h3>
            <p>Period: <?php echo htmlspecialchars($payslip['date_from']); ?> to <?php echo htmlspecialchars($payslip['date_to']); ?></p>

            <form method="post" action="edit_payslip.php?id=<?php echo $id; ?>">
                <div class="form-group">
                    <label for="advance_cash">Advance Cash (₱):</label>
                    <input type="number" step="0.01" id="advance_cash" name="advance_cash" value="<?php echo number_format($payslip['advance_cash'], 2); ?>">
                </div>

                <div class="form-group">
                    <label for="other_deductions">Other Deductions (₱):</label>
                    <input type="number" step="0.01" id="other_deductions" name="other_deductions" value="<?php echo number_format($payslip['other_deductions'], 2); ?>">
                </div>

                <button type="submit">Update Payslip</button>
            </form>
        <?php else: ?>
            <p>Payslip not found.</p>
        <?php endif; ?>
    </div>
</body>
</html>