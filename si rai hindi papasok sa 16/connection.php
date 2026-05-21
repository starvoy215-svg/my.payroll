<?php
include "db.php"; 

$result = mysqli_query($connect, "SELECT * FROM users");
$data_types = array("Franz", "viel", "franz");

echo (
    "<h1>This is for data base purposes only</h1>"
);
echo "<h2>Users List</h2>";
echo "<ul>";
while($row = mysqli_fetch_assoc($result)) {
    echo "<li>" . $row['name'] . " (" . $row['email'] . ")</li>";
}
echo "</ul>";

echo ($data_types[0]);

?>