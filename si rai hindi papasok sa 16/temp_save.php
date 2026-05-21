<?php
$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "payroll";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

$week_date = '2026-04-14';

$week_timestamp = strtotime($week_date);
$day_of_week = (int)date('N', $week_timestamp);
$date_from = date('Y-m-d', strtotime('-' . ($day_of_week - 1) . ' days', $week_timestamp));
$date_to = date('Y-m-d', strtotime('+' . (7 - $day_of_week) . ' days', $week_timestamp));

$employee_query = "SELECT id, rate_per_hour FROM employees";
$employee_result = mysqli_query($sql_connect, $employee_query);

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
    $total_deductions = round($late_deduction + $undertime_deduction + $leave_hours * $rate + $advance_cash + $other_deductions, 2);
    $net_pay = round($gross_pay + $ot_pay - $total_deductions, 2);

    $check_stmt = mysqli_prepare($sql_connect, "SELECT id FROM payroll WHERE employee_id = ? AND date_from = ? AND date_to = ?");
    mysqli_stmt_bind_param($check_stmt, "iss", $employee_id, $date_from, $date_to);
    mysqli_stmt_execute($check_stmt);
    $check_res = mysqli_stmt_get_result($check_stmt);
    $existing_payroll = mysqli_fetch_assoc($check_res);
    mysqli_stmt_close($check_stmt);

    if ($existing_payroll) {
        $update_stmt = mysqli_prepare($sql_connect, "UPDATE payroll SET total_hours = ?, rate_per_hour = ?, gross_pay = ?, total_late_minutes = ?, total_undertime_minutes = ?, total_ot_hours = ?, ot_pay = ?, leave_hours = ?, advance_cash = ?, other_deductions = ?, total_deductions = ?, net_pay = ? WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "ddddddddddddi", $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay, $existing_payroll['id']);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    } else {
        $insert_stmt = mysqli_prepare($sql_connect, "INSERT INTO payroll (employee_id, date_from, date_to, total_hours, rate_per_hour, gross_pay, total_late_minutes, total_undertime_minutes, total_ot_hours, ot_pay, leave_hours, advance_cash, other_deductions, total_deductions, net_pay) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($insert_stmt, "issdddddddddddd", $employee_id, $date_from, $date_to, $total_hours, $rate, $gross_pay, $total_late_minutes, $total_undertime_minutes, $total_ot_hours, $ot_pay, $leave_hours, $advance_cash, $other_deductions, $total_deductions, $net_pay);
        mysqli_stmt_execute($insert_stmt);
        mysqli_stmt_close($insert_stmt);
    }
}

echo "Weekly payslips generated and saved to database.\n";

mysqli_close($sql_connect);
?>