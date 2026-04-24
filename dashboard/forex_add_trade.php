<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");
include("../analysis/analysis.php");

$errors = [];
$success = '';
$market = 'FOREX';

function run_python_script(array $payload, string $mode = 'single') {
    $scriptPath = realpath(__DIR__ . '/../scripts/forex_calculations.py');
    if (!$scriptPath) {
        return null;
    }

    $tempFile = tempnam(sys_get_temp_dir(), 'tradecalc_');
    if ($tempFile === false) {
        return null;
    }

    file_put_contents($tempFile, json_encode($payload, JSON_UNESCAPED_UNICODE));
    $escapedScript = escapeshellarg($scriptPath);
    $escapedFile = escapeshellarg($tempFile);
    $commands = [
        "py $escapedScript --mode $mode --input-file $escapedFile",
        "python $escapedScript --mode $mode --input-file $escapedFile",
        "python3 $escapedScript --mode $mode --input-file $escapedFile",
    ];

    $result = null;

    foreach ($commands as $command) {
        $output = [];
        $returnStatus = 1;
        exec($command . ' 2>&1', $output, $returnStatus);

        if ($returnStatus === 0 && !empty($output)) {
            $payload = json_decode(implode('', $output), true);
            if (is_array($payload)) {
                $result = $payload;
                break;
            }
        }
    }

    unlink($tempFile);
    return $result;
}

function calculate_profit_with_python($entry_price, $exit_price, $lot_size, $trade_type, $leverage = 1) {
    $response = run_python_script([
        'entry_price' => floatval($entry_price),
        'exit_price' => floatval($exit_price),
        'lot_size' => floatval($lot_size),
        'leverage' => floatval($leverage),
        'trade_type' => $trade_type,
    ], 'single');

    return isset($response['profit']) ? floatval($response['profit']) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = trim($_POST['date'] ?? '');
    $pair = trim($_POST['pair'] ?? '');
    $entry_price = trim($_POST['entry_price'] ?? '');
    $exit_price = trim($_POST['exit_price'] ?? '');
    $lot_size = trim($_POST['lot_size'] ?? '');
    $leverage = trim($_POST['leverage'] ?? '1');
    $trade_type = strtoupper(trim($_POST['trade_type'] ?? ''));
    $rr_quality = trim($_POST['rr_quality'] ?? '');
    $primary_reason = trim($_POST['primary_reason'] ?? '');
    $mistake_reasons = $_POST['mistake_reasons'] ?? [];

    if (!$date) {
        $errors[] = 'Trade date is required.';
    }

    if (!$pair) {
        $errors[] = 'Currency pair is required.';
    }

    if (!is_numeric($entry_price)) {
        $errors[] = 'Entry price must be a valid number.';
    }

    if (!is_numeric($exit_price)) {
        $errors[] = 'Exit price must be a valid number.';
    }

    if (!is_numeric($lot_size) || $lot_size <= 0) {
        $errors[] = 'Lot size must be a number greater than 0.';
    }

    if (!is_numeric($leverage) || $leverage <= 0) {
        $errors[] = 'Leverage must be a number greater than 0.';
    }

    if (!in_array($trade_type, ['BUY', 'SELL'])) {
        $errors[] = 'Trade type must be BUY or SELL.';
    }

    // Validate reason tagging
    $all_reasons = array_merge([$primary_reason], $mistake_reasons);
    $reason_errors = validateTradeReasons($all_reasons, $rr_quality);
    $errors = array_merge($errors, $reason_errors);

    if (empty($errors)) {
        $entry_price = floatval($entry_price);
        $exit_price = floatval($exit_price);
        $lot_size = floatval($lot_size);
        $leverage = floatval($leverage);

        $profit = calculate_profit_with_python($entry_price, $exit_price, $lot_size, $trade_type, $leverage);
        if ($profit === null) {
            $profit = ($trade_type === 'BUY')
                ? ($exit_price - $entry_price) * $lot_size
                : ($entry_price - $exit_price) * $lot_size;
        }

        $stmt = $conn->prepare("INSERT INTO trades (user_id, market_type, date, pair, entry_price, exit_price, lot_size, trade_type, profit, rr_quality) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssdddsds", $_SESSION['user'], $market, $date, $pair, $entry_price, $exit_price, $lot_size, $trade_type, $profit, $rr_quality);

        if ($stmt->execute()) {
            $trade_id = $conn->insert_id;
            $stmt->close();

            // Save trade reasons
            saveTradeReasons($conn, $trade_id, $all_reasons, $rr_quality);

            $success = 'Trade recorded successfully.';
            $date = $pair = $entry_price = $exit_price = $lot_size = $rr_quality = $primary_reason = '';
            $mistake_reasons = [];
            $trade_type = 'BUY';
        } else {
            $errors[] = 'Unable to save the trade. Please try again.';
        }
    }
}

include("../templates/header.php");
?>

<div class="page-container">
    <aside class="sidebar">
        <h2>Trading Journal</h2>
        <nav>
            <a href="market_selection.php">← Back to Markets</a>
            <a href="forex_dashboard.php">Forex Market</a>
            <a class="active" href="forex_add_trade.php">Add Trade</a>
            <a href="../analysis/forex_pnl_graph.php">P&L Graph</a>
            <a href="../analysis/forex_analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <h1>Add Forex Trade</h1>
            <p>Record a new currency pair trade for the Forex market.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <div class="panel form-panel">
            <form method="POST" action="forex_add_trade.php" novalidate>
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date ?? ''); ?>" required>

                <label for="pair">Currency Pair (e.g., EUR/USD, GBP/USD)</label>
                <input type="text" id="pair" name="pair" placeholder="e.g. EUR/USD" value="<?php echo htmlspecialchars($pair ?? ''); ?>" required>

                <label for="entry_price">Entry Price</label>
                <input type="number" step="0.00001" id="entry_price" name="entry_price" value="<?php echo htmlspecialchars($entry_price ?? ''); ?>" required>

                <label for="exit_price">Exit Price</label>
                <input type="number" step="0.00001" id="exit_price" name="exit_price" value="<?php echo htmlspecialchars($exit_price ?? ''); ?>" required>

                <label for="lot_size">Lot Size</label>
                <input type="number" step="0.01" id="lot_size" name="lot_size" value="<?php echo htmlspecialchars($lot_size ?? ''); ?>" required>

                <label for="leverage">Leverage</label>
                <input type="number" step="0.01" id="leverage" name="leverage" value="<?php echo htmlspecialchars($leverage ?? '1'); ?>" required>

                <label for="trade_type">Trade Type</label>
                <select id="trade_type" name="trade_type" required>
                    <option value="BUY" <?php echo (isset($trade_type) && $trade_type === 'BUY') ? 'selected' : ''; ?>>BUY</option>
                    <option value="SELL" <?php echo (isset($trade_type) && $trade_type === 'SELL') ? 'selected' : ''; ?>>SELL</option>
                </select>

                <!-- Trade Reason Tagging System -->
                <div class="trade-analysis-section">
                    <div class="analysis-header">
                        <h3>Trade Analysis</h3>
                        <p>Analyze your trade setup and identify areas for improvement</p>
                    </div>

                    <!-- RR Quality Assessment -->
                    <div class="analysis-group">
                        <label class="group-label">Risk-Reward Quality</label>
                        <div class="quality-options">
                            <label class="quality-option">
                                <input type="radio" name="rr_quality" value="good" required>
                                <span class="quality-badge">Excellent RR</span>
                            </label>
                            <label class="quality-option">
                                <input type="radio" name="rr_quality" value="okay" required>
                                <span class="quality-badge">Fair RR</span>
                            </label>
                            <label class="quality-option">
                                <input type="radio" name="rr_quality" value="bad" required>
                                <span class="quality-badge">Poor RR</span>
                            </label>
                        </div>
                    </div>

                    <!-- Setup Analysis -->
                    <div class="analysis-group">
                        <label class="group-label">Primary Setup <span class="required">*</span></label>
                        <div class="setup-grid">
                            <label class="setup-item">
                                <input type="radio" name="primary_reason" value="liq_sweep" required>
                                <span class="setup-card">
                                    <div class="setup-icon">💧</div>
                                    <div class="setup-text">Liquidity Sweep</div>
                                </span>
                            </label>
                            <label class="setup-item">
                                <input type="radio" name="primary_reason" value="pullback_entry" required>
                                <span class="setup-card">
                                    <div class="setup-icon">↗️</div>
                                    <div class="setup-text">Pullback Entry</div>
                                </span>
                            </label>
                            <label class="setup-item">
                                <input type="radio" name="primary_reason" value="breakout_entry" required>
                                <span class="setup-card">
                                    <div class="setup-icon">🚀</div>
                                    <div class="setup-text">Breakout Entry</div>
                                </span>
                            </label>
                            <label class="setup-item">
                                <input type="radio" name="primary_reason" value="htf_bias_aligned" required>
                                <span class="setup-card">
                                    <div class="setup-icon">📈</div>
                                    <div class="setup-text">HTF Bias Aligned</div>
                                </span>
                            </label>
                            <label class="setup-item">
                                <input type="radio" name="primary_reason" value="session_open_entry" required>
                                <span class="setup-card">
                                    <div class="setup-icon">🌅</div>
                                    <div class="setup-text">Session Open</div>
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Mistakes Analysis -->
                    <div class="analysis-group">
                        <label class="group-label">Mistakes Made <span class="optional">(Max 2)</span></label>
                        <div class="mistakes-grid">
                            <label class="mistake-item">
                                <input type="checkbox" name="mistake_reasons[]" value="fomo" class="mistake-checkbox">
                                <span class="mistake-card">
                                    <div class="mistake-icon">😰</div>
                                    <div class="mistake-text">FOMO</div>
                                </span>
                            </label>
                            <label class="mistake-item">
                                <input type="checkbox" name="mistake_reasons[]" value="early_entry" class="mistake-checkbox">
                                <span class="mistake-card">
                                    <div class="mistake-icon">⏰</div>
                                    <div class="mistake-text">Early Entry</div>
                                </span>
                            </label>
                            <label class="mistake-item">
                                <input type="checkbox" name="mistake_reasons[]" value="no_confirmation" class="mistake-checkbox">
                                <span class="mistake-card">
                                    <div class="mistake-icon">❓</div>
                                    <div class="mistake-text">No Confirmation</div>
                                </span>
                            </label>
                            <label class="mistake-item">
                                <input type="checkbox" name="mistake_reasons[]" value="counter_trend" class="mistake-checkbox">
                                <span class="mistake-card">
                                    <div class="mistake-icon">↘️</div>
                                    <div class="mistake-text">Counter Trend</div>
                                </span>
                            </label>
                            <label class="mistake-item">
                                <input type="checkbox" name="mistake_reasons[]" value="news_trade" class="mistake-checkbox">
                                <span class="mistake-card">
                                    <div class="mistake-icon">📰</div>
                                    <div class="mistake-text">News Trade</div>
                                </span>
                            </label>
                        </div>
                        <div class="selection-counter">
                            <span class="counter-text">Selected: <span id="mistake-count">0</span>/2</span>
                        </div>
                    </div>
                </div>

                <button type="submit">Save Trade</button>
            </form>
        </div>
    </main>
</div>

<script>
// Enhanced trade analysis interaction
document.addEventListener('DOMContentLoaded', function() {
    // Mistake selection limiter
    const mistakeCheckboxes = document.querySelectorAll('.mistake-checkbox');
    const mistakeCount = document.getElementById('mistake-count');

    function updateMistakeCount() {
        const checked = document.querySelectorAll('.mistake-checkbox:checked').length;
        mistakeCount.textContent = checked;

        // Update counter styling
        const counterText = mistakeCount.closest('.counter-text');
        if (checked >= 2) {
            counterText.classList.add('limit-reached');
        } else {
            counterText.classList.remove('limit-reached');
        }
    }

    mistakeCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const checked = document.querySelectorAll('.mistake-checkbox:checked').length;
            if (checked > 2) {
                this.checked = false;
                // Show subtle notification
                const notification = document.createElement('div');
                notification.className = 'selection-notification';
                notification.textContent = 'Maximum 2 mistakes allowed';
                this.closest('.mistake-card').appendChild(notification);
                setTimeout(() => notification.remove(), 2000);
                return;
            }
            updateMistakeCount();
        });
    });

    // Enhanced card interactions
    const allCards = document.querySelectorAll('.setup-card, .mistake-card, .quality-badge');
    allCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Quality option interactions
    const qualityOptions = document.querySelectorAll('.quality-option input[type="radio"]');
    qualityOptions.forEach(radio => {
        radio.addEventListener('change', function() {
            // Remove selected class from all
            document.querySelectorAll('.quality-badge').forEach(badge => {
                badge.classList.remove('selected');
            });
            // Add selected class to checked one
            if (this.checked) {
                this.nextElementSibling.classList.add('selected');
            }
        });
    });

    // Setup option interactions
    const setupOptions = document.querySelectorAll('.setup-item input[type="radio"]');
    setupOptions.forEach(radio => {
        radio.addEventListener('change', function() {
            // Remove selected class from all setup cards
            document.querySelectorAll('.setup-card').forEach(card => {
                card.classList.remove('selected');
            });
            // Add selected class to checked one
            if (this.checked) {
                this.nextElementSibling.classList.add('selected');
            }
        });
    });

    // Mistake option interactions
    const mistakeOptions = document.querySelectorAll('.mistake-item input[type="checkbox"]');
    mistakeOptions.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                this.nextElementSibling.classList.add('selected');
            } else {
                this.nextElementSibling.classList.remove('selected');
            }
        });
    });
});
</script>

<?php include("../templates/footer.php"); ?>
