<?php
$servername = "localhost";
$username = "root";
$password = "";  // MySQL root password, empty if none
$dbname = "awash";
$port = 3307;    // Important: must match my.ini

$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
