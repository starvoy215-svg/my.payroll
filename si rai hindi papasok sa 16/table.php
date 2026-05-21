<?php 
include "signin.php";

$newResult = mysqli_query($sql_connect, "SELECT * FROM signup ORDER BY user_id ASC");

echo (
    "<h1> FROM SQL SHELL </h1>"
);

echo (
    "<table>" .
    "<th>" . "ID" . "</th>".
    "<th>" . "NAME" . "</th>" .
    "<th>" . "PASSWORD" . "</th>"
);

while($shell = mysqli_fetch_assoc($newResult)) {
   echo "<tr>"."<td>" .  " " . $shell['user_id'] . "</td>".
    "<td>" .  " ". $shell['user_Name'] . "</td>".
    "<td>" . " ". $shell['user_Pass'] . "</td>" . "<br>"
    . "</tr>" ;
}

mysqli_close($sql_connect);

echo "</table>";

?>

<style>
    table {
        border: 2px solid black;
        width: 300px;
        align-items: center;
        text-align: center;
        border-collapse: collapse;
    }
    th {
        border: 3px solid black;
        background-color: red;
        color: white;
    }
    tr {
        border: 3px solid black;
    }
    td {
        border: 3px solid black;
    }
</style>