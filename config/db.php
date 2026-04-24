<?php
$conn = new mysqli("localhost", "root", "", "trading_app");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>