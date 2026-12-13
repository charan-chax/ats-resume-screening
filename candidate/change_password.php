
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF validation
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        exit("Invalid request.");
    }

    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Get current password hash
    $stmt = $conn->prepare(
        "SELECT password FROM users
         WHERE id = ? AND role = 'candidate'"
    );

    $stmt->execute([$user_id]);

    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user["password"])) {

        $error = "Current password is incorrect.";

    } elseif (strlen($new_password) < 8) {

        $error = "New password must contain at least 8 characters.";

    } elseif ($new_password !== $confirm_password) {

        $error = "New password and confirmation do not match.";

    } elseif ($current_password === $new_password) {

        $error = "New password must be different from current password.";

    } else {

        // Hash the new password
        $hashed_password = password_hash(
            $new_password,
            PASSWORD_DEFAULT
        );

        // Update database
        $update = $conn->prepare(
            "UPDATE users
             SET password = ?
             WHERE id = ? AND role = 'candidate'"
        );

        $update->execute([
            $hashed_password,
            $user_id
        ]);

        $success = "Password changed successfully!";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>

        .content {
            padding: 25px;
        }

        .password-card {
            background: white;
            padding: 25px;
            max-width: 500px;
            border-radius: 10px;
        }

        .password-card label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        .password-card input {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .password-card button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #243b55;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .success {
            color: green;
        }

        .error {
            color: red;
        }

    </style>

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <h2>Change Password</h2>

    <div class="password-card">

        <?php if ($success): ?>
            <p class="success">
                <?= htmlspecialchars($success) ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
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
                autocomplete="current-password"
                required
            >

            <label>New Password</label>

            <input
                type="password"
                name="new_password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Change Password
            </button>

        </form>

    </div>

</main>

</body>
</html>
