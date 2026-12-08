<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Create Account - Railfan Journal';
$errors = [];
$successMessage = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors[] = 'Your form session expired. Please try again.';
    }

    $usernameInput = $_POST['username'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (!is_string($username) || !preg_match('/\A[A-Za-z0-9_]{3,50}\z/', $username)) {
        $errors[] = 'Username must be 3 to 50 characters using letters, numbers, or underscores.';
    }

    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 128) {
        $errors[] = 'Password must be between 8 and 128 characters.';
    }

    if (!is_string($passwordConfirmation) || $password !== $passwordConfirmation) {
        $errors[] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $pdo = require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
                . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';
            $statement = $pdo->prepare(
                'INSERT INTO User (username, password_hash) VALUES (:username, :password_hash)'
            );
            $statement->execute([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            $successMessage = 'Account created. You can now sign in.';
            $username = '';
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That username is already taken.';
            } else {
                error_log('Account registration failed: ' . $exception->getMessage());
                $errors[] = 'We could not create your account right now. Please try again later.';
            }
        }
    }
}

require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section class="account-form">
    <h1>Create an account</h1>
    <p>Register to keep your railfan journal private to your account.</p>

    <?php if ($successMessage !== ''): ?>
        <p class="form-message form-message--success" role="status">
            <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="form-message form-message--error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/account/register.php">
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
            minlength="3"
            maxlength="50"
            pattern="[A-Za-z0-9_]{3,50}"
            autocomplete="username"
            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
            required
        >
        <p class="form-help">Use 3 to 50 letters, numbers, or underscores.</p>

        <label for="password">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            minlength="8"
            maxlength="128"
            autocomplete="new-password"
            required
        >
        <p class="form-help">Use at least 8 characters.</p>

        <label for="password_confirmation">Confirm password</label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            minlength="8"
            maxlength="128"
            autocomplete="new-password"
            required
        >

        <button type="submit">Create account</button>
    </form>
</section>
<?php
require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
