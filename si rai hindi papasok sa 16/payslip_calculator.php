<?php
session_start();

// Check if user is logged in (employee or admin)
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rate_per_hour = (float)($_POST['rate_per_hour'] ?? 0);
    $total_hours = (float)($_POST['total_hours'] ?? 0);
    $ot_hours = (float)($_POST['ot_hours'] ?? 0);
    $late_minutes = (float)($_POST['late_minutes'] ?? 0);
    $undertime_minutes = (float)($_POST['undertime_minutes'] ?? 0);
    $leave_hours = (float)($_POST['leave_hours'] ?? 0);
    $advance_cash = (float)($_POST['advance_cash'] ?? 0);
    $other_deductions = (float)($_POST['other_deductions'] ?? 0);

    if ($rate_per_hour > 0 && $total_hours >= 0) {
        $rate_per_minute = $rate_per_hour / 60;
        $gross_pay = $total_hours * $rate_per_hour;
        $ot_pay = $ot_hours * $rate_per_hour * 1.25; // Assuming 1.25x for OT
        $late_deduction = $late_minutes * $rate_per_minute;
        $undertime_deduction = $undertime_minutes * $rate_per_minute;
        $leave_deduction = $leave_hours * $rate_per_hour;
        $total_deductions = $late_deduction + $undertime_deduction + $leave_deduction + $advance_cash + $other_deductions;
        $net_pay = $gross_pay + $ot_pay - $total_deductions;

        $result = [
            'gross_pay' => $gross_pay,
            'ot_pay' => $ot_pay,
            'late_deduction' => $late_deduction,
            'undertime_deduction' => $undertime_deduction,
            'leave_deduction' => $leave_deduction,
            'advance_cash' => $advance_cash,
            'other_deductions' => $other_deductions,
            'total_deductions' => $total_deductions,
            'net_pay' => $net_pay
        ];
    } else {
        $message = "Please enter valid rate per hour and total hours.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip Calculator</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .header { background: #28a745; color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 5px; margin-bottom: 20px; }
        .header a { color: white; text-decoration: none; background: #1e7e34; padding: 5px 10px; border-radius: 3px; margin-left: 10px; }
        .header a:hover { background: #155724; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .form-group { margin-bottom: 15px; display: flex; align-items: center; }
        label { width: 200px; font-weight: bold; }
        input { padding: 8px 12px; border: 1px solid #ddd; border-radius: 3px; flex: 1; }
        button { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 3px; cursor: pointer; font-size: 16px; margin-top: 20px; }
        button:hover { background: #218838; }
        .result { margin-top: 30px; padding: 20px; background: #e9ecef; border-radius: 5px; }
        .result h3 { margin-top: 0; }
        .item { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .total { font-weight: bold; font-size: 18px; border-top: 1px solid #000; padding-top: 10px; }
        .message { padding: 10px; margin: 10px 0; border-radius: 3px; background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <div><h2>Payslip Calculator</h2></div>
        <div>
            <a href="payroll.php">View Payslips</a>
            <?php if (isset($_SESSION['admin_id'])): ?>
                <a href="generate_payslips.php">Generate Payslips</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Calculate Estimated Payslip</h1>
        <p>Use this calculator to estimate your payslip, including advances and deductions.</p>

        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="post" action="payslip_calculator.php">
            <div class="form-group">
                <label for="rate_per_hour">Rate per Hour (₱):</label>
                <input type="number" step="0.01" id="rate_per_hour" name="rate_per_hour" required>
            </div>

            <div class="form-group">
                <label for="total_hours">Total Hours Worked:</label>
                <input type="number" step="0.01" id="total_hours" name="total_hours" required>
            </div>

            <div class="form-group">
                <label for="ot_hours">Overtime Hours:</label>
                <input type="number" step="0.01" id="ot_hours" name="ot_hours" value="0">
            </div>

            <div class="form-group">
                <label for="late_minutes">Late Minutes:</label>
                <input type="number" id="late_minutes" name="late_minutes" value="0">
            </div>

            <div class="form-group">
                <label for="undertime_minutes">Undertime Minutes:</label>
                <input type="number" id="undertime_minutes" name="undertime_minutes" value="0">
            </div>

            <div class="form-group">
                <label for="leave_hours">Leave Hours:</label>
                <input type="number" step="0.01" id="leave_hours" name="leave_hours" value="0">
            </div>

            <div class="form-group">
                <label for="advance_cash">Advance Cash (₱):</label>
                <input type="number" step="0.01" id="advance_cash" name="advance_cash" value="0">
            </div>

            <div class="form-group">
                <label for="other_deductions">Other Deductions (₱):</label>
                <input type="number" step="0.01" id="other_deductions" name="other_deductions" value="0">
            </div>

            <button type="submit">Calculate Payslip</button>
        </form>

        <?php if ($result): ?>
            <div class="result">
                <h3>Payslip Breakdown</h3>
                <div class="item"><span>Gross Pay:</span> <span>₱<?php echo number_format($result['gross_pay'], 2); ?></span></div>
                <div class="item"><span>Overtime Pay:</span> <span>₱<?php echo number_format($result['ot_pay'], 2); ?></span></div>
                <div class="item"><span>Late Deduction:</span> <span>₱<?php echo number_format($result['late_deduction'], 2); ?></span></div>
                <div class="item"><span>Undertime Deduction:</span> <span>₱<?php echo number_format($result['undertime_deduction'], 2); ?></span></div>
                <div class="item"><span>Leave Deduction:</span> <span>₱<?php echo number_format($result['leave_deduction'], 2); ?></span></div>
                <div class="item"><span>Advance Cash:</span> <span>₱<?php echo number_format($result['advance_cash'], 2); ?></span></div>
                <div class="item"><span>Other Deductions:</span> <span>₱<?php echo number_format($result['other_deductions'], 2); ?></span></div>
                <div class="item"><span>Total Deductions:</span> <span>₱<?php echo number_format($result['total_deductions'], 2); ?></span></div>
                <div class="total"><span>Net Pay:</span> <span>₱<?php echo number_format($result['net_pay'], 2); ?></span></div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>