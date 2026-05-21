<?php
$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "payroll";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

// Insert sample employees
$employees = [
    ['name' => 'John Doe', 'position' => 'Developer', 'rate_per_hour' => 100.00, 'daily_rate' => 800.00],
    ['name' => 'Jane Smith', 'position' => 'Manager', 'rate_per_hour' => 120.00, 'daily_rate' => 960.00],
    ['name' => 'Bob Johnson', 'position' => 'Designer', 'rate_per_hour' => 90.00, 'daily_rate' => 720.00]
];

foreach ($employees as $emp) {
    $stmt = mysqli_prepare($sql_connect, "INSERT INTO employees (name, position, rate_per_hour, daily_rate) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssdd", $emp['name'], $emp['position'], $emp['rate_per_hour'], $emp['daily_rate']);
    mysqli_stmt_execute($stmt);
    $emp_id = mysqli_insert_id($sql_connect);
    mysqli_stmt_close($stmt);

    // Insert schedule for each employee (Monday to Friday, 9am-5pm)
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    foreach ($days as $day) {
        $stmt = mysqli_prepare($sql_connect, "INSERT INTO schedules (employee_id, day_of_week, start_time, end_time, scheduled_hours) VALUES (?, ?, '09:00:00', '17:00:00', 8)");
        mysqli_stmt_bind_param($stmt, "is", $emp_id, $day);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Insert attendance for one week (April 7-11, 2026 - Monday to Friday)
    $dates = ['2026-04-07', '2026-04-08', '2026-04-09', '2026-04-10', '2026-04-11'];
    foreach ($dates as $date) {
        $login = '09:00:00';
        $logout = '17:30:00'; // Some overtime
        $stmt = mysqli_prepare($sql_connect, "INSERT INTO attendance (employee_id, date, login, logout) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isss", $emp_id, $date, $login, $logout);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // For one employee (John Doe), add attendance from previous week to test exclusion
    if ($emp['name'] == 'John Doe') {
        $old_dates = ['2026-03-31', '2026-04-01', '2026-04-02', '2026-04-03', '2026-04-04', '2026-04-05', '2026-04-06'];
        foreach ($old_dates as $date) {
            $login = '09:00:00';
            $logout = '17:00:00';
            $stmt = mysqli_prepare($sql_connect, "INSERT INTO attendance (employee_id, date, login, logout) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isss", $emp_id, $date, $login, $logout);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

echo "Sample data inserted successfully.";
mysqli_close($sql_connect);
?>