<?php

require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
    http_response_code(403);
    exit("Invalid request.");
}

$_SESSION = [];

session_destroy();

header("Location: login.php");
exit;

?>
