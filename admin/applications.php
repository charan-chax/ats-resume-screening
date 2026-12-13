
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("admin");

$stmt = $conn->query(
    "SELECT
        applications.id,
        candidate.name AS candidate_name,
        jobs.job_title,
        jobs.company_name,
        applications.resume_path,
        applications.status,
        applications.applied_at
     FROM applications
     INNER JOIN users AS candidate
        ON applications.candidate_id = candidate.id
     INNER JOIN jobs
        ON applications.job_id = jobs.id
     ORDER BY applications.applied_at DESC"
);

$applications = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<?php
$page_title = "Manage Applications";
require "../includes/sidebar.php";
?>

<main class="main-content">

    <h1>Manage Applications</h1>
    <p class="subtitle">View all candidate job applications.</p>

    <section class="content-card">

        <h2>Total Applications: <?= count($applications) ?></h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Candidate</th>
                    <th>Job Title</th>
                    <th>Company</th>
                    <th>Resume</th>
                    <th>Status</th>
                    <th>Applied At</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($applications as $application): ?>

                <tr>
                    <td><?= htmlspecialchars((string)$application["id"]) ?></td>

                    <td><?= htmlspecialchars($application["candidate_name"]) ?></td>

                    <td><?= htmlspecialchars($application["job_title"]) ?></td>

                    <td><?= htmlspecialchars($application["company_name"]) ?></td>

                    <td><?= htmlspecialchars(basename($application["resume_path"])) ?></td>

                    <td><?= htmlspecialchars($application["status"]) ?></td>

                    <td><?= htmlspecialchars($application["applied_at"]) ?></td>
                </tr>

                <?php endforeach; ?>

            </tbody>
        </table>

    </section>

</main>

</body>
</html>
