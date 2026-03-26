<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "membership_db";

$conn = new mysqli("localhost", "root", "", "membership_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>