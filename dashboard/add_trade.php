<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");

$errors = [];
$success = '';
function run_python_script(array $payload, string $mode = 'single') {
    $scriptPath = realpath(__DIR__ . '/../scripts/trade_calculations.py');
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

    if (!$date) {
        $errors[] = 'Trade date is required.';
    }

    if (!$pair) {
        $errors[] = 'Trading pair is required.';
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

        $stmt = $conn->prepare("INSERT INTO trades (user_id, date, pair, entry_price, exit_price, lot_size, trade_type, profit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdddsd", $_SESSION['user'], $date, $pair, $entry_price, $exit_price, $lot_size, $trade_type, $profit);

        if ($stmt->execute()) {
            $success = 'Trade recorded successfully.';
            $date = $pair = $entry_price = $exit_price = $lot_size = '';
            $trade_type = 'BUY';
        } else {
            $errors[] = 'Unable to save the trade. Please try again.';
        }

        $stmt->close();
    }
}

include("../templates/header.php");
?>

<div class="page-container">
    <aside class="sidebar">
        <h2>Trading Journal</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a class="active" href="add_trade.php">Add Trade</a>
            <a href="../analysis/analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <h1>Add Trade</h1>
            <p>Record a new trade and update your performance metrics.</p>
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
            <form method="POST" action="add_trade.php" novalidate>
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date ?? ''); ?>" required>

                <label for="pair">Pair</label>
                <input type="text" id="pair" name="pair" placeholder="e.g. BTC/USD" value="<?php echo htmlspecialchars($pair ?? ''); ?>" required>

                <label for="entry_price">Entry Price</label>
                <input type="number" step="0.01" id="entry_price" name="entry_price" value="<?php echo htmlspecialchars($entry_price ?? ''); ?>" required>

                <label for="exit_price">Exit Price</label>
                <input type="number" step="0.01" id="exit_price" name="exit_price" value="<?php echo htmlspecialchars($exit_price ?? ''); ?>" required>

                <label for="lot_size">Lot Size</label>
                <input type="number" step="0.01" id="lot_size" name="lot_size" value="<?php echo htmlspecialchars($lot_size ?? ''); ?>" required>

                <label for="leverage">Leverage</label>
                <input type="number" step="0.01" id="leverage" name="leverage" value="<?php echo htmlspecialchars($leverage ?? '1'); ?>" required>

                <label for="trade_type">Trade Type</label>
                <select id="trade_type" name="trade_type" required>
                    <option value="BUY" <?php echo (isset($trade_type) && $trade_type === 'BUY') ? 'selected' : ''; ?>>BUY</option>
                    <option value="SELL" <?php echo (isset($trade_type) && $trade_type === 'SELL') ? 'selected' : ''; ?>>SELL</option>
                </select>

                <button type="submit">Save Trade</button>
            </form>
        </div>
    </main>
</div>

<?php include("../templates/footer.php"); ?>
