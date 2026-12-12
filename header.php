<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DUHIGURE MU MIRYANGO Application</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="site-header">
    <div class="header">
        <h2>DUHIGURE MU MIRYANGO Application</h2>
        <p>Family Performance Contract System</p>
    </div>
    <div class="navbar">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="objectives.php">Objectives</a>
        <a href="guide.php">User Guide</a>
        <?php if (isset($_SESSION['user_id'])) { ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php } else { ?>
            <a href="register.php">Register Family</a>
            <a href="login.php">Login</a>
        <?php } ?>
    </div>
</div>
<div class="container">
