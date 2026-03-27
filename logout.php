<?php
session_start();

/* If user is logged in */
if (isset($_SESSION['email'])) {

    // Unset all session variables
    $_SESSION = [];

    // Destroy session cookie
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

    // Destroy session
    session_destroy();

    // Redirect to login page
    header("Location: index.php");
    exit();
}

/* If not logged in */
header("Location: index.php");
exit();
?>
