
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

$success = "";
$error = "";

// Get candidate information
$stmt = $conn->prepare(
    "SELECT name, email, created_at
     FROM users
     WHERE id = ? AND role = 'candidate'"
);

$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    exit("Candidate account not found.");
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        exit("Invalid request.");
    }

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($name === "" || $email === "") {
        $error = "Name and email are required.";

    } elseif (strlen($name) > 100) {
        $error = "Name must not exceed 100 characters.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $error = "Please enter a valid email address.";

    } else {

        // Check whether another account uses this email
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE email = ? AND id != ?
             LIMIT 1"
        );

        $check->execute([$email, $user_id]);

        if ($check->fetch()) {
            $error = "This email address is already registered.";

        } else {

            $update = $conn->prepare(
                "UPDATE users
                 SET name = ?, email = ?
                 WHERE id = ? AND role = 'candidate'"
            );

            $update->execute([
                $name,
                $email,
                $user_id
            ]);

            $_SESSION["name"] = $name;

            // Refresh displayed information
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            $success = "Profile updated successfully!";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>

        .content {
            padding: 25px;
        }

        .profile-card {
            background: white;
            padding: 25px;
            max-width: 600px;
            border-radius: 10px;
        }

        .profile-card label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        .profile-card input {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .profile-card button {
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
            margin-bottom: 15px;
        }

        .error {
            color: red;
            margin-bottom: 15px;
        }

    </style>

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <h2>My Profile</h2>

    <div class="profile-card">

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

            <label>Full Name</label>

            <input
                type="text"
                name="name"
                maxlength="100"
                value="<?= htmlspecialchars($user["name"]) ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                maxlength="150"
                value="<?= htmlspecialchars($user["email"]) ?>"
                required
            >

            <label>Account Created</label>

            <input
                type="text"
                value="<?= htmlspecialchars($user["created_at"]) ?>"
                readonly
            >

            <button type="submit">
                Update Profile
            </button>

        </form>

    </div>

</main>

</body>
</html>
