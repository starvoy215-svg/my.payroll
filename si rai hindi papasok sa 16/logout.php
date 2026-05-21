<?php
session_start();

if (isset($_SESSION['user_id'])) {
    $payroll_connect = mysqli_connect("localhost", "root", "", "payroll");
    if ($payroll_connect) {
        $today = date('Y-m-d');
        $user_id = (int)$_SESSION['user_id']; // employee id
        
        // Check if already checked out today
        $stmt_check = mysqli_prepare($payroll_connect, "SELECT id FROM attendance WHERE date = ? AND employee_id = ? AND logout IS NOT NULL ORDER BY id DESC LIMIT 1");
        mysqli_stmt_bind_param($stmt_check, "si", $today, $user_id);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);
        $already_checked_out = mysqli_num_rows($res_check) > 0;
        mysqli_stmt_close($stmt_check);
        
        if (!$already_checked_out) {
            // Insert logout if not already checked out
            $now = isset($_POST['time']) ? $_POST['time'] : date('H:i:s');
            $stmt_checkout = mysqli_prepare($payroll_connect, "SELECT id FROM attendance WHERE date = ? AND employee_id = ? AND logout IS NULL ORDER BY id DESC LIMIT 1");
            mysqli_stmt_bind_param($stmt_checkout, "si", $today, $user_id);
            mysqli_stmt_execute($stmt_checkout);
            $res_checkout = mysqli_stmt_get_result($stmt_checkout);
            if ($row = mysqli_fetch_assoc($res_checkout)) {
                $record_id = $row['id'];
                mysqli_stmt_close($stmt_checkout);
                
                $stmt_update = mysqli_prepare($payroll_connect, "UPDATE attendance SET logout = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_update, "si", $now, $record_id);
                mysqli_stmt_execute($stmt_update);
                mysqli_stmt_close($stmt_update);
            } else {
                mysqli_stmt_close($stmt_checkout);
            }
        }
        
        mysqli_close($payroll_connect);
    }
}

session_destroy();
header("Location: login.php");
exit();
