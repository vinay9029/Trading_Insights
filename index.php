<?php
session_start();

if (isset($_SESSION['user'])) {
    header('Location: dashboard/dashboard.php');
    exit();
}

include('templates/header.php');
?>

<div class="center-box">
    <h2>Trading Journal Analyzer</h2>
    <p style="color: #cbd5e1; text-align: center;">Sign in to manage trades, view profit, and analyze your win rate.</p>

    <div class="text-center" style="margin-top: 32px;">
        <a class="button" href="auth/login.php" style="width: auto; display: inline-block;">Login</a>
    </div>

    <div class="text-center" style="margin-top: 16px;">
        New here? <a href="auth/register.php">Create an account</a>
    </div>
</div>

<?php include('templates/footer.php'); ?>
