<?php
// config.php - Database connection (MySQL)
$host = "localhost";
$username = "root";
$password = "";
$dbname = "ride_rocket_db";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
  die("❌ Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>