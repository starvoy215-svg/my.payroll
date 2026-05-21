<?php
session_start();

// Allow access for logged in users
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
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

$id = (int)$_GET['id'] ?? 0;

// Check if employee can view their own, or admin can view all
$can_view = false;
if (isset($_SESSION['admin_id'])) {
    $can_view = true;
} elseif (isset($_SESSION['user_id'])) {
    $stmt = mysqli_prepare($sql_connect, "SELECT employee_id FROM payroll WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if ($row && $row['employee_id'] == $_SESSION['user_id']) {
        $can_view = true;
    }
}

if (!$can_view) {
    die("Access denied.");
}

// Fetch payslip
$stmt = mysqli_prepare($sql_connect, "SELECT p.*, e.name, e.position FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$payslip = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

mysqli_close($sql_connect);

if (!$payslip) {
    die("Payslip not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip Receipt</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: white; }
        .receipt { max-width: 600px; margin: 0 auto; border: 1px solid #000; padding: 20px; }
        .header { text-align: center; border-bottom: 1px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0; }
        .details { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .section { width: 48%; }
        .section h3 { margin-top: 0; font-size: 16px; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        .item { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .total { font-weight: bold; font-size: 18px; border-top: 1px solid #000; padding-top: 10px; margin-top: 20px; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; }
        @media print { body { margin: 0; } .receipt { border: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="receipt">
        <div class="header">
            <h1>Company Name</h1>
            <p>123 Business Street, City, Country</p>
            <p>Phone: (123) 456-7890 | Email: info@company.com</p>
            <h2>Payslip Receipt</h2>
        </div>

        <div class="details">
            <div class="section">
                <h3>Employee Information</h3>
                <div class="item"><span>Name:</span> <span><?php echo htmlspecialchars($payslip['name']); ?></span></div>
                <div class="item"><span>Position:</span> <span><?php echo htmlspecialchars($payslip['position']); ?></span></div>
                <div class="item"><span>Employee ID:</span> <span><?php echo htmlspecialchars($payslip['employee_id']); ?></span></div>
            </div>
            <div class="section">
                <h3>Pay Period</h3>
                <div class="item"><span>From:</span> <span><?php echo htmlspecialchars($payslip['date_from']); ?></span></div>
                <div class="item"><span>To:</span> <span><?php echo htmlspecialchars($payslip['date_to']); ?></span></div>
                <div class="item"><span>Pay Date:</span> <span><?php echo date('Y-m-d'); ?></span></div>
            </div>
        </div>

        <div class="section">
            <h3>Earnings</h3>
            <div class="item"><span>Rate per Hour:</span> <span>₱<?php echo number_format($payslip['rate_per_hour'], 2); ?></span></div>
            <div class="item"><span>Total Hours:</span> <span><?php echo number_format($payslip['total_hours'], 2); ?></span></div>
            <div class="item"><span>Gross Pay:</span> <span>₱<?php echo number_format($payslip['gross_pay'], 2); ?></span></div>
            <div class="item"><span>Overtime Pay:</span> <span>₱<?php echo number_format($payslip['ot_pay'], 2); ?></span></div>
        </div>

        <div class="section">
            <h3>Deductions</h3>
            <div class="item"><span>Late (minutes):</span> <span><?php echo htmlspecialchars($payslip['total_late_minutes']); ?> (₱<?php echo number_format($payslip['total_late_minutes'] * $payslip['rate_per_hour'] / 60, 2); ?>)</span></div>
            <div class="item"><span>Undertime (minutes):</span> <span><?php echo htmlspecialchars($payslip['total_undertime_minutes']); ?> (₱<?php echo number_format($payslip['total_undertime_minutes'] * $payslip['rate_per_hour'] / 60, 2); ?>)</span></div>
            <div class="item"><span>Leave Hours:</span> <span><?php echo number_format($payslip['leave_hours'], 2); ?> (₱<?php echo number_format($payslip['leave_hours'] * $payslip['rate_per_hour'], 2); ?>)</span></div>
            <div class="item"><span>Advance Cash:</span> <span>₱<?php echo number_format($payslip['advance_cash'], 2); ?></span></div>
            <div class="item"><span>Other Deductions:</span> <span>₱<?php echo number_format($payslip['other_deductions'], 2); ?></span></div>
            <div class="item"><span>Total Deductions:</span> <span>₱<?php echo number_format($payslip['total_deductions'], 2); ?></span></div>
        </div>

        <div class="total">
            <div class="item"><span>Net Pay:</span> <span>₱<?php echo number_format($payslip['net_pay'], 2); ?></span></div>
        </div>

        <div class="footer">
            <p>This is a computer-generated payslip. Please keep for your records.</p>
            <p>Authorized Signature: ___________________________ Date: _______________</p>
        </div>
    </div>
</body>
</html>