
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("admin");

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT id, name, email, role
         FROM users
         WHERE name LIKE :search
            OR email LIKE :search
            OR role LIKE :search
         ORDER BY id DESC"
    );

    $stmt->execute([
        ":search" => "%" . $search . "%"
    ]);

} else {

    $stmt = $conn->query(
        "SELECT id, name, email, role
         FROM users
         ORDER BY id DESC"
    );

}

$users = $stmt->fetchAll();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<?php
$page_title = "Manage Users";
require "../includes/sidebar.php";
?>

<main class="main-content">

    <h1>Manage Users</h1>
    <p class="subtitle">View all registered users in the ATS.</p>

    <section class="content-card">

        <h2>Total Users: <?= count($users) ?></h2>

        <form method="GET">
            <input
                type="text"
                name="search"
                placeholder="Search name, email or role"
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit">Search</button>
            <a href="users.php">Clear</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($users as $user): ?>

                <tr>
                    <td><?= htmlspecialchars((string)$user["id"]) ?></td>
                    <td><?= htmlspecialchars($user["name"]) ?></td>
                    <td><?= htmlspecialchars($user["email"]) ?></td>
                    <td><?= htmlspecialchars($user["role"]) ?></td>
                </tr>

                <?php endforeach; ?>

            </tbody>
        </table>

    </section>

</main>

</body>
</html>
