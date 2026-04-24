<?php
session_start();
include('../auth/auth_check.php');
include('../config/db.php');
include('../analysis/analysis.php');

$user_id = $_SESSION['user'];
$market = 'INDIAN';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['currency'])) {
    $newCurrency = strtoupper(trim($_POST['currency']));
    if (in_array($newCurrency, ['INR', 'USD'])) {
        $stmt = $conn->prepare("UPDATE users SET currency = ? WHERE id = ?");
        $stmt->bind_param("si", $newCurrency, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

$userCurrency = getUserCurrency($conn, $user_id);
$totalTrades = totalTradesByMarket($conn, $user_id, $market);
$totalProfit = totalProfitByMarket($conn, $user_id, $market);
$winRate = winRateByMarket($conn, $user_id, $market);

$bestSetup = bestSetupAnalytics($conn, $user_id, $market);
$topMistake = topMistakeAnalytics($conn, $user_id, $market);
$setupPerformance = setupPerformanceAnalytics($conn, $user_id, $market);
$mistakeAnalysis = mistakeAnalysis($conn, $user_id, $market);
$rrAnalysis = rrQualityAnalytics($conn, $user_id, $market);
$comboAnalysis = comboAnalysis($conn, $user_id, $market);
$warnings = patternWarnings($conn, $user_id, $market);
$averageSetupWinRate = 0;
if (count($setupPerformance) > 0) {
    $averageSetupWinRate = round(array_sum(array_column($setupPerformance, 'win_rate')) / count($setupPerformance), 2);
}
$bestCombos = array_slice($comboAnalysis, 0, 3);
$worstCombos = array_slice(array_reverse($comboAnalysis), 0, 3);

include('../templates/header.php');
?>

<div class="page-container">
    <aside class="sidebar">
        <h2>Trading Journal</h2>
        <nav>
            <a href="../dashboard/market_selection.php">← Back to Markets</a>
            <a href="../dashboard/indian_dashboard.php">Indian Market</a>
            <a href="../dashboard/indian_add_trade.php">Add Trade</a>
            <a href="indian_pnl_graph.php">P&L Graph</a>
            
            <a class="active" href="indian_analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <h1>📈 Indian Market Analytics</h1>
            <p>Actionable analysis built to coach your stock market decisions.</p>

            <form method="POST" action="indian_analysis.php" style="margin-top: 16px;">
                <label for="currency">Currency:</label>
                <select id="currency" name="currency" onchange="this.form.submit()">
                    <option value="INR" <?php echo $userCurrency === 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
                    <option value="USD" <?php echo $userCurrency === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                </select>
            </form>
        </div>

        <!-- Top Insight Banner -->
        <div class="insight-banner">
            <div class="insight-item">
                <div class="insight-label">Your biggest mistake</div>
                <div class="insight-value">
                    <?php if ($topMistake): ?>
                        <?php echo htmlspecialchars($topMistake['label']); ?> <span class="insight-metric">(<?php echo $topMistake['losses']; ?>/<?php echo $topMistake['occurrences']; ?> losses)</span>
                    <?php else: ?>
                        No mistakes tracked yet
                    <?php endif; ?>
                </div>
            </div>
            <div class="insight-item">
                <div class="insight-label">Your best performing setup</div>
                <div class="insight-value">
                    <?php if ($bestSetup): ?>
                        <?php echo htmlspecialchars($bestSetup['label']); ?> <span class="insight-metric">(<?php echo $bestSetup['win_rate']; ?>% win rate)</span>
                    <?php else: ?>
                        No clear leader yet
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="analytics-summary-grid">
            <div class="analytics-card">
                <h3>Best Setup</h3>
                <?php if ($bestSetup): ?>
                    <p class="card-value"><?php echo htmlspecialchars($bestSetup['label']); ?></p>
                    <p class="card-note"><?php echo $bestSetup['win_rate']; ?>% win rate over <?php echo $bestSetup['total']; ?> trades</p>
                <?php else: ?>
                    <p class="card-value">No clear leader</p>
                    <p class="card-note">Need 5+ trades per setup for confidence</p>
                <?php endif; ?>
            </div>
            <div class="analytics-card">
                <h3>Most Common Mistake</h3>
                <?php if ($topMistake): ?>
                    <p class="card-value"><?php echo htmlspecialchars($topMistake['label']); ?></p>
                    <p class="card-note"><?php echo $topMistake['occurrences']; ?> occurrences, <?php echo $topMistake['losses']; ?> losses</p>
                <?php else: ?>
                    <p class="card-value">No mistakes tracked</p>
                    <p class="card-note">Record more trades with mistake tags</p>
                <?php endif; ?>
            </div>
            <div class="analytics-card">
                <h3>Setup Win Rate</h3>
                <p class="card-value"><?php echo $averageSetupWinRate; ?>%</p>
                <p class="card-note"><?php echo count($setupPerformance); ?> setup tags analyzed</p>
            </div>
        </div>

        <div class="analytics-panel">
            <div class="panel-header">
                <h2>Setup Performance</h2>
                <p>Focus on the setups that deliver real edge, not vanity stats.</p>
            </div>
            <table class="analytics-table-content">
                <thead>
                    <tr>
                        <th>Setup</th>
                        <th>Trades</th>
                        <th>Wins</th>
                        <th>Win Rate</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($setupPerformance)): ?>
                        <tr><td colspan="5" class="empty-state">No setup performance data available yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($setupPerformance as $setup): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($setup['label']); ?></td>
                                <td><?php echo $setup['total']; ?></td>
                                <td><?php echo $setup['wins']; ?></td>
                                <td><?php echo $setup['win_rate']; ?>%</td>
                                <td>
                                    <div class="win-rate-bar">
                                        <div class="win-rate-fill" style="width: <?php echo $setup['win_rate']; ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="analytics-grid">
            <section class="analytics-panel">
                <div class="panel-header">
                    <h2>Mistake Analysis</h2>
                    <p>Spot the errors that are costing you the most.</p>
                </div>
                <table class="analytics-table-content">
                    <thead>
                        <tr>
                            <th>Mistake</th>
                            <th>Count</th>
                            <th>Loss %</th>
                            <th>Risk Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mistakeAnalysis)): ?>
                            <tr><td colspan="4" class="empty-state">No mistake data found yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($mistakeAnalysis as $mistake): ?>
                                <?php
                                $lossRatio = $mistake['loss_ratio'];
                                if ($lossRatio <= 40) {
                                    $riskLevel = 'Low';
                                    $riskClass = 'risk-low';
                                } elseif ($lossRatio <= 70) {
                                    $riskLevel = 'Medium';
                                    $riskClass = 'risk-medium';
                                } else {
                                    $riskLevel = 'High';
                                    $riskClass = 'risk-high';
                                }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mistake['label']); ?></td>
                                    <td><?php echo $mistake['occurrences']; ?></td>
                                    <td><?php echo $lossRatio; ?>%</td>
                                    <td><span class="risk-indicator <?php echo $riskClass; ?>"><?php echo $riskLevel; ?> Risk</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <section class="analytics-panel">
                <div class="panel-header">
                    <h2>RR Quality</h2>
                    <p>Validate whether your risk-reward rules are working.</p>
                </div>
                <div class="rr-quality-grid">
                    <?php foreach ($rrAnalysis as $quality): ?>
                        <?php
                        $qualityLabel = strtolower($quality['label']);
                        if ($qualityLabel === 'good') {
                            $barColor = '#22c55e';
                            $bgColor = 'rgba(34, 197, 94, 0.1)';
                            $strength = 90;
                        } elseif ($qualityLabel === 'okay') {
                            $barColor = '#f59e0b';
                            $bgColor = 'rgba(245, 158, 11, 0.1)';
                            $strength = 60;
                        } else { // bad
                            $barColor = '#ef4444';
                            $bgColor = 'rgba(239, 68, 68, 0.1)';
                            $strength = 30;
                        }
                        ?>
                        <div class="rr-quality-card" style="background: <?php echo $bgColor; ?>; border-color: <?php echo $barColor; ?>;">
                            <h3><?php echo htmlspecialchars($quality['label']); ?></h3>
                            <p class="value"><?php echo $quality['win_rate']; ?>%</p>
                            <p><?php echo $quality['total']; ?> trades</p>
                            <div class="rr-strength-bar">
                                <div class="rr-strength-fill" style="width: <?php echo $strength; ?>%; background: <?php echo $barColor; ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <div class="analytics-grid">
            <section class="analytics-panel">
                <div class="panel-header">
                    <h2>Combination Insights</h2>
                    <p>See top and weak setup + secondary patterns.</p>
                </div>
                <div class="combo-grid">
                    <div>
                        <h4>Top combos</h4>
                        <?php if (empty($bestCombos)): ?>
                            <p class="empty-state">Need at least 3 matching trades to show combos.</p>
                        <?php else: ?>
                            <ul class="combo-list">
                                <?php foreach ($bestCombos as $combo): ?>
                                    <li>
                                        <strong><?php echo htmlspecialchars($combo['setup_label']); ?></strong>
                                        + <?php echo htmlspecialchars($combo['combo_label']); ?>
                                        <span><?php echo $combo['win_rate']; ?>% win</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h4>Worst combos</h4>
                        <?php if (empty($worstCombos)): ?>
                            <p class="empty-state">No weak combos to show yet.</p>
                        <?php else: ?>
                            <ul class="combo-list">
                                <?php foreach ($worstCombos as $combo): ?>
                                    <li>
                                        <strong><?php echo htmlspecialchars($combo['setup_label']); ?></strong>
                                        + <?php echo htmlspecialchars($combo['combo_label']); ?>
                                        <span><?php echo $combo['win_rate']; ?>% win</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="analytics-panel warning-panel">
                <div class="panel-header">
                    <h2>⚠️ Critical Pattern Warnings</h2>
                    <p>Immediate action required - these behaviors are costing you money.</p>
                </div>
                <div class="warning-list">
                    <?php if (empty($warnings)): ?>
                        <div class="warning-item low">
                            <p>✅ No critical patterns detected. Keep up the good work!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($warnings as $warning): ?>
                            <div class="warning-item <?php echo htmlspecialchars($warning['priority']); ?> critical-warning">
                                <div class="warning-icon">⚠️</div>
                                <div class="warning-content">
                                    <p><?php echo htmlspecialchars($warning['message']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</div>

<?php include('../templates/footer.php'); ?>
