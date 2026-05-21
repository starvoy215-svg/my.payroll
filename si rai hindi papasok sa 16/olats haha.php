<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "Tg";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get data from HTML
$name = $_POST['username'];

// Insert data into database
$sql = "INSERT INTO group_table (username) VALUES ('$name')";

if (mysqli_query($conn, $sql)) {
    echo "Data saved successfully!";
} else {
    echo "Error: " . mysqli_error($conn);
}

mysqli_close($conn);
?>
