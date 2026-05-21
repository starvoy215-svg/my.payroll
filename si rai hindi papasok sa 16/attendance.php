<?php
session_start();

if (!isset($_SESSION['user_id'])) {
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
$today_records = [];
$today = date('Y-m-d');
$employee_id = (int)$_SESSION['user_id'];


$query = "SELECT id, date, login, logout FROM attendance WHERE date = ? AND employee_id = ? ORDER BY id ASC";
$stmt = mysqli_prepare($sql_connect, $query);
mysqli_stmt_bind_param($stmt, "si", $today, $employee_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $today_records[] = $row;
    }
}
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'checkin') {
        
        $has_open_session = false;
        foreach ($today_records as $record) {
            if (!$record['logout']) {
                $has_open_session = true;
                break;
            }
        }
        if ($has_open_session) {
            $message = "You have already checked in today without checking out.";
            $error = true;
        } else {
            
            $now = isset($_POST['time']) ? $_POST['time'] : date('H:i:s');
            $stmt = mysqli_prepare($sql_connect, "INSERT INTO attendance (date, login, employee_id) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssi", $today, $now, $employee_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Checked in successfully at " . $now . " (ID: " . mysqli_insert_id($sql_connect) . ")";
                $error = false;
        
                $today_records = [];
                $stmt2 = mysqli_prepare($sql_connect, $query);
                mysqli_stmt_bind_param($stmt2, "si", $today, $employee_id);
                mysqli_stmt_execute($stmt2);
                $res2 = mysqli_stmt_get_result($stmt2);
                if ($res2 && mysqli_num_rows($res2) > 0) {
                    while ($row = mysqli_fetch_assoc($res2)) {
                        $today_records[] = $row;
                    }
                }
                mysqli_stmt_close($stmt2);
            } else {
                $message = "Check-in failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action === 'checkout') {
        
        $now = isset($_POST['time']) ? $_POST['time'] : date('H:i:s');
        $stmt = mysqli_prepare($sql_connect, "SELECT id FROM attendance WHERE date = ? AND employee_id = ? AND logout IS NULL ORDER BY id DESC LIMIT 1");
        mysqli_stmt_bind_param($stmt, "si", $today, $employee_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $record_id = $row['id'];
            mysqli_stmt_close($stmt);
            
            $stmt = mysqli_prepare($sql_connect, "UPDATE attendance SET logout = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $now, $record_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Checked out successfully at " . $now;
                $error = false;
                
                $today_records = [];
                $stmt2 = mysqli_prepare($sql_connect, $query);
                mysqli_stmt_bind_param($stmt2, "si", $today, $employee_id);
                mysqli_stmt_execute($stmt2);
                $res2 = mysqli_stmt_get_result($stmt2);
                if ($res2 && mysqli_num_rows($res2) > 0) {
                    while ($row = mysqli_fetch_assoc($res2)) {
                        $today_records[] = $row;
                    }
                }
                mysqli_stmt_close($stmt2);
            } else {
                $message = "Check-out failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = "No active check-in found to check out from.";
            $error = true;
            mysqli_stmt_close($stmt);
        }
    }
}

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .header {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header .user-info {
            font-weight: bold;
        }
        .header a {
            color: white;
            text-decoration: none;
            background: #0056b3;
            padding: 5px 10px;
            border-radius: 3px;
        }
        .header a:hover {
            background: #004085;
        }
        .nav-links {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .logout-button {
            background: none;
            border: none;
            color: white;
            text-decoration: underline;
            cursor: pointer;
            padding: 5px 10px;
            font-size: 14px;
        }
        .logout-button:hover {
            color: #e2e6ea;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
        }
        h1, h2 {
            color: #333;
        }
        form {
            margin-bottom: 20px;
        }
        input, button {
            padding: 8px 12px;
            margin: 5px 0;
            font-size: 14px;
        }
        input[type="text"], input[type="date"], input[type="time"] {
            width: 100%;
            max-width: 300px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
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
            padding: 10px;
            text-align: left;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        a {
            color: #007bff;
            text-decoration: none;
            cursor: pointer;
        }
        a:hover {
            text-decoration: underline;
        }
        .attendance-info {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .attendance-info p {
            margin: 10px 0;
            font-size: 16px;
        }
        .btn {
            padding: 10px 20px;
            font-size: 16px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            margin-top: 10px;
        }
        .checkin-btn {
            background: #28a745;
            color: white;
        }
        .checkin-btn:hover {
            background: #218838;
        }
        .checkout-btn {
            background: #dc3545;
            color: white;
        }
        .checkout-btn:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="user-info">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?> (ID: <?php echo htmlspecialchars($_SESSION['user_id']); ?>)</div>
        <div class="nav-links">
            <a href="employees.php">Employees</a>
            <a href="payroll.php">Payroll</a>
            <form method="post" action="logout.php" style="display: inline;" onsubmit="setTime(this)">
                <input type="hidden" class="time_input" name="time">
                <button type="submit" class="logout-button">Logout</button>
            </form>
        </div>
    </div>
    <div class="container">
        <h1>Today's Attendance</h1>

        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="attendance-info">
            <p><strong>Date:</strong> <?php echo $today; ?></p>
            
            <div class="actions">
                <form method="post" action="attendance.php" style="display: inline;" onsubmit="setTime(this)">
                    <input type="hidden" name="action" value="checkin">
                    <input type="hidden" class="time_input" name="time">
                    <button type="submit" class="btn checkin-btn">Check In</button>
                </form>
                <form method="post" action="attendance.php" style="display: inline;" onsubmit="setTime(this)">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" class="time_input" name="time">
                    <button type="submit" class="btn checkout-btn">Check Out</button>
                </form>
            </div>
            
            <?php if (!empty($today_records)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Check In Time</th>
                            <th>Check Out Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_records as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['login']); ?></td>
                                <td><?php echo htmlspecialchars($record['logout'] ?: 'Not checked out'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <script>
        function getTime() {
            var now = new Date();
            return ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2) + ':' + ('0' + now.getSeconds()).slice(-2);
        }
        function setTime(form) {
            var inputs = form.querySelectorAll('.time_input');
            for (var i = 0; i < inputs.length; i++) {
                inputs[i].value = getTime();
            }
        }
    </script>
</body>
</html>