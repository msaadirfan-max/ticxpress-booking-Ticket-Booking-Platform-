<?php
session_start();

// Unset all session variables
$_SESSION = [];

// Destroying session
session_destroy();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to index page
header("Location: index.html");
exit();
?>