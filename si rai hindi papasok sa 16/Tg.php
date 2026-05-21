<?php
$server = "localhost";
$username = "root";
$pass = "";
$dbname = "Tg";

$u_id = $_POST['userId'];
$u_name = $_POST['userName'];
$u_pass = $_POST['userPass'];
$X = "INSERT INTO signup (user_id, user_Name, user_Pass) VALUES ('$u_id', '$u_name', '$u_pass')";

$con = mysqli_connect($server, $username, $pass, $dbname);

if ($con) {
    if (mysqli_query($con, $X)) {
        echo "Data inserted successfully";
    } else {
        echo "Error: " . mysqli_error($con);
    }
    mysqli_close($con);
} else {
    echo "Connection failed";
}
?>