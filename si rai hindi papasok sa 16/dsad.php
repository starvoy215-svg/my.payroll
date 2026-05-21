<?php
$server = "localhost";
$username = "root";
$pass = "root";
$dbname = "Tg";

$u_id = $_POST['userId'];
$u_name = $_POST['userName'];
$u_pass = $_POST['userPass'];
$X = "insert into singup values
('$u_id','$user','$pass')";

?>