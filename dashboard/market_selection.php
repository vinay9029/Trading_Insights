<?php
session_start();
include("../auth/auth_check.php");
include("../config/db.php");

$user_id = $_SESSION['user'] ?? null;
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';

if ((!$username || !$email) && $user_id) {
    $stmt = $conn->prepare('SELECT name, email FROM users WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        $username = $row['name'] ?? $username;
        $email = $row['email'] ?? $email;
    }
    $stmt->close();
}

include("../templates/header.php");
?>

<style>
body {
    background: #07111f;
    font-family: 'Segoe UI', sans-serif;
    color: #e2e8f0;
    transition: background 0.3s ease, color 0.3s ease;
}

body.light-mode {
    background: #f8fafc;
    color: #0f172a;
}

body.light-mode .navbar,
body.light-mode .profile-panel,
body.light-mode .icon-box,
body.light-mode .market-card {
    background: #ffffff;
    color: #0f172a;
}

body.light-mode .market-header p,
body.light-mode .profile-header p,
body.light-mode .menu-item,
body.light-mode .market-card p {
    color: #475569;
}

body.light-mode .market-header h1 {
    color: #0f172a;
}

.market-selection-container {
    max-width: 1100px;
    margin: auto;
    padding: 40px 20px;
    text-align: center;
}

.market-header h1 {
    color: #ffffff;
    font-size: 42px;
    margin-bottom: 12px;
}

.market-header p {
    color: #94a3b8;
    margin-bottom: 40px;
    font-size: 16px;
}

.market-cards {
    display: flex;
    gap: 30px;
    justify-content: center;
    flex-wrap: wrap;
}

.market-card {
    background: rgba(255, 255, 255, 0.04);
    padding: 28px;
    width: 320px;
    border-radius: 24px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
    border: 1px solid rgba(148, 163, 184, 0.12);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
}

.market-card:hover {
    transform: translateY(-10px);
    border-color: rgba(56, 189, 248, 0.35);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.18);
}

.market-icon {
    font-size: 42px;
    margin-bottom: 18px;
}

.market-card h2 {
    margin-bottom: 14px;
    font-size: 24px;
}

.market-card p {
    color: #cbd5e1;
    line-height: 1.7;
}

.navbar {
    display: flex;
    justify-content: space-between;
    padding: 22px 30px;
    background: rgba(30, 41, 59, 0.95);
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
    backdrop-filter: blur(14px);
}

.logo {
    color: white;
    font-weight: 700;
    letter-spacing: 0.04em;
}

.profile-icon {
    cursor: pointer;
    font-size: 22px;
    padding: 12px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.06);
    transition: background 0.25s ease;
}

.profile-icon:hover {
    background: rgba(255, 255, 255, 0.14);
}

.profile-panel {
    position: fixed;
    top: 0;
    right: -340px;
    width: 320px;
    height: 100%;
    background: #111827;
    transition: right 0.3s ease;
    padding: 28px 24px;
    z-index: 1100;
    box-shadow: -14px 0 60px rgba(0, 0, 0, 0.35);
}

.profile-panel.active {
    right: 0;
}

.profile-panel .profile-header {
    margin-bottom: 30px;
}

.profile-panel h2 {
    margin: 0;
    font-size: 28px;
    color: #ffffff;
}

.profile-panel p {
    margin: 8px 0 0;
    color: #94a3b8;
    font-size: 14px;
}

.menu-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    margin: 10px 0;
    border-radius: 16px;
    cursor: pointer;
    background: rgba(255, 255, 255, 0.03);
    transition: background 0.25s ease;
    color: #e2e8f0;
}

.menu-item:hover {
    background: rgba(56, 189, 248, 0.15);
}

.menu-item span {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.menu-item a {
    color: inherit;
    text-decoration: none;
    width: 100%;
}

.submenu {
    display: none;
    margin-left: 6px;
}

.submenu.active {
    display: block;
}

.overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.45);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s ease, visibility 0.3s ease;
    z-index: 1050;
}

.overlay.active {
    opacity: 1;
    visibility: visible;
}

@media (max-width: 860px) {
    .market-cards {
        flex-direction: column;
        align-items: center;
    }

    .market-card {
        width: 100%;
        max-width: 520px;
    }

    .navbar {
        padding: 18px 20px;
    }
}
</style>
<!-- Navbar -->
<div class="navbar">
    <div class="logo">Trading Insights</div>
    <div class="profile-icon" onclick="togglePanel()">👤</div>
</div>

<!-- Slide Panel -->
<div id="panelOverlay" class="overlay" onclick="togglePanel()"></div>
<div id="profilePanel" class="profile-panel">

    <div class="profile-header">
        <h2><?php echo htmlspecialchars($username ?: 'Trader'); ?></h2>
        <p><?php echo htmlspecialchars($email ?: 'Email not available'); ?></p>
    </div>

    <div class="menu-item" onclick="toggleSettings()">
        <span>⚙️ Settings</span>
        <span id="settingsArrow">›</span>
    </div>

    <div id="settingsMenu" class="submenu">
        <div class="menu-item" onclick="toggleTheme()">
            <span>🎨 Toggle Theme</span>
            <span id="themeLabel">Dark</span>
        </div>
    </div>

    <a class="menu-item" href="https://mail.google.com/mail/?view=cm&fs=1&to=support@example.com&su=Support Request">
        <span>❓ Help / Support</span>
    </a>

    <a class="menu-item" href="../auth/logout.php" style="color:#fb7185;">
        <span>🚪 Logout</span>
    </a>

</div>
<div class="market-selection-container">

    <div class="market-header">
        <h1>Which markets are you trading?</h1>
        <p>Select a market to manage your trades and analyze performance.</p>
    </div>

    <div class="market-cards">

        <a href="indian_dashboard.php" class="market-card">
            <div class="market-icon">📈</div>
            <h2>Indian Stock Market</h2>
            <p>Track and analyze your Indian market trades with detailed insights</p>
            <div class="market-features">
              
            </div>
        </a>

        <a href="forex_dashboard.php" class="market-card">
            <div class="market-icon">💱</div>
            <h2>Forex Market</h2>
            <p>Record and evaluate your forex trades with structured performance analysis</p>
            <div class="market-features">
           
            </div>
        </a>

    </div>

</div>
<script>
function togglePanel() {
    const panel = document.getElementById('profilePanel');
    const overlay = document.getElementById('panelOverlay');
    panel.classList.toggle('active');
    overlay.classList.toggle('active');
}

function toggleSettings() {
    const menu = document.getElementById('settingsMenu');
    const arrow = document.getElementById('settingsArrow');
    menu.classList.toggle('active');
    arrow.textContent = menu.classList.contains('active') ? '˅' : '›';
}

function setTheme(theme) {
    document.body.classList.toggle('light-mode', theme === 'light');
    localStorage.setItem('theme', theme);
    const themeLabel = document.getElementById('themeLabel');
    if (themeLabel) {
        themeLabel.textContent = theme === 'light' ? 'Light' : 'Dark';
    }
}

function toggleTheme() {
    const nextTheme = document.body.classList.contains('light-mode') ? 'dark' : 'light';
    setTheme(nextTheme);
}

window.addEventListener('DOMContentLoaded', function () {
    const stored = localStorage.getItem('theme');
    const defaultTheme = stored === 'light' ? 'light' : 'dark';
    setTheme(defaultTheme);
});
</script>
<?php include("../templates/footer.php"); ?>
