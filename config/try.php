<?php
$servername = "localhost";
$dbuser_name = "root";
$db_password = "";
$db_name = "is20206_db";
$con = mysqli_connect($servername, $dbuser_name, $db_password, $db_name);
if(!$con) {
    echo "connection failed ".mysqli_connect_error();
}
else {
    echo"the connection is succssesfull";
}



?>