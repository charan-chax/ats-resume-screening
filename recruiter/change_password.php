
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF validation
    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !isset($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        exit("Invalid security token.");
    }

    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if (
        $current_password === "" ||
        $new_password === "" ||
        $confirm_password === ""
    ) {

        $message = "All fields are required.";
        $message_type = "error";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "New password and confirmation do not match.";
        $message_type = "error";

    } else {

        // Fetch current password
        $stmt = $conn->prepare(
            "SELECT password
             FROM users
             WHERE id = ? AND role = 'recruiter'"
        );

        $stmt->execute([$user_id]);

        $user = $stmt->fetch();

        if (!$user || !password_verify(
            $current_password,
            $user["password"]
        )) {

            $message = "Current password is incorrect.";
            $message_type = "error";

        } elseif (password_verify(
            $new_password,
            $user["password"]
        )) {

            $message = "New password must be different from current password.";
            $message_type = "error";

        } else {

            try {

                $hashed_password = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $update = $conn->prepare(
                    "UPDATE users
                     SET password = ?
                     WHERE id = ? AND role = 'recruiter'"
                );

                $update->execute([
                    $hashed_password,
                    $user_id
                ]);

                $message = "Password changed successfully.";
                $message_type = "success";

            } catch (PDOException $e) {

                error_log("Recruiter password update error: " . $e->getMessage());

                $message = "Unable to change password. Please try again.";
                $message_type = "error";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Change Password - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "Change Password";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>Change Password</h1>

    <p class="subtitle">
        Update your recruiter account password securely.
    </p>

    <section class="content-card">

        <h2>Password Information</h2>

        <?php if ($message !== ""): ?>

            <p style="color: <?= $message_type === "success" ? "green" : "red" ?>;">
                <?= htmlspecialchars($message) ?>
            </p>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <label>Current Password</label>

            <input
                type="password"
                name="current_password"
                required
            >

            <br><br>

            <label>New Password</label>

            <input
                type="password"
                name="new_password"
                minlength="8"
                required
            >

            <br><br>

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >

            <br><br>

            <button type="submit">
                Change Password
            </button>

        </form>

    </section>

</main>

</body>
</html>
