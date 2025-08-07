<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "archive_threads";

$conn = new mysqli($host, $user, $pass, $db);

// nagchecheck ng connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
