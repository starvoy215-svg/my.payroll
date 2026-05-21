<?php
$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "payroll";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

// Add advance_cash column if it doesn't exist
$query = "ALTER TABLE payroll ADD COLUMN advance_cash DECIMAL(10,2) DEFAULT 0.00";
if (mysqli_query($sql_connect, $query)) {
    echo "Column advance_cash added successfully.\n";
} else {
    echo "Error adding column: " . mysqli_error($sql_connect) . "\n";
}

// Add other_deductions column if it doesn't exist
$query = "ALTER TABLE payroll ADD COLUMN other_deductions DECIMAL(10,2) DEFAULT 0.00";
if (mysqli_query($sql_connect, $query)) {
    echo "Column other_deductions added successfully.\n";
} else {
    echo "Error adding column: " . mysqli_error($sql_connect) . "\n";
}

mysqli_close($sql_connect);
?>