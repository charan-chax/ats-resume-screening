
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$stmt = $conn->query(
    "SELECT j.*, u.name AS recruiter_name
     FROM jobs j
     JOIN users u ON j.recruiter_id = u.id
     WHERE j.is_active = 1
     ORDER BY j.created_at DESC"
);

$jobs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Jobs - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<main class="main-content" style="margin-left:0">

    <h1>Available Jobs</h1>

    <p class="subtitle">
        Explore job opportunities and apply using your resume.
    </p>

    <?php foreach ($jobs as $job): ?>

        <section class="content-card">

            <h2>
                <?= htmlspecialchars($job["job_title"]) ?>
            </h2>

            <p>
                <strong>Company:</strong>
                <?= htmlspecialchars($job["company_name"] ?? "") ?>
            </p>

            <p>
                <strong>Recruiter:</strong>
                <?= htmlspecialchars($job["recruiter_name"]) ?>
            </p>

            <br>

            <p>
                <strong>Description:</strong>
            </p>

            <p>
                <?= nl2br(htmlspecialchars($job["job_description"])) ?>
            </p>

            <br>

            <p>
                <strong>Required Skills:</strong>
                <?= htmlspecialchars($job["required_skills"]) ?>
            </p>

            <br>

            <a href="apply_job.php?job_id=<?= (int)$job["id"] ?>">
                Apply for this Job
            </a>

        </section>

    <?php endforeach; ?>

    <?php if (count($jobs) === 0): ?>
        <p>No jobs are currently available.</p>
    <?php endif; ?>

    <br>
    <a href="dashboard.php">Back to Dashboard</a>

</main>

</body>
</html>
