<?php
$host = "localhost";
$user = "root";
$password = "9Bcts_2015";
$database = "invoice_system";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>