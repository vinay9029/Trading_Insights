<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");

$user_id = $_SESSION['user'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: indian_dashboard.php');
    exit();
}

$trade_id = isset($_POST['trade_id']) ? intval($_POST['trade_id']) : 0;

if ($trade_id <= 0) {
    header('Location: indian_dashboard.php');
    exit();
}

$stmt = $conn->prepare("SELECT user_id, market_type FROM trades WHERE id = ?");
$stmt->bind_param("i", $trade_id);
$stmt->execute();
$result = $stmt->get_result();
$trade = $result->fetch_assoc();
$stmt->close();

if (!$trade || $trade['user_id'] != $user_id || $trade['market_type'] !== 'INDIAN') {
    header('Location: indian_dashboard.php');
    exit();
}

$market = 'INDIAN';
$stmt = $conn->prepare("DELETE FROM trades WHERE id = ? AND user_id = ? AND market_type = ?");
$stmt->bind_param("iis", $trade_id, $user_id, $market);

if ($stmt->execute()) {
    $stmt->close();
    header('Location: indian_dashboard.php?deleted=1');
    exit();
} else {
    $stmt->close();
    header('Location: indian_dashboard.php?error=1');
    exit();
}
