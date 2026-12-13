<?php
require_once "config/database.php";
require_once "includes/auth.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $role = $_POST["role"] ?? "candidate";

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid name and email address.";
    } elseif (!in_array($role, ["candidate", "recruiter"], true)) {
        $error = "Invalid user role.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {

        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (name, email, password, role)
                    VALUES (:name, :email, :password, :role)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":name" => $name,
                ":email" => $email,
                ":password" => $hashed_password,
                ":role" => $role
            ]);

            $success = "Registration successful! Please login.";

        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                $error = "This email address is already registered.";
            } else {
                error_log($e->getMessage());
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATS - Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="form-box">

        <h1>ATS Resume Screening</h1>
        <h2>Create Account</h2>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="success">
                <?= htmlspecialchars($success) ?>
                <a href="login.php">Login here</a>
            </p>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <label>Full Name</label>
            <input type="text" name="name" required
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

            <label>Email Address</label>
            <input type="email" name="email" required
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

            <label>Password</label>
            <input type="password" name="password"
                minlength="8" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password"
                minlength="8" required>

            <label>Register As</label>
            <select name="role" required>
                <option value="candidate">Candidate</option>
                <option value="recruiter">Recruiter</option>
            </select>

            <button type="submit">Register</button>

        </form>

        <p>Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>
</div>

</body>
</html>
