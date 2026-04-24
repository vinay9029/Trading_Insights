<?php

function getUserCurrency($conn, $user_id) {
    $stmt = $conn->prepare("SELECT currency FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user['currency'] ?? 'INR';
}

function formatCurrency($amount, $currency) {
    if ($currency === 'USD') {
        $usdAmount = $amount / 90;
        return '$' . number_format($usdAmount, 2);
    } else {
        return '₹' . number_format($amount, 2);
    }
}

function totalTrades($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM trades WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    return (int) ($stats['total'] ?? 0);
}

function totalTradesByMarket($conn, $user_id, $market) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM trades WHERE user_id = ? AND market_type = ?");
    $stmt->bind_param("is", $user_id, $market);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    return (int) ($stats['total'] ?? 0);
}
function totalProfit($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(profit), 0) AS total_profit FROM trades WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    return (float) ($stats['total_profit'] ?? 0);
}

function totalProfitByMarket($conn, $user_id, $market) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(profit), 0) AS total_profit FROM trades WHERE user_id = ? AND market_type = ?");
    $stmt->bind_param("is", $user_id, $market);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    return (float) ($stats['total_profit'] ?? 0);
}

function summaryWithPython($conn, $user_id) {
    // Since we have separate calculation engines for different markets,
    // use PHP calculations for overall summary
    return null;
}

function winRate($conn, $user_id) {
    $stmt = $conn->prepare("SELECT
        SUM(CASE WHEN profit > 0 THEN 1 ELSE 0 END) AS wins,
        COUNT(*) AS total
        FROM trades
        WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();

    $wins = (int) ($stats['wins'] ?? 0);
    $total = (int) ($stats['total'] ?? 0);

    if ($total === 0) {
        return 0;
    }

    return round(($wins / $total) * 100, 2);
}

function winRateByMarket($conn, $user_id, $market) {
    $stmt = $conn->prepare("SELECT
        SUM(CASE WHEN profit > 0 THEN 1 ELSE 0 END) AS wins,
        COUNT(*) AS total
        FROM trades
        WHERE user_id = ? AND market_type = ?");
    $stmt->bind_param("is", $user_id, $market);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();

    $wins = (int) ($stats['wins'] ?? 0);
    $total = (int) ($stats['total'] ?? 0);

    if ($total === 0) {
        return 0;
    }

    return round(($wins / $total) * 100, 2);
}

if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    session_start();
    include('../auth/auth_check.php');
    include('../config/db.php');

    $user_id = $_SESSION['user'];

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
    $stats = summaryWithPython($conn, $user_id);

    if (is_array($stats) && isset($stats['total_trades'])) {
        $totalTrades = $stats['total_trades'];
        $totalProfit = $stats['total_profit'];
        $winRate = $stats['win_rate'];
    } else {
        $totalTrades = totalTrades($conn, $user_id);
        $totalProfit = totalProfit($conn, $user_id);
        $winRate = winRate($conn, $user_id);
    }

    include('../templates/header.php');
    ?>

    <div class="page-container">
        <aside class="sidebar">
            <h2>Trading Journal</h2>
            <nav>
                <a href="../dashboard/dashboard.php">Dashboard</a>
                <a href="../dashboard/add_trade.php">Add Trade</a>
                <a class="active" href="analysis.php">Analysis</a>
                <a class="logout" href="../auth/logout.php">Logout</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="panel">
                <h1>Analysis</h1>
                <p>Review your key metrics and performance at a glance.</p>

                <form method="POST" action="analysis.php" style="margin-top: 16px;">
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
        </main>
    </div>

    <?php include('../templates/footer.php');
    exit();
}

// Trade Reason Tagging System Functions

function getTradeReasons($conn) {
    $stmt = $conn->prepare("SELECT id, code, label, type FROM trade_reasons ORDER BY display_order");
    $stmt->execute();
    $result = $stmt->get_result();
    $reasons = [];

    while ($row = $result->fetch_assoc()) {
        $reasons[$row['type']][] = $row;
    }

    $stmt->close();
    return $reasons;
}

function getTradeReasonsByTradeId($conn, $trade_id) {
    $stmt = $conn->prepare("
        SELECT tr.code, tr.label, tr.type, trm.is_primary
        FROM trade_reason_map trm
        JOIN trade_reasons tr ON trm.reason_id = tr.id
        WHERE trm.trade_id = ?
        ORDER BY trm.is_primary DESC, tr.display_order
    ");
    $stmt->bind_param("i", $trade_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $reasons = [];

    while ($row = $result->fetch_assoc()) {
        $reasons[] = $row;
    }

    $stmt->close();
    return $reasons;
}

function saveTradeReasons($conn, $trade_id, $reason_codes, $rr_quality) {
    // First, update rr_quality in trades table
    $stmt = $conn->prepare("UPDATE trades SET rr_quality = ? WHERE id = ?");
    $stmt->bind_param("si", $rr_quality, $trade_id);
    $stmt->execute();
    $stmt->close();

    // Delete existing reasons for this trade
    $stmt = $conn->prepare("DELETE FROM trade_reason_map WHERE trade_id = ?");
    $stmt->bind_param("i", $trade_id);
    $stmt->execute();
    $stmt->close();

    // Insert new reasons
    if (!empty($reason_codes)) {
        $stmt = $conn->prepare("
            INSERT INTO trade_reason_map (trade_id, reason_id, is_primary)
            SELECT ?, id, ? FROM trade_reasons WHERE code = ?
        ");

        $is_primary = true;
        foreach ($reason_codes as $code) {
            $stmt->bind_param("iis", $trade_id, $is_primary, $code);
            $stmt->execute();
            $is_primary = false; // Only first reason is primary
        }
        $stmt->close();
    }
}

function validateTradeReasons($reason_codes, $rr_quality) {
    $errors = [];

    // Check rr_quality
    if (empty($rr_quality) || !in_array($rr_quality, ['good', 'okay', 'bad'])) {
        $errors[] = 'RR Quality must be selected.';
    }

    // Check reasons
    if (empty($reason_codes)) {
        $errors[] = 'At least one primary reason is required.';
    } elseif (count($reason_codes) > 3) {
        $errors[] = 'Maximum 3 reasons allowed.';
    }

    return $errors;
}

function safePercent($portion, $total) {
    if ($total === 0) {
        return 0;
    }
    return round(($portion / $total) * 100, 2);
}

function bestSetupAnalytics($conn, $user_id, $market = null) {
    $sql = "SELECT tr.code, tr.label, COUNT(*) AS total,
            SUM(CASE WHEN t.profit > 0 THEN 1 ELSE 0 END) AS wins,
            SUM(CASE WHEN t.profit < 0 THEN 1 ELSE 0 END) AS losses
        FROM trades t
        JOIN trade_reason_map trm ON trm.trade_id = t.id AND trm.is_primary = 1
        JOIN trade_reasons tr ON tr.id = trm.reason_id AND tr.type = 'setup'
        WHERE t.user_id = ? AND t.profit IS NOT NULL AND t.profit != 0";

    if ($market) {
        $sql .= " AND t.market_type = ?";
    }
    $sql .= " GROUP BY tr.code, tr.label";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $best = null;
    while ($row = $result->fetch_assoc()) {
        if ((int) $row['total'] < 5) {
            continue;
        }

        $win_rate = safePercent((int) $row['wins'], (int) $row['total']);
        if ($best === null || $win_rate > $best['win_rate'] || ($win_rate === $best['win_rate'] && (int) $row['total'] > $best['total'])) {
            $best = [
                'code' => $row['code'],
                'label' => $row['label'],
                'total' => (int) $row['total'],
                'wins' => (int) $row['wins'],
                'losses' => (int) $row['losses'],
                'win_rate' => $win_rate,
            ];
        }
    }

    $stmt->close();
    return $best;
}

function topMistakeAnalytics($conn, $user_id, $market = null) {
    $sql = "SELECT tr.code, tr.label, COUNT(*) AS occurrences,
            SUM(CASE WHEN t.profit < 0 THEN 1 ELSE 0 END) AS losses
        FROM trades t
        JOIN trade_reason_map trm ON trm.trade_id = t.id
        JOIN trade_reasons tr ON tr.id = trm.reason_id AND tr.type = 'mistake'
        WHERE t.user_id = ? AND t.profit IS NOT NULL AND t.profit != 0";

    if ($market) {
        $sql .= " AND t.market_type = ?";
    }
    $sql .= " GROUP BY tr.code, tr.label ORDER BY occurrences DESC, losses DESC LIMIT 1";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    return [
        'code' => $row['code'],
        'label' => $row['label'],
        'occurrences' => (int) $row['occurrences'],
        'losses' => (int) $row['losses'],
    ];
}

function setupPerformanceAnalytics($conn, $user_id, $market = null) {
    $sql = "SELECT tr.code, tr.label, COUNT(*) AS total,
            SUM(CASE WHEN t.profit > 0 THEN 1 ELSE 0 END) AS wins,
            SUM(CASE WHEN t.profit < 0 THEN 1 ELSE 0 END) AS losses
        FROM trades t
        JOIN trade_reason_map trm ON trm.trade_id = t.id AND trm.is_primary = 1
        JOIN trade_reasons tr ON tr.id = trm.reason_id AND tr.type = 'setup'
        WHERE t.user_id = ? AND t.profit IS NOT NULL AND t.profit != 0";

    if ($market) {
        $sql .= " AND t.market_type = ?";
    }
    $sql .= " GROUP BY tr.code, tr.label";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'code' => $row['code'],
            'label' => $row['label'],
            'total' => (int) $row['total'],
            'wins' => (int) $row['wins'],
            'losses' => (int) $row['losses'],
            'win_rate' => safePercent((int) $row['wins'], (int) $row['total']),
        ];
    }

    $stmt->close();
    usort($rows, fn($a, $b) => $b['win_rate'] <=> $a['win_rate']);
    return $rows;
}

function mistakeAnalysis($conn, $user_id, $market = null) {
    $sql = "SELECT tr.code, tr.label, COUNT(*) AS occurrences,
            SUM(CASE WHEN t.profit < 0 THEN 1 ELSE 0 END) AS losses
        FROM trades t
        JOIN trade_reason_map trm ON trm.trade_id = t.id
        JOIN trade_reasons tr ON tr.id = trm.reason_id AND tr.type = 'mistake'
        WHERE t.user_id = ? AND t.profit IS NOT NULL AND t.profit != 0";

    if ($market) {
        $sql .= " AND t.market_type = ?";
    }
    $sql .= " GROUP BY tr.code, tr.label";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $occurrences = (int) $row['occurrences'];
        $losses = (int) $row['losses'];
        $rows[] = [
            'code' => $row['code'],
            'label' => $row['label'],
            'occurrences' => $occurrences,
            'losses' => $losses,
            'loss_ratio' => safePercent($losses, $occurrences),
            'impact_level' => $occurrences >= 10 ? 'high' : ($occurrences >= 4 ? 'medium' : 'low'),
        ];
    }

    $stmt->close();
    usort($rows, fn($a, $b) => $b['occurrences'] <=> $a['occurrences']);
    return $rows;
}

function rrQualityAnalytics($conn, $user_id, $market = null) {
    $sql = "SELECT rr_quality, COUNT(*) AS total,
            SUM(CASE WHEN profit > 0 THEN 1 ELSE 0 END) AS wins
        FROM trades
        WHERE user_id = ? AND profit IS NOT NULL AND profit != 0 AND rr_quality IN ('good', 'okay', 'bad')";

    if ($market) {
        $sql .= " AND market_type = ?";
    }
    $sql .= " GROUP BY rr_quality";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [
        'good' => ['label' => 'good', 'total' => 0, 'wins' => 0, 'win_rate' => 0],
        'okay' => ['label' => 'okay', 'total' => 0, 'wins' => 0, 'win_rate' => 0],
        'bad' => ['label' => 'bad', 'total' => 0, 'wins' => 0, 'win_rate' => 0],
    ];

    while ($row = $result->fetch_assoc()) {
        $quality = $row['rr_quality'];
        $total = (int) $row['total'];
        $wins = (int) $row['wins'];
        $rows[$quality] = [
            'label' => ucfirst($quality),
            'total' => $total,
            'wins' => $wins,
            'win_rate' => safePercent($wins, $total),
        ];
    }

    $stmt->close();
    return $rows;
}

function comboAnalysis($conn, $user_id, $market = null) {
    $sql = "SELECT setup.code AS setup_code, setup.label AS setup_label,
            extra.code AS combo_code, extra.label AS combo_label,
            COUNT(*) AS total,
            SUM(CASE WHEN t.profit > 0 THEN 1 ELSE 0 END) AS wins
        FROM trades t
        JOIN trade_reason_map primary_map ON primary_map.trade_id = t.id AND primary_map.is_primary = 1
        JOIN trade_reasons setup ON setup.id = primary_map.reason_id AND setup.type = 'setup'
        JOIN trade_reason_map extra_map ON extra_map.trade_id = t.id AND extra_map.is_primary = 0
        JOIN trade_reasons extra ON extra.id = extra_map.reason_id
        WHERE t.user_id = ? AND t.profit IS NOT NULL AND t.profit != 0";

    if ($market) {
        $sql .= " AND t.market_type = ?";
    }
    $sql .= " GROUP BY setup.code, extra.code HAVING total >= 3";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param("is", $user_id, $market);
    } else {
        $stmt->bind_param("i", $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $combos = [];
    while ($row = $result->fetch_assoc()) {
        $combos[] = [
            'setup_code' => $row['setup_code'],
            'setup_label' => $row['setup_label'],
            'combo_code' => $row['combo_code'],
            'combo_label' => $row['combo_label'],
            'total' => (int) $row['total'],
            'wins' => (int) $row['wins'],
            'win_rate' => safePercent((int) $row['wins'], (int) $row['total']),
        ];
    }

    $stmt->close();
    usort($combos, fn($a, $b) => $b['win_rate'] <=> $a['win_rate']);
    return $combos;
}

function patternWarnings($conn, $user_id, $market = null) {
    $warnings = [];
    $market_clause = '';
    $types = 'i';
    $params = [$user_id];

    if ($market) {
        $market_clause = ' AND market_type = ?';
        $types .= 's';
        $params[] = $market;
    }

    $sql = "SELECT tr.code, tr.label, COUNT(*) AS occurrences
        FROM trade_reason_map trm
        JOIN trade_reasons tr ON trm.reason_id = tr.id AND tr.type = 'mistake'
        JOIN (
            SELECT id FROM trades
            WHERE user_id = ? AND profit < 0" . $market_clause . "
            ORDER BY date DESC, id DESC
            LIMIT 5
        ) latest_losses ON trm.trade_id = latest_losses.id
        GROUP BY tr.code, tr.label
        HAVING occurrences >= 3
        ORDER BY occurrences DESC";

    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('i', $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $warnings[] = [
            'message' => "Your losing trades frequently include the mistake '{$row['label']}' in the last 5 losses.",
            'type' => 'mistake_repeat',
            'priority' => 'high',
        ];
    }
    $stmt->close();

    $setupPerformance = setupPerformanceAnalytics($conn, $user_id, $market);
    foreach ($setupPerformance as $setup) {
        if ($setup['total'] >= 5 && $setup['win_rate'] < 40) {
            $warnings[] = [
                'message' => "Your '{$setup['label']}' setup has a weak win rate ({$setup['win_rate']}%). Review and avoid this setup until it's stronger.",
                'type' => 'weak_setup',
                'priority' => 'medium',
            ];
        }
    }

    $sql = "SELECT COUNT(*) AS bad_total FROM trades WHERE user_id = ? AND profit IS NOT NULL AND profit != 0 AND rr_quality = 'bad'" . $market_clause;
    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('i', $user_id);
    }
    $stmt->execute();
    $badResult = $stmt->get_result();
    $badCount = (int) ($badResult->fetch_assoc()['bad_total'] ?? 0);
    $stmt->close();

    $sql = "SELECT COUNT(*) AS total_rr FROM trades WHERE user_id = ? AND profit IS NOT NULL AND profit != 0 AND rr_quality IN ('good', 'okay', 'bad')" . $market_clause;
    $stmt = $conn->prepare($sql);
    if ($market) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('i', $user_id);
    }
    $stmt->execute();
    $totalResult = $stmt->get_result();
    $totalRR = (int) ($totalResult->fetch_assoc()['total_rr'] ?? 0);
    $stmt->close();

    if ($totalRR > 0 && safePercent($badCount, $totalRR) >= 50) {
        $warnings[] = [
            'message' => "More than half of your disciplined trades are marked bad RR. This is a strong signal to tighten your risk-reward rules.",
            'type' => 'rr_discipline',
            'priority' => 'high',
        ];
    }

    if (empty($warnings)) {
        $warnings[] = [
            'message' => 'No major patterns detected yet. Keep tracking trades consistently and review this report after 10+ trades.',
            'type' => 'none',
            'priority' => 'low',
        ];
    }

    return $warnings;
}