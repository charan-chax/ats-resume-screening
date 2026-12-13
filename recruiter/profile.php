
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

// Fetch recruiter details
$stmt = $conn->prepare(
    "SELECT name, email, created_at
     FROM users
     WHERE id = ? AND role = 'recruiter'"
);

$stmt->execute([$user_id]);
$recruiter = $stmt->fetch();

if (!$recruiter) {
    exit("Recruiter account not found.");
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !isset($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        exit("Invalid security token.");
    }

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($name === "" || $email === "") {

        $message = "All fields are required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        // Check duplicate email
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE email = ? AND id != ?"
        );

        $check->execute([$email, $user_id]);

        if ($check->fetch()) {

            $message = "This email address is already registered.";
            $message_type = "error";

        } else {

            try {

                $update = $conn->prepare(
                    "UPDATE users
                     SET name = ?, email = ?
                     WHERE id = ? AND role = 'recruiter'"
                );

                $update->execute([
                    $name,
                    $email,
                    $user_id
                ]);

                $_SESSION["name"] = $name;

                $recruiter["name"] = $name;
                $recruiter["email"] = $email;

                $message = "Profile updated successfully.";
                $message_type = "success";

            } catch (PDOException $e) {

                error_log("Recruiter profile error: " . $e->getMessage());

                $message = "Unable to update profile. Please try again.";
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

    <title>Recruiter Profile - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "Recruiter Profile";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>My Profile</h1>

    <p class="subtitle">
        Manage your recruiter account information.
    </p>

    <section class="content-card">

        <h2>Profile Information</h2>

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

            <label>Full Name</label>

            <input
                type="text"
                name="name"
                value="<?= htmlspecialchars($recruiter["name"]) ?>"
                required
                maxlength="100"
            >

            <br><br>

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($recruiter["email"]) ?>"
                required
                maxlength="150"
            >

            <br><br>

            <label>Account Created</label>

            <p>
                <?= htmlspecialchars($recruiter["created_at"]) ?>
            </p>

            <br>

            <button type="submit">
                Update Profile
            </button>

        </form>

    </section>

</main>

</body>
</html>
