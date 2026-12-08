<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken)
    || !isset($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    http_response_code(403);
    exit('Invalid form token. Return to the website and try again.');
}

$_SESSION = [];
session_regenerate_id(true);
$_SESSION['flash_message'] = 'You are logged out.';
header('Location: /index.php');
exit;
