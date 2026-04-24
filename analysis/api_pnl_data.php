<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");
include("../analysis/analysis.php");

header('Content-Type: application/json');

$user_id = $_SESSION['user'];
$market = $_GET['market'] ?? 'INDIAN';
$days = intval($_GET['days'] ?? 30);

// Fetch all trades for the user in the specified market, grouped by date
$stmt = $conn->prepare("
    SELECT 
        date,
        SUM(profit) as daily_profit,
        COUNT(*) as trade_count
    FROM trades 
    WHERE user_id = ? AND market_type = ? AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY date
    ORDER BY date ASC
");

$stmt->bind_param("isi", $user_id, $market, $days);
$stmt->execute();
$result = $stmt->get_result();

$trades = [];
$maxProfit = 0;
$minProfit = 0;
$cumulativeProfit = 0;

while ($row = $result->fetch_assoc()) {
    $daily_profit = floatval($row['daily_profit']);
    $cumulativeProfit += $daily_profit;
    
    $trades[] = [
        'date' => $row['date'],
        'daily_profit' => $daily_profit,
        'cumulative_profit' => $cumulativeProfit,
        'trade_count' => intval($row['trade_count'])
    ];
    
    $maxProfit = max($maxProfit, $daily_profit);
    $minProfit = min($minProfit, $daily_profit);
}

$stmt->close();

// Format dates for display
$dates = array_map(function($trade) {
    $date = new DateTime($trade['date']);
    return $date->format('d M Y');
}, $trades);

$profits = array_map(function($trade) {
    return round($trade['daily_profit'], 2);
}, $trades);

$cumulativeProfits = array_map(function($trade) {
    return round($trade['cumulative_profit'], 2);
}, $trades);

$response = [
    'success' => true,
    'data' => [
        'dates' => $dates,
        'profits' => $profits,
        'cumulative_profits' => $cumulativeProfits,
        'trades' => $trades,
        'stats' => [
            'total_trades' => count($trades),
            'total_profit' => end($cumulativeProfits) ?? 0,
            'max_daily_profit' => $maxProfit,
            'min_daily_profit' => $minProfit,
            'avg_daily_profit' => count($trades) > 0 ? round((end($cumulativeProfits) ?? 0) / count($trades), 2) : 0
        ]
    ]
];

echo json_encode($response);
?>
