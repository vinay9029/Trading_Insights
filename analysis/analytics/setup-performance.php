<?php
header('Content-Type: application/json');
session_start();
include('../../auth/auth_check.php');
include('../../config/db.php');
include('../../analysis/analysis.php');

$user_id = $_SESSION['user'];
$market = isset($_GET['market']) ? strtoupper(trim($_GET['market'])) : null;
if ($market !== 'INDIAN' && $market !== 'FOREX') {
    $market = null;
}

$response = setupPerformanceAnalytics($conn, $user_id, $market);
echo json_encode(['status' => 'ok', 'data' => $response], JSON_PRETTY_PRINT);
