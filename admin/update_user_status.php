
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("admin");

// Allow POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: users.php");
    exit;
}

// Verify CSRF token
if (!hash_equals(
    $_SESSION["csrf_token"],
    $_POST["csrf_token"] ?? ""
)) {
    die("Invalid request. Please refresh the page.");
}

// Get submitted values
$user_id = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
$new_status = $_POST["new_status"] ?? "";

// Validate input
if (!$user_id || !in_array($new_status, ["Active", "Inactive"], true)) {
    die("Invalid user details.");
}

// Prevent changing the logged-in admin account
if ($user_id === (int)$_SESSION["user_id"]) {
    die("You cannot change your own account status.");
}

// Prevent changing another admin account
$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ?"
);

$stmt->execute([$user_id]);

$user = $stmt->fetch();

if (!$user || $user["role"] === "admin") {
    die("User not found or action not permitted.");
}

// Update account status
$stmt = $conn->prepare(
    "UPDATE users
     SET account_status = ?
     WHERE id = ?"
);

$stmt->execute([$new_status, $user_id]);

// Return to Manage Users
header("Location: users.php");
exit;

?>
