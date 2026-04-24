<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");
include("../analysis/analysis.php");

$user_id = $_SESSION['user'];
$market = 'FOREX';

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

$stmt = $conn->prepare("SELECT id, date, pair, entry_price, exit_price, lot_size, trade_type, profit FROM trades WHERE user_id = ? AND market_type = ? ORDER BY date DESC, id DESC");
$stmt->bind_param("is", $user_id, $market);
$stmt->execute();
$recentTrades = $stmt->get_result();
$stmt->close();

include("../templates/header.php");
?>

<div class="page-container">
    <aside class="sidebar">
        <h2>Trading Journal</h2>
        <nav>
            <a href="market_selection.php">← Back to Markets</a>
            <a class="active" href="forex_dashboard.php">Forex Market</a>
            <a href="forex_add_trade.php">Add Trade</a>
            <a href="../analysis/forex_pnl_graph.php">P&L Graph</a>
            <a href="../analysis/forex_analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <h1>💱 Forex Market</h1>
            <p>Manage and analyze your currency pair trades.</p>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success" style="margin-top: 16px;">
                    <p>Trade deleted successfully.</p>
                </div>
            <?php elseif (isset($_GET['error'])): ?>
                <div class="alert alert-error" style="margin-top: 16px;">
                    <p>Unable to delete trade. Please try again.</p>
                </div>
            <?php endif; ?>

            <form method="POST" action="forex_dashboard.php" style="margin-top: 16px;">
                <label for="currency">Currency:</label>
                <select id="currency" name="currency" onchange="this.form.submit()">
                    <option value="INR" <?php echo $userCurrency === 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
                    <option value="USD" <?php echo $userCurrency === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                </select>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Trades</h3>
                <p><?php echo $totalTrades; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Profit</h3>
                <p class="profit"><?php echo formatCurrency($totalProfit, $userCurrency); ?></p>
            </div>
            <div class="stat-card">
                <h3>Win Rate</h3>
                <p><?php echo $winRate; ?>%</p>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h2>Recent Trades</h2>
                <a class="button" href="forex_add_trade.php">Add New Trade</a>
            </div>

            <div class="table-scroll-container">
                <table class="trade-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Pair</th>
                            <th>Type</th>
                            <th>Entry</th>
                            <th>Exit</th>
                            <th>Lot</th>
                            <th>Profit</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentTrades->num_rows === 0): ?>
                            <tr><td colspan="8" class="empty-message">No trades recorded yet.</td></tr>
                        <?php else: ?>
                            <?php while ($trade = $recentTrades->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($trade['date']); ?></td>
                                    <td><?php echo htmlspecialchars($trade['pair']); ?></td>
                                    <td><?php echo htmlspecialchars($trade['trade_type']); ?></td>
                                    <td><?php echo htmlspecialchars(number_format($trade['entry_price'], 2)); ?></td>
                                    <td><?php echo htmlspecialchars(number_format($trade['exit_price'], 2)); ?></td>
                                    <td><?php echo htmlspecialchars(number_format($trade['lot_size'], 2)); ?></td>
                                    <td class="<?php echo $trade['profit'] >= 0 ? 'positive' : 'negative'; ?>"><?php echo formatCurrency($trade['profit'], $userCurrency); ?></td>
                                    <td>
                                        <form method="POST" action="forex_delete_trade.php" style="display:inline;">
                                            <input type="hidden" name="trade_id" value="<?php echo htmlspecialchars($trade['id']); ?>">
                                            <button type="submit" class="btn-delete" onclick="return confirm('Are you sure you want to delete this trade?');">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include("../templates/footer.php"); ?>
