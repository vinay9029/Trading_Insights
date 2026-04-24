<?php
session_start();

if (isset($_SESSION['user'])) {
    header("C:\\xampp\\htdocs\\trading_app\\auth\\auth_check.php");
} else {
    header("C:\\xampp\\htdocs\\trading_app\\auth\\login.php");
}
?>