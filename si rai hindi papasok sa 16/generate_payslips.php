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

$message = '';
$error = false;
$weekly_details = [];
$date_from = '';
$date_to = '';

// Only allow admins to generate payslips
if (!isset($_SESSION['admin_id'])) {
    header("Location: payroll.php");
    exit();
}

// Calculate payroll for a specific employee and date range or generate weekly payslips
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'calculate';

    if ($action === 'weekly') {
        $week_date = $_POST['week_date'] ?? '';

        if (empty($week_date)) {
            $message = "Please select a date within the week to generate payslips.";
            $error = true;
        } else {
            $week_timestamp = strtotime($week_date);
            if ($week_timestamp === false) {
                $message = "Invalid date selected for the week.";
                $error = true;
            } else {
                $day_of_week = (int)date('N', $week_timestamp);
                $date_from = date('Y-m-d', strtotime('-' . ($day_of_week - 1) . ' days', $week_timestamp));
                $date_to = date('Y-m-d', strtotime('+' . (7 - $day_of_week) . ' days', $week_timestamp));

                $generated = 0;
                $updated = 0;
                $errors = [];
                $weekly_details = [];

                $employee_query = "SELECT id, rate_per_hour FROM employees";
                $employee_result = mysqli_query($sql_connect, $employee_query);

                if (!$employee_result) {
                    $message = "Unable to load employees: " . htmlspecialchars(mysqli_error($sql_connect));
                    $error = true;
                } else {
                    while ($employee = mysqli_fetch_assoc($employee_result)) {
                        $employee_id = (int)$employee['id'];
                        $rate = (float)$employee['rate_per_hour'];
                        $rate_per_minute = $rate / 60;

                        $schedule_map = [];
                        $stmt = mysqli_prepare($sql_connect, "SELECT day_of_week, start_time, end_time FROM schedules WHERE employee_id = ?");
                        mysqli_stmt_bind_param($stmt, "i", $employee_id);
                        mysqli_stmt_execute($stmt);
                        $schedule_res = mysqli_stmt_get_result($stmt);
                        while ($row = mysqli_fetch_assoc($schedule_res)) {
                            $schedule_map[$row['day_of_week']] = $row;
                        }
                        mysqli_stmt_close($stmt);

                        $stmt = mysqli_prepare($sql_connect, "SELECT date, login, logout FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ? ORDER BY date ASC");
                        mysqli_stmt_bind_param($stmt, "iss", $employee_id, $date_from, $date_to);
                        mysqli_stmt_execute($stmt);
                        $attendance_res = mysqli_stmt_get_result($stmt);

                        $total_seconds = 0;
                        $total_late_minutes = 0;
                        $total_undertime_minutes = 0;
                        $total_ot_minutes = 0;

                        while ($record = mysqli_fetch_assoc($attendance_res)) {
                            $login = $record['login'];
                            $logout = $record['logout'] ?: $record['login'];
                            $date = $record['date'];
                            $session_seconds = max(0, strtotime($logout) - strtotime($login));
                            $total_seconds += $session_seconds;

                            $day_name = date('l', strtotime($date));
                            if (isset($schedule_map[$day_name])) {
                                $schedule = $schedule_map[$day_name];
                                $scheduled_start = strtotime($schedule['start_time']);
                                $scheduled_end = strtotime($schedule['end_time']);
                                $actual_login = strtotime($login);
                                $actual_logout = strtotime($logout);

                                if ($actual_login > $scheduled_start) {
                                    $total_late_minutes += round(($actual_login - $scheduled_start) / 60);
                                }
                                if ($actual_logout < $scheduled_end) {
                                    $total_undertime_minutes += round(($scheduled_end - $actual_logout) / 60);
                                }
                                if ($actual_logout > $scheduled_end) {
                                    $total_ot_minutes += round(($actual_logout - $scheduled_end) / 60);
                                }
                            }
                        }
                        mysqli_stmt_close($stmt);

                        $total_hours = round($total_seconds / 3600, 2);
                        $total_ot_hours = round($total_ot_minutes / 60, 2);
                        $late_deduction = $total_late_minutes * $rate_per_minute;
                        $undertime_deduction = $total_undertime_minutes * $rate_per_minute;
                        $leave_hours = 0;
                        $advance_cash = 0.00;
                        $other_deductions = 0.00;
                        $ot_pay = round($total_ot_hours * $rate * 1.25, 2);
                        $gross_pay = round($total_hours * $rate, 2);
                        $total_deductions = round($late_deduction + $undertime_deduction + $leave_deduction + $advance_cash + $other_deductions, 2);
                        $net_pay = round($gross_pay + $ot_pay - $total_deductions, 2);

                        $weekly_details[] = [
                            'employee_id' => $employee_id,
                            'total_hours' => $total_hours,
                            'total_ot_hours' => $total_ot_hours,
                            'gross_pay' => $gross_pay,
                            'late_minutes' => $total_late_minutes,
                            'undertime_minutes' => $total_undertime_minutes,
                            'ot_pay' => $ot_pay,
                            'advance_cash' => $advance_cash,
                            'other_deductions' => $other_deductions,
                            'total_deductions' => $total_deductions,
                            'net_pay' => $net_pay,
                            'employee_name' => '',
                        ];

                        $check_stmt = mysqli_prepare($sql_connect, "SELECT id FROM payroll WHERE employee_id = ? AND date_from = ? AND date_to = ?");
                        mysqli_stmt_bind_param($check_stmt, "iss", $employee_id, $date_from, $date_to);
                        mysqli_stmt_execute($check_stmt);
                        $check_res = mysqli_stmt_get_result($check_stmt);
                        $existing_payroll = mysqli_fetch_assoc($check_res);
                        mysqli_stmt_close($check_stmt);

                        if ($existing_payroll) {
                            $update_stmt = mysqli_prepare($sql_connect, "UPDATE payroll SET total_hours = ?, rate_per_hour = ?, gross_pay = ?, total_late_minutes = ?, total_undertime_minutes = ?, total_ot_hours = ?, ot_pay = ?, leave_hours = ?, advance_cash = ?, other_deductions = ?, total_deductions = ?, net_pay = ? WHERE id = ?");
                            mysqli_stmt_bind_param($update_stmt, "ddddddddddddi", $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay, $existing_payroll['id']);
                            if (mysqli_stmt_execute($update_stmt)) {
                                $updated++;
                            } else {
                                $errors[] = "Unable to update payroll for employee ID {$employee_id}: " . htmlspecialchars(mysqli_error($sql_connect));
                            }
                            mysqli_stmt_close($update_stmt);
                        } else {
                            $insert_stmt = mysqli_prepare($sql_connect, "INSERT INTO payroll (employee_id, date_from, date_to, total_hours, rate_per_hour, gross_pay, total_late_minutes, total_undertime_minutes, total_ot_hours, ot_pay, leave_hours, advance_cash, other_deductions, total_deductions, net_pay) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            mysqli_stmt_bind_param($insert_stmt, "issdddddddddddd", $employee_id, $date_from, $date_to, $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay);
                            if (mysqli_stmt_execute($insert_stmt)) {
                                $generated++;
                            } else {
                                $errors[] = "Unable to insert payroll for employee ID {$employee_id}: " . htmlspecialchars(mysqli_error($sql_connect));
                            }
                            mysqli_stmt_close($insert_stmt);
                        }
                    }

                    // Fill employee names for weekly summary if there are no errors yet
                    if (!empty($weekly_details)) {
                        foreach ($weekly_details as &$detail) {
                            $stmt = mysqli_prepare($sql_connect, "SELECT name FROM employees WHERE id = ?");
                            mysqli_stmt_bind_param($stmt, "i", $detail['employee_id']);
                            mysqli_stmt_execute($stmt);
                            $name_res = mysqli_stmt_get_result($stmt);
                            $name_row = mysqli_fetch_assoc($name_res);
                            $detail['employee_name'] = $name_row['name'] ?? 'Unknown';
                            mysqli_stmt_close($stmt);
                        }
                        unset($detail);
                    }

                    if (count($errors) > 0) {
                        $message = implode(' ', $errors);
                        $error = true;
                    } else {
                        $message = "Weekly payslips generated for {$generated} employees and updated {$updated} existing payroll records for the period {$date_from} to {$date_to}.";
                        $error = false;
                    }
                }
            }
        }
    } elseif ($action === 'weekly_employee') {
        $employee_id = $_POST['employee_id'] ?? '';
        $week_date = $_POST['week_date'] ?? '';

        if (empty($employee_id) || empty($week_date)) {
            $message = "Please select an employee and a week date.";
            $error = true;
        } else {
            $week_timestamp = strtotime($week_date);
            if ($week_timestamp === false) {
                $message = "Invalid week date selected.";
                $error = true;
            } else {
                $day_of_week = (int)date('N', $week_timestamp);
                $date_from = date('Y-m-d', strtotime('-' . ($day_of_week - 1) . ' days', $week_timestamp));
                $date_to = date('Y-m-d', strtotime('+' . (7 - $day_of_week) . ' days', $week_timestamp));

                $stmt = mysqli_prepare($sql_connect, "SELECT rate_per_hour, daily_rate FROM employees WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $employee_id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $emp = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);

                if (!$emp) {
                    $message = "Selected employee was not found.";
                    $error = true;
                } else {
                    $rate = (float)$emp['rate_per_hour'];
                    $rate_per_minute = $rate / 60;

                    $schedule_map = [];
                    $stmt = mysqli_prepare($sql_connect, "SELECT day_of_week, start_time, end_time FROM schedules WHERE employee_id = ?");
                    mysqli_stmt_bind_param($stmt, "i", $employee_id);
                    mysqli_stmt_execute($stmt);
                    $schedule_res = mysqli_stmt_get_result($stmt);
                    while ($row = mysqli_fetch_assoc($schedule_res)) {
                        $schedule_map[$row['day_of_week']] = $row;
                    }
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare($sql_connect, "SELECT date, login, logout FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ? ORDER BY date ASC");
                    mysqli_stmt_bind_param($stmt, "iss", $employee_id, $date_from, $date_to);
                    mysqli_stmt_execute($stmt);
                    $attendance_res = mysqli_stmt_get_result($stmt);

                    $total_seconds = 0;
                    $total_late_minutes = 0;
                    $total_undertime_minutes = 0;
                    $total_ot_minutes = 0;

                    while ($record = mysqli_fetch_assoc($attendance_res)) {
                        $login = $record['login'];
                        $logout = $record['logout'] ?: $record['login'];
                        $date = $record['date'];
                        $session_seconds = max(0, strtotime($logout) - strtotime($login));
                        $total_seconds += $session_seconds;

                        $day_name = date('l', strtotime($date));
                        if (isset($schedule_map[$day_name])) {
                            $schedule = $schedule_map[$day_name];
                            $scheduled_start = strtotime($schedule['start_time']);
                            $scheduled_end = strtotime($schedule['end_time']);
                            $actual_login = strtotime($login);
                            $actual_logout = strtotime($logout);

                            if ($actual_login > $scheduled_start) {
                                $total_late_minutes += round(($actual_login - $scheduled_start) / 60);
                            }
                            if ($actual_logout < $scheduled_end) {
                                $total_undertime_minutes += round(($scheduled_end - $actual_logout) / 60);
                            }
                            if ($actual_logout > $scheduled_end) {
                                $total_ot_minutes += round(($actual_logout - $scheduled_end) / 60);
                            }
                        }
                    }
                    mysqli_stmt_close($stmt);

                    $total_hours = round($total_seconds / 3600, 2);
                    $total_ot_hours = round($total_ot_minutes / 60, 2);
                    $late_deduction = $total_late_minutes * $rate_per_minute;
                    $undertime_deduction = $total_undertime_minutes * $rate_per_minute;
                    $leave_hours = 0;
                    $advance_cash = 0.00;
                    $other_deductions = 0.00;
                    $ot_pay = round($total_ot_hours * $rate * 1.25, 2);
                    $gross_pay = round($total_hours * $rate, 2);
                    $total_deductions = round($late_deduction + $undertime_deduction + $leave_hours * $rate + $advance_cash + $other_deductions, 2);
                    $net_pay = round($gross_pay + $ot_pay - $total_deductions, 2);

                    $weekly_details[] = [
                        'employee_id' => $employee_id,
                        'employee_name' => $emp['name'],
                        'total_hours' => $total_hours,
                        'total_ot_hours' => $total_ot_hours,
                        'gross_pay' => $gross_pay,
                        'late_minutes' => $total_late_minutes,
                        'undertime_minutes' => $total_undertime_minutes,
                        'ot_pay' => $ot_pay,
                        'advance_cash' => $advance_cash,
                        'other_deductions' => $other_deductions,
                        'total_deductions' => $total_deductions,
                        'net_pay' => $net_pay,
                    ];

                    $check_stmt = mysqli_prepare($sql_connect, "SELECT id FROM payroll WHERE employee_id = ? AND date_from = ? AND date_to = ?");
                    mysqli_stmt_bind_param($check_stmt, "iss", $employee_id, $date_from, $date_to);
                    mysqli_stmt_execute($check_stmt);
                    $check_res = mysqli_stmt_get_result($check_stmt);
                    $existing_payroll = mysqli_fetch_assoc($check_res);
                    mysqli_stmt_close($check_stmt);

                    if ($existing_payroll) {
                        $update_stmt = mysqli_prepare($sql_connect, "UPDATE payroll SET total_hours = ?, rate_per_hour = ?, gross_pay = ?, total_late_minutes = ?, total_undertime_minutes = ?, total_ot_hours = ?, ot_pay = ?, leave_hours = ?, advance_cash = ?, other_deductions = ?, total_deductions = ?, net_pay = ? WHERE id = ?");
                        mysqli_stmt_bind_param($update_stmt, "ddddddddddddi", $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay, $existing_payroll['id']);
                        if (mysqli_stmt_execute($update_stmt)) {
                            $message = "Weekly payslip updated for selected employee from {$date_from} to {$date_to}.";
                            $error = false;
                        } else {
                            $message = "Unable to update payroll: " . htmlspecialchars(mysqli_error($sql_connect));
                            $error = true;
                        }
                        mysqli_stmt_close($update_stmt);
                    } else {
                        $insert_stmt = mysqli_prepare($sql_connect, "INSERT INTO payroll (employee_id, date_from, date_to, total_hours, rate_per_hour, gross_pay, total_late_minutes, total_undertime_minutes, total_ot_hours, ot_pay, leave_hours, advance_cash, other_deductions, total_deductions, net_pay) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($insert_stmt, "issdddddddddddd", $employee_id, $date_from, $date_to, $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay);
                        if (mysqli_stmt_execute($insert_stmt)) {
                            $message = "Weekly payslip generated for selected employee from {$date_from} to {$date_to}.";
                            $error = false;
                        } else {
                            $message = "Unable to insert payroll: " . htmlspecialchars(mysqli_error($sql_connect));
                            $error = true;
                        }
                        mysqli_stmt_close($insert_stmt);
                    }
                }
            }
        }
    } else {
        $employee_id = $_POST['employee_id'] ?? '';
        $date_from = $_POST['date_from'] ?? '';
        $date_to = $_POST['date_to'] ?? '';
        $leave_hours = (float)($_POST['leave_hours'] ?? 0);
        $advance_cash = (float)($_POST['advance_cash'] ?? 0);
        $other_deductions = (float)($_POST['other_deductions'] ?? 0);

        if ($employee_id && $date_from && $date_to) {
            if ($date_from > $date_to) {
                $message = "The start date cannot be after the end date.";
                $error = true;
            } else {
                // Get employee details and pay rates
                $stmt = mysqli_prepare($sql_connect, "SELECT rate_per_hour, daily_rate FROM employees WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "i", $employee_id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $emp = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);

                if (!$emp) {
                    $message = "Selected employee was not found.";
                    $error = true;
                } else {
                    $rate = (float)$emp['rate_per_hour'];
                    $daily_rate = (float)$emp['daily_rate'];
                    $rate_per_minute = $rate / 60;

                    // Load schedule rules for this employee
                    $schedule_map = [];
                    $stmt = mysqli_prepare($sql_connect, "SELECT day_of_week, start_time, end_time FROM schedules WHERE employee_id = ?");
                    mysqli_stmt_bind_param($stmt, "i", $employee_id);
                    mysqli_stmt_execute($stmt);
                    $schedule_res = mysqli_stmt_get_result($stmt);
                    while ($row = mysqli_fetch_assoc($schedule_res)) {
                        $schedule_map[$row['day_of_week']] = $row;
                    }
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare($sql_connect, "SELECT date, login, logout FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ? ORDER BY date ASC");
                    mysqli_stmt_bind_param($stmt, "iss", $employee_id, $date_from, $date_to);
                    mysqli_stmt_execute($stmt);
                    $res = mysqli_stmt_get_result($stmt);

                    $total_seconds = 0;
                    $total_late_minutes = 0;
                    $total_undertime_minutes = 0;
                    $total_ot_minutes = 0;
                    $total_sessions = 0;

                    while ($record = mysqli_fetch_assoc($res)) {
                        $login = $record['login'];
                        $logout = $record['logout'] ?: $record['login'];
                        $date = $record['date'];
                        $session_seconds = max(0, strtotime($logout) - strtotime($login));
                        $total_seconds += $session_seconds;
                        $total_sessions++;

                        $day_name = date('l', strtotime($date));
                        if (isset($schedule_map[$day_name])) {
                            $schedule = $schedule_map[$day_name];
                            $scheduled_start = strtotime($schedule['start_time']);
                            $scheduled_end = strtotime($schedule['end_time']);
                            $actual_login = strtotime($login);
                            $actual_logout = strtotime($logout);

                            if ($actual_login > $scheduled_start) {
                                $total_late_minutes += round(($actual_login - $scheduled_start) / 60);
                            }
                            if ($actual_logout < $scheduled_end) {
                                $total_undertime_minutes += round(($scheduled_end - $actual_logout) / 60);
                            }
                            if ($actual_logout > $scheduled_end) {
                                $total_ot_minutes += round(($actual_logout - $scheduled_end) / 60);
                            }
                        }
                    }
                    mysqli_stmt_close($stmt);

                    $total_hours = round($total_seconds / 3600, 2);
                    $total_ot_hours = round($total_ot_minutes / 60, 2);
                    $late_deduction = $total_late_minutes * $rate_per_minute;
                    $undertime_deduction = $total_undertime_minutes * $rate_per_minute;
                    $leave_deduction = $leave_hours * $rate;
                    $ot_pay = round($total_ot_hours * $rate * 1.25, 2);
                    $gross_pay = round($total_hours * $rate, 2);
                    $total_deductions = round($late_deduction + $undertime_deduction + $leave_deduction + $advance_cash + $other_deductions, 2);
                    $net_pay = round($gross_pay + $ot_pay - $total_deductions, 2);

                    $stmt = mysqli_prepare($sql_connect, "INSERT INTO payroll (employee_id, date_from, date_to, total_hours, rate_per_hour, gross_pay, total_late_minutes, total_undertime_minutes, total_ot_hours, ot_pay, leave_hours, advance_cash, other_deductions, total_deductions, net_pay) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "issdddddddddddd", $employee_id, $date_from, $date_to, $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay);
                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Payroll calculated successfully! Gross Pay: ₱" . number_format($gross_pay, 2) . ", OT Pay: ₱" . number_format($ot_pay, 2) . ", Net Pay: ₱" . number_format($net_pay, 2);
                        $error = false;
                    } else {
                        $message = "Error: " . htmlspecialchars(mysqli_error($sql_connect));
                        $error = true;
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// Fetch employees for dropdown
$emp_query = "SELECT id, name FROM employees ORDER BY name";
$emp_result = mysqli_query($sql_connect, $emp_query);

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Payslips</title>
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
            max-width: 800px;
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
        .weekly-summary {
            margin-top: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }
        th {
            background: #28a745;
            color: white;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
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
    </style>
</head>
<body>
    <div class="header">
        <div><h2>Generate Payslips</h2></div>
        <div>
            <a href="attendance.php">Attendance</a>
            <a href="employees.php">Employees</a>
            <a href="payroll.php">View Payslips</a>
            <a href="payslip_calculator.php">Calculator</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Generate Payslips</h1>

        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="generate_payslips.php">
            <h2>Generate Weekly Payslips for All Employees</h2>
            <input type="hidden" name="action" value="weekly">
            <div class="form-group">
                <label for="week_date">Week Date:</label>
                <input type="date" id="week_date" name="week_date" value="<?php echo date('Y-m-d'); ?>" required>
                <small>Choose any date in the week to generate payslips for Monday–Sunday.</small>
            </div>
            <button type="submit">Generate Weekly Payslips</button>
        </form>

        <form method="post" action="generate_payslips.php">
            <h2>Generate Weekly Payslip for One Employee</h2>
            <input type="hidden" name="action" value="weekly_employee">
            <div class="form-group">
                <label for="employee_id_week">Employee:</label>
                <select id="employee_id_week" name="employee_id" required>
                    <option value="">-- Select Employee --</option>
                    <?php
                    mysqli_data_seek($emp_result, 0);
                    while ($emp = mysqli_fetch_assoc($emp_result)):
                    ?>
                        <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="week_date_employee">Week Date:</label>
                <input type="date" id="week_date_employee" name="week_date" value="<?php echo date('Y-m-d'); ?>" required>
                <small>Choose any date in the week to generate the weekly payslip.</small>
            </div>
            <button type="submit">Generate Employee Weekly Payslip</button>
        </form>

        <?php if (!empty($weekly_details)): ?>
            <div class="weekly-summary">
                <h2>Weekly Computation Summary (<?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?>)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Total Hours</th>
                            <th>OT Hours</th>
                            <th>Gross Pay</th>
                            <th>Late Min</th>
                            <th>Undertime Min</th>
                            <th>OT Pay</th>
                            <th>Advance Cash</th>
                            <th>Other Deductions</th>
                            <th>Total Deductions</th>
                            <th>Net Pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($weekly_details as $detail): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($detail['employee_name']); ?></td>
                                <td><?php echo number_format($detail['total_hours'], 2); ?></td>
                                <td><?php echo number_format($detail['total_ot_hours'], 2); ?></td>
                                <td>₱<?php echo number_format($detail['gross_pay'], 2); ?></td>
                                <td><?php echo htmlspecialchars($detail['late_minutes']); ?></td>
                                <td><?php echo htmlspecialchars($detail['undertime_minutes']); ?></td>
                                <td>₱<?php echo number_format($detail['ot_pay'], 2); ?></td>
                                <td>₱<?php echo number_format($detail['advance_cash'], 2); ?></td>
                                <td>₱<?php echo number_format($detail['other_deductions'], 2); ?></td>
                                <td>₱<?php echo number_format($detail['total_deductions'], 2); ?></td>
                                <td>₱<?php echo number_format($detail['net_pay'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <form method="post" action="generate_payslips.php">
            <h2>Calculate Payroll for One Employee</h2>
            <input type="hidden" name="action" value="calculate">
            <div class="form-group">
                <label for="employee_id">Employee:</label>
                <select id="employee_id" name="employee_id" required>
                    <option value="">-- Select Employee --</option>
                    <?php
                    mysqli_data_seek($emp_result, 0);
                    while ($emp = mysqli_fetch_assoc($emp_result)):
                    ?>
                        <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_from">Date From:</label>
                <input type="date" id="date_from" name="date_from" required>
            </div>

            <div class="form-group">
                <label for="date_to">Date To:</label>
                <input type="date" id="date_to" name="date_to" required>
            </div>

            <div class="form-group">
                <label for="leave_hours">Leave Hours:</label>
                <input type="number" step="0.25" id="leave_hours" name="leave_hours" value="0">
            </div>

            <div class="form-group">
                <label for="advance_cash">Advance Cash (₱):</label>
                <input type="number" step="0.01" id="advance_cash" name="advance_cash" value="0">
            </div>

            <div class="form-group">
                <label for="other_deductions">Other Deductions (₱):</label>
                <input type="number" step="0.01" id="other_deductions" name="other_deductions" value="0">
            </div>

            <button type="submit">Calculate Payroll</button>
        </form>
    </div>
</body>
</html>