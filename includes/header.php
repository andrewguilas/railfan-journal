<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id']) && !isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

$pageTitle = $pageTitle ?? 'Railfan Journal';
$encyclopediaManageLinks = [
    'railroads' => ['/encyclopedia/manage.php?entity=railroad', 'Manage Railroads'],
    'manufacturers' => ['/encyclopedia/manage.php?entity=manufacturer', 'Manage Manufacturers'],
    'models' => ['/encyclopedia/manage.php?entity=model', 'Manage Equipment Models'],
    'equipment' => ['/encyclopedia/manage.php?entity=equipment', 'Manage Equipment'],
    'stations' => ['/encyclopedia/manage-routes.php?entity=station', 'Manage Stations'],
    'routes' => ['/encyclopedia/manage-routes.php?entity=service', 'Manage Routes'],
];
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
                <a href="/encyclopedia/index.php">Encyclopedia</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="/account/register.php">Register</a>
                    <a href="/account/login.php">Log in</a>
                <?php else: ?>
                    <a href="/account/index.php">My Journal</a>
                    <span>
                        Logged in as <?= htmlspecialchars($_SESSION['username'] ?? 'Account', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <form class="logout-form" method="post" action="/account/logout.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <button type="submit">Log out</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
        <?php if (isset($encyclopediaSection)): ?>
            <nav class="encyclopedia-nav" aria-label="Encyclopedia navigation">
                <a href="/encyclopedia/railroads.php"<?php if ($encyclopediaSection === 'railroads'): ?> aria-current="page"<?php endif; ?>>Railroads</a>
                <a href="/encyclopedia/manufacturers.php"<?php if ($encyclopediaSection === 'manufacturers'): ?> aria-current="page"<?php endif; ?>>Manufacturers</a>
                <a href="/encyclopedia/models.php"<?php if ($encyclopediaSection === 'models'): ?> aria-current="page"<?php endif; ?>>Equipment Models</a>
                <a href="/encyclopedia/equipment.php"<?php if ($encyclopediaSection === 'equipment'): ?> aria-current="page"<?php endif; ?>>Equipment</a>
                <a href="/encyclopedia/stations.php"<?php if ($encyclopediaSection === 'stations'): ?> aria-current="page"<?php endif; ?>>Stations</a>
                <a href="/encyclopedia/routes.php"<?php if ($encyclopediaSection === 'routes'): ?> aria-current="page"<?php endif; ?>>Routes</a>
            </nav>
        <?php endif; ?>
    </header>
    <main class="site-main">
        <?php if ($flashMessage !== ''): ?>
            <p class="form-message form-message--success" role="status">
                <?= htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <?php if (
            isset($_SESSION['user_id'], $encyclopediaSection)
            && isset($encyclopediaManageLinks[$encyclopediaSection])
        ): ?>
            <p class="page-action">
                <a class="button-link" href="<?= htmlspecialchars($encyclopediaManageLinks[$encyclopediaSection][0], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($encyclopediaManageLinks[$encyclopediaSection][1], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </p>
        <?php endif; ?>
