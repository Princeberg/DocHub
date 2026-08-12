<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// $isLoggedIn = isset($_SESSION['user_id']);

$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '../index.html';
$redirect = htmlspecialchars($redirect);
header('Location: ' . $redirect);
exit;
?>