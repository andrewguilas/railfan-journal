<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Log In - Railfan Journal';
$errorMessage = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $usernameInput = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errorMessage = 'Your form session expired. Please try again.';
    } elseif (!is_string($password) || $username === '') {
        $errorMessage = 'Enter your username and password.';
    } else {
        try {
            $pdo = require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
                . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';
            $statement = $pdo->prepare(
                'SELECT user_id, username, password_hash FROM User WHERE username = :username'
            );
            $statement->execute(['username' => $username]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['flash_message'] = 'You are logged in.';
                header('Location: /index.php');
                exit;
            } else {
                $errorMessage = 'Username or password is incorrect.';
            }
        } catch (PDOException $exception) {
            error_log('Account login failed: ' . $exception->getMessage());
            $errorMessage = 'We could not log you in right now. Please try again later.';
        }
    }
}

require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section class="account-form">
    <h1>Log in</h1>
    <p>Log in to access your personal railfan journal.</p>

    <?php if ($errorMessage !== ''): ?>
        <p class="form-message form-message--error" role="alert">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="post" action="/account/login.php">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="username">Username</label>
        <input
            id="username"
            name="username"
            type="text"
            maxlength="50"
            autocomplete="username"
            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="password">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            maxlength="128"
            autocomplete="current-password"
            required
        >

        <button type="submit">Log in</button>
    </form>
</section>
<?php
require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
