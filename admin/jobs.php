
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("admin");

$stmt = $conn->query(
    "SELECT
        jobs.id,
        jobs.job_title,
        jobs.company_name,
        jobs.is_active,
        jobs.created_at,
        users.name AS recruiter_name
     FROM jobs
     INNER JOIN users
        ON jobs.recruiter_id = users.id
     ORDER BY jobs.id DESC"
);

$jobs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<?php
$page_title = "Manage Jobs";
require "../includes/sidebar.php";
?>

<main class="main-content">

    <h1>Manage Jobs</h1>
    <p class="subtitle">View all jobs posted by recruiters.</p>

    <section class="content-card">

        <h2>Total Jobs: <?= count($jobs) ?></h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Job Title</th>
                    <th>Company</th>
                    <th>Recruiter</th>
                    <th>Status</th>
                    <th>Created At</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($jobs as $job): ?>

                <tr>
                    <td><?= htmlspecialchars((string)$job["id"]) ?></td>

                    <td><?= htmlspecialchars($job["job_title"]) ?></td>

                    <td><?= htmlspecialchars($job["company_name"]) ?></td>

                    <td><?= htmlspecialchars($job["recruiter_name"]) ?></td>

                    <td>
                        <?= $job["is_active"] ? "Active" : "Inactive" ?>
                    </td>

                    <td><?= htmlspecialchars($job["created_at"]) ?></td>
                </tr>

                <?php endforeach; ?>

            </tbody>
        </table>

    </section>

</main>

</body>
</html>
