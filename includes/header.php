<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'Railfan Journal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="site-header__content">
            <a class="site-title" href="/index.php">Railfan Journal</a>
            <nav aria-label="Main navigation">
                <a href="/index.php">Home</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="/account/register.php">Register</a>
                    <a href="/account/login.php">Sign in</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="site-main">
