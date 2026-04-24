<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");
include("../analysis/analysis.php");

$errors = [];
$success = '';
$market = 'INDIAN';

function run_python_script(array $payload, string $mode = 'single') {
    $scriptPath = realpath(__DIR__ . '/../scripts/indian_calculations.py');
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

function calculate_profit_with_python($buy_price, $sell_price, $quantity) {
    $response = run_python_script([
        'buy_price' => floatval($buy_price),
        'sell_price' => floatval($sell_price),
        'quantity' => intval($quantity),
    ], 'single');

    return isset($response['profit']) ? floatval($response['profit']) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = trim($_POST['date'] ?? '');
    $stock_name = trim($_POST['stock_name'] ?? '');
    $buy_price = trim($_POST['buy_price'] ?? '');
    $sell_price = trim($_POST['sell_price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $rr_quality = trim($_POST['rr_quality'] ?? '');
    $primary_reason = trim($_POST['primary_reason'] ?? '');
    $mistake_reasons = $_POST['mistake_reasons'] ?? [];

    if (!$date) {
        $errors[] = 'Trade date is required.';
    }

    if (!$stock_name) {
        $errors[] = 'Stock name is required.';
    }

    if (!is_numeric($buy_price)) {
        $errors[] = 'Buy price must be a valid number.';
    }

    if (!is_numeric($sell_price)) {
        $errors[] = 'Sell price must be a valid number.';
    }

    if (!is_numeric($quantity) || $quantity <= 0) {
        $errors[] = 'Quantity must be a number greater than 0.';
    }

    // Validate reason tagging
    $all_reasons = array_merge([$primary_reason], $mistake_reasons);
    $reason_errors = validateTradeReasons($all_reasons, $rr_quality);
    $errors = array_merge($errors, $reason_errors);

    if (empty($errors)) {
        $buy_price = floatval($buy_price);
        $sell_price = floatval($sell_price);
        $quantity = intval($quantity);

        $profit = calculate_profit_with_python($buy_price, $sell_price, $quantity);
        if ($profit === null) {
            $profit = ($sell_price - $buy_price) * $quantity;
        }

        $trade_type = 'BUY';
        $stmt = $conn->prepare("INSERT INTO trades (user_id, market_type, date, pair, stock_name, entry_price, exit_price, lot_size, trade_type, profit, rr_quality) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssdddssd", $_SESSION['user'], $market, $date, $stock_name, $stock_name, $buy_price, $sell_price, $quantity, $trade_type, $profit, $rr_quality);

        if ($stmt->execute()) {
            $trade_id = $conn->insert_id;
            $stmt->close();

            // Save trade reasons
            saveTradeReasons($conn, $trade_id, $all_reasons, $rr_quality);

            $success = 'Trade recorded successfully.';
            $date = $stock_name = $buy_price = $sell_price = $quantity = $rr_quality = $primary_reason = '';
            $mistake_reasons = [];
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
            <a href="indian_dashboard.php">Indian Market</a>
            <a class="active" href="indian_add_trade.php">Add Trade</a>
            <a href="../analysis/indian_pnl_graph.php">P&L Graph</a>
            <a href="../analysis/indian_analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <h1>Add Indian Market Trade</h1>
            <p>Record a new equity trade for the Indian market.</p>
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
            <form method="POST" action="indian_add_trade.php" novalidate>
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date ?? ''); ?>" required>

                <label for="stock_name">Stock Name (e.g., RELIANCE, TCS, INFY)</label>
                <input type="text" id="stock_name" name="stock_name" placeholder="e.g. RELIANCE" value="<?php echo htmlspecialchars($stock_name ?? ''); ?>" required>

                <label for="buy_price">Buy Price</label>
                <input type="number" step="0.01" id="buy_price" name="buy_price" value="<?php echo htmlspecialchars($buy_price ?? ''); ?>" required>

                <label for="sell_price">Sell Price</label>
                <input type="number" step="0.01" id="sell_price" name="sell_price" value="<?php echo htmlspecialchars($sell_price ?? ''); ?>" required>

                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="<?php echo htmlspecialchars($quantity ?? ''); ?>" required>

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
