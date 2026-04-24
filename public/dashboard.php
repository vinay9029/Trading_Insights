<?php
include("C:\\xampp\\htdocs\\trading_app\\auth\\auth_check.php");
echo "session started";

?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body {
            margin: 0;
            font-family: Arial;
            background: #0f172a;
            color: white;
        }

        .sidebar {
            width: 220px;
            height: 100vh;
            background: #1e293b;
            position: fixed;
            padding: 20px;
        }

        .sidebar h2 {
            color: #38bdf8;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            margin: 15px 0;
            padding: 10px;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #334155;
        }

        .main {
            margin-left: 240px;
            padding: 20px;
        }

        .card {
            background: #1e293b;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .card:hover {
            transform: scale(1.03);
            background: #334155;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .logout {
            position: absolute;
            bottom: 20px;
            width: 80%;
            background: #ef4444;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>Trading App</h2>

    <a href="#">Dashboard</a>
    <a href="#">My Trades</a>
    <a href="#">Analytics</a>
    <a href="#">Settings</a>
    <a href="#">Profile</a>
    <a class="logout" href="../auth/logout.php">Logout</a>
</div>

<div class="main">
    <h1>Welcome 🔥</h1>

    <div class="grid">
        <div class="card">
            <h3>Total Trades</h3>
            <p>24</p>
        </div>

        <div class="card">
            <h3>Profit</h3>
            <p>₹12,500</p>
        </div>

        <div class="card">
            <h3>Loss</h3>
            <p>₹3,200</p>
        </div>
    </div>

    <div class="card">
        <h3>Recent Activity</h3>
        <p>Coming soon...</p>
    </div>
</div>

</body>
</html>