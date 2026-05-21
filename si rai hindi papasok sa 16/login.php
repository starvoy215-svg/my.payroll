<?php
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: attendance.php");
    exit();
}

$message = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'] ?? '';
    
    if (empty($employee_id)) {
        $message = "Please enter your Employee ID.";
        $error = true;
    } else {
        // Check if employee exists
        $payroll_connect = mysqli_connect("localhost", "root", "", "payroll");
        if ($payroll_connect) {
            $stmt = mysqli_prepare($payroll_connect, "SELECT name FROM employees WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $employee_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && mysqli_num_rows($res) > 0) {
                $row = mysqli_fetch_assoc($res);
                $employee_name = $row['name'];
                
                // Check if already checked in today without checkout
                $today = date('Y-m-d');
                $stmt_check = mysqli_prepare($payroll_connect, "SELECT id FROM attendance WHERE date = ? AND employee_id = ? AND logout IS NULL LIMIT 1");
                mysqli_stmt_bind_param($stmt_check, "si", $today, $employee_id);
                mysqli_stmt_execute($stmt_check);
                $res_check = mysqli_stmt_get_result($stmt_check);
                $already_checked_in = mysqli_num_rows($res_check) > 0;
                mysqli_stmt_close($stmt_check);
                
                if ($already_checked_in) {
                    $message = "You have already checked in today without checking out. You can proceed to check out.";
                }
                
                if (!$error) {
                    // Set session
                    $_SESSION['user_id'] = (int)$employee_id;
                    $_SESSION['user_name'] = $employee_name;
                    
                    if (!$already_checked_in) {
                        // Perform check-in
                        $now = isset($_POST['time']) ? $_POST['time'] : date('H:i:s');
                        $stmt_checkin = mysqli_prepare($payroll_connect, "INSERT INTO attendance (date, login, employee_id) VALUES (?, ?, ?)");
                        mysqli_stmt_bind_param($stmt_checkin, "ssi", $today, $now, $employee_id);
                        if (mysqli_stmt_execute($stmt_checkin)) {
                            $message = "Checked in successfully at " . $now . " (ID: " . mysqli_insert_id($payroll_connect) . ")";
                            $error = false;
                        } else {
                            $message = "Check-in failed: " . htmlspecialchars(mysqli_error($payroll_connect));
                            $error = true;
                        }
                        mysqli_stmt_close($stmt_checkin);
                    }
                    
                    if (!$error) {
                        mysqli_stmt_close($stmt);
                        mysqli_close($payroll_connect);
                        header("Location: attendance.php");
                        exit();
                    }
                }
            } else {
                $message = "Invalid Employee ID.";
                $error = true;
            }
            mysqli_stmt_close($stmt);
            mysqli_close($payroll_connect);
        } else {
            $message = "Database connection failed.";
            $error = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
            box-sizing: border-box;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
        }
        button {
            width: 100%;
            padding: 10px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #0056b3;
        }
        .message {
            padding: 10px;
            margin: 20px 0;
            border-radius: 3px;
            text-align: center;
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
        .link-section {
            text-align: center;
            margin-top: 20px;
        }
        .link-section a {
            color: #007bff;
            text-decoration: none;
        }
        .link-section a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Employee Login</h1>
        <form method="post" action="login.php" onsubmit="setTime()">
            <label for="employee_id">Employee ID:</label>
            <input type="number" id="employee_id" name="employee_id" required>
            <input type="hidden" id="time_input" name="time">
            <button type="submit">Check In</button>
        </form>

        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
    </div>
    <script>
        function getTime() {
            var now = new Date();
            return ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2) + ':' + ('0' + now.getSeconds()).slice(-2);
        }
        function setTime() {
            document.getElementById('time_input').value = getTime();
        }
    </script>
</body>
</html>
