
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function require_login() {

    if (!isset($_SESSION["user_id"])) {
        header("Location: /ats_resume_screening/login.php");
        exit;
    }

}

function require_role($role) {

    require_login();

    if ($_SESSION["role"] !== $role) {
        http_response_code(403);
        exit("Access denied.");
    }

}

?>
