
<?php

require_once "includes/auth.php";

require_login();

switch ($_SESSION["role"]) {

    case "candidate":
        header("Location: candidate/dashboard.php");
        exit;

    case "recruiter":
        header("Location: recruiter/dashboard.php");
        exit;

    case "admin":
        header("Location: admin/dashboard.php");
        exit;

    default:
        http_response_code(403);
        exit("Invalid user role.");
}

?>
