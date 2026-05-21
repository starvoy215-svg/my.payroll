<?php
session_start();

// Check if user is logged in (employee or admin)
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

// Fetch payroll records
if (isset($_SESSION['admin_id'])) {
    // Admin sees all
    $payroll_query = "
        SELECT p.id, e.name, e.position, p.date_from, p.date_to, p.total_hours, p.rate_per_hour, p.gross_pay,
               p.total_late_minutes, p.total_undertime_minutes, p.total_ot_hours, p.ot_pay, p.leave_hours, p.advance_cash, p.other_deductions, p.total_deductions, p.net_pay
        FROM payroll p
        JOIN employees e ON p.employee_id = e.id
        ORDER BY p.id DESC
    ";
    $payroll_result = mysqli_query($sql_connect, $payroll_query);
} else {
    // Employee sees only their own
    $employee_id = $_SESSION['user_id'];
    $payroll_query = "
        SELECT p.id, e.name, e.position, p.date_from, p.date_to, p.total_hours, p.rate_per_hour, p.gross_pay,
               p.total_late_minutes, p.total_undertime_minutes, p.total_ot_hours, p.ot_pay, p.leave_hours, p.advance_cash, p.other_deductions, p.total_deductions, p.net_pay
        FROM payroll p
        JOIN employees e ON p.employee_id = e.id
        WHERE p.employee_id = ?
        ORDER BY p.id DESC
    ";
    $stmt = mysqli_prepare($sql_connect, $payroll_query);
    mysqli_stmt_bind_param($stmt, "i", $employee_id);
    mysqli_stmt_execute($stmt);
    $payroll_result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
}

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Payslips</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .header {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header a {
            color: white;
            text-decoration: none;
            background: #1e7e34;
            padding: 5px 10px;
            border-radius: 3px;
            margin-left: 10px;
        }
        .header a:hover {
            background: #155724;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
        }
        h1 {
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: inline-block;
            width: 150px;
            font-weight: bold;
        }
        input, select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
        }
        button {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        button:hover {
            background: #218838;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 3px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background: #28a745;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        tr:hover {
            background: #f0f0f0;
        }
    </style>
    <script>
        function printPayslip(id) {
            window.open('print_payslip.php?id=' + id, '_blank');
        }
        function editPayslip(id) {
            window.location.href = 'edit_payslip.php?id=' + id;
        }
    </script>
</head>
<body>
    <div class="header">
        <div><h2>View Payslips</h2></div>
        <div>
            <a href="attendance.php">Attendance</a>
            <a href="employees.php">Employees</a>
            <a href="payslip_calculator.php">Calculator</a>
            <?php if (isset($_SESSION['admin_id'])): ?>
                <a href="generate_payslips.php">Generate Payslips</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Payslip Records</h1>

        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Position</th>
                    <th>Period From</th>
                    <th>Period To</th>
                    <th>Total Hours</th>
                    <th>Rate/Hour (₱)</th>
                    <th>Gross Pay (₱)</th>
                    <th>Late (min)</th>
                    <th>Undertime (min)</th>
                    <th>OT Hours</th>
                    <th>OT Pay (₱)</th>
                    <th>Leave Hours</th>
                    <th>Advance Cash (₱)</th>
                    <th>Other Deductions (₱)</th>
                    <th>Total Deductions (₱)</th>
                    <th>Net Pay (₱)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($payroll_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['position']); ?></td>
                        <td><?php echo htmlspecialchars($row['date_from']); ?></td>
                        <td><?php echo htmlspecialchars($row['date_to']); ?></td>
                        <td><?php echo number_format($row['total_hours'], 2); ?></td>
                        <td><?php echo number_format($row['rate_per_hour'], 2); ?></td>
                        <td><strong><?php echo number_format($row['gross_pay'], 2); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['total_late_minutes']); ?></td>
                        <td><?php echo htmlspecialchars($row['total_undertime_minutes']); ?></td>
                        <td><?php echo number_format($row['total_ot_hours'], 2); ?></td>
                        <td><?php echo number_format($row['ot_pay'], 2); ?></td>
                        <td><?php echo number_format($row['leave_hours'], 2); ?></td>
                        <td><?php echo number_format($row['advance_cash'], 2); ?></td>
                        <td><?php echo number_format($row['other_deductions'], 2); ?></td>
                        <td><?php echo number_format($row['total_deductions'], 2); ?></td>
                        <td><strong><?php echo number_format($row['net_pay'], 2); ?></strong></td>
                        <td>
                            <button onclick="printPayslip(<?php echo $row['id']; ?>)">Print Receipt</button>
                            <?php if (isset($_SESSION['admin_id'])): ?>
                                <button onclick="editPayslip(<?php echo $row['id']; ?>)">Edit</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
