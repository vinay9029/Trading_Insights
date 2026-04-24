<?php
session_start();
include('../auth/auth_check.php');
include('../config/db.php');
include('../analysis/analysis.php');

$user_id = $_SESSION['user'];
$market = $_GET['market'] ?? 'INDIAN';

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

include('../templates/header.php');
?>

<div class="page-container">
    <aside class="sidebar">
        <h2>Trading Journal</h2>
        <nav>
            <a href="../dashboard/market_selection.php">← Back to Markets</a>
            <a href="../dashboard/indian_dashboard.php">Indian Market</a>
            <a href="../dashboard/indian_add_trade.php">Add Trade</a>
            <a class="active" href="indian_pnl_graph.php">P&L Graph</a>
            <a href="indian_analysis.php">Analysis</a>
            <a class="logout" href="../auth/logout.php">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>📊 Profit & Loss Graph</h1>
                    <p>Daily performance visualization of your trading activity.</p>
                </div>
                <div class="control-group">
                    <form method="POST" action="indian_pnl_graph.php" style="display: inline;">
                        <label for="currency">Currency:</label>
                        <select id="currency" name="currency" onchange="this.form.submit()">
                            <option value="INR" <?php echo $userCurrency === 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
                            <option value="USD" <?php echo $userCurrency === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Trades</h3>
                <p><?php echo $totalTrades; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total P&L</h3>
                <p class="<?php echo $totalProfit >= 0 ? 'profit' : 'loss'; ?>">
                    <?php echo formatCurrency($totalProfit, $userCurrency); ?>
                </p>
            </div>
            <div class="stat-card">
                <h3>Win Rate</h3>
                <p><?php echo $winRate; ?>%</p>
            </div>
        </div>

        <div class="panel graph-panel">
            <div id="pnl-chart" class="chart-container"></div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Best Day</h3>
                <p class="profit" id="best-day-profit">₹0.00</p>
                <small id="best-day-date">-</small>
            </div>
            <div class="stat-card">
                <h3>Worst Day</h3>
                <p class="loss" id="worst-day-profit">₹0.00</p>
                <small id="worst-day-date">-</small>
            </div>
            <div class="stat-card">
                <h3>Avg Daily P&L</h3>
                <p id="avg-daily-profit">₹0.00</p>
            </div>
        </div>
    </main>
</div>

<!-- ApexCharts Library -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
    const userCurrency = '<?php echo $userCurrency; ?>';
    const market = '<?php echo htmlspecialchars($market); ?>';
    
    // Fetch P&L data from API
    fetch(`../analysis/api_pnl_data.php?market=${market}&days=90`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderChart(data.data);
                updateStats(data.data.stats);
            }
        })
        .catch(error => console.error('Error fetching P&L data:', error));

    function renderChart(data) {
        const dates = data.dates;
        const profits = data.profits;
        const cumulativeProfits = data.cumulative_profits;

        const options = {
            chart: {
                type: 'area',
                height: 450,
                parentHeightOffset: 0,
                toolbar: {
                    show: true,
                    tools: {
                        download: true,
                        selection: false,
                        zoom: true,
                        zoomin: true,
                        zoomout: true,
                        pan: true,
                        reset: true
                    }
                },
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 800,
                    animateGradually: {
                        enabled: true,
                        delay: 150
                    },
                    dynamicAnimation: {
                        enabled: true,
                        speed: 150
                    }
                }
            },
            series: [
                {
                    name: 'Daily P&L',
                    data: profits
                },
                {
                    name: 'Cumulative P&L',
                    data: cumulativeProfits
                }
            ],
            stroke: {
                curve: 'smooth',
                width: [2, 3],
                dashArray: [0, 0]
            },
            colors: ['#38bdf8', '#22c55e'],
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 100]
                }
            },
            dataLabels: {
                enabled: false
            },
            markers: {
                size: 5,
                colors: ['#38bdf8', '#22c55e'],
                strokeColors: '#0f172a',
                strokeWidth: 2,
                hover: {
                    size: 7
                }
            },
            xaxis: {
                categories: dates,
                labels: {
                    style: {
                        colors: '#94a3b8',
                        fontSize: '12px'
                    },
                    formatter: function(value) {
                        return value;
                    }
                },
                axisBorder: {
                    color: '#1f2937'
                },
                axisTicks: {
                    color: '#1f2937'
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#94a3b8',
                        fontSize: '12px'
                    },
                    formatter: function(value) {
                        if (userCurrency === 'USD') {
                            return '$' + (value / 90).toFixed(0);
                        }
                        return '₹' + value.toFixed(0);
                    }
                }
            },
            grid: {
                borderColor: '#1f2937',
                xaxis: {
                    lines: {
                        show: false
                    }
                },
                yaxis: {
                    lines: {
                        show: true
                    }
                }
            },
            tooltip: {
                theme: 'dark',
                x: {
                    format: 'dd MMM yyyy'
                },
                y: {
                    formatter: function(value) {
                        if (userCurrency === 'USD') {
                            const usdValue = value / 90;
                            return '$' + usdValue.toFixed(2);
                        }
                        return '₹' + value.toFixed(2);
                    },
                    title: {
                        formatter: function(seriesName) {
                            return seriesName;
                        }
                    }
                },
                marker: {
                    show: true
                },
                style: {
                    fontSize: '12px'
                }
            },
            legend: {
                position: 'top',
                labels: {
                    colors: '#cbd5e1'
                }
            }
        };

        const chart = new ApexCharts(document.querySelector('#pnl-chart'), options);
        chart.render();
    }

    function updateStats(stats) {
        const bestDay = stats.max_daily_profit;
        const worstDay = stats.min_daily_profit;
        const avgDaily = stats.avg_daily_profit;

        const formatCurrency = (value) => {
            if (userCurrency === 'USD') {
                return '$' + (value / 90).toFixed(2);
            }
            return '₹' + value.toFixed(2);
        };

        document.getElementById('best-day-profit').textContent = formatCurrency(bestDay);
        document.getElementById('worst-day-profit').textContent = formatCurrency(worstDay);
        document.getElementById('avg-daily-profit').textContent = formatCurrency(avgDaily);

        // Adjust colors based on values
        const bestElement = document.getElementById('best-day-profit');
        const worstElement = document.getElementById('worst-day-profit');
        
        if (bestDay >= 0) {
            bestElement.classList.add('profit');
            bestElement.classList.remove('loss');
        } else {
            bestElement.classList.add('loss');
            bestElement.classList.remove('profit');
        }

        if (worstDay >= 0) {
            worstElement.classList.add('profit');
            worstElement.classList.remove('loss');
        } else {
            worstElement.classList.add('loss');
            worstElement.classList.remove('profit');
        }
    }
</script>

<?php include("../templates/footer.php"); ?>
