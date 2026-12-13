
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("admin");

// User Statistics

$total_users = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$total_candidates = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'candidate'"
)->fetchColumn();

$total_recruiters = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'recruiter'"
)->fetchColumn();

// Job Statistics

$total_jobs = $conn->query(
    "SELECT COUNT(*) FROM jobs"
)->fetchColumn();

$active_jobs = $conn->query(
    "SELECT COUNT(*) FROM jobs WHERE is_active = 1"
)->fetchColumn();

// Application Statistics

$total_applications = $conn->query(
    "SELECT COUNT(*) FROM applications"
)->fetchColumn();

$total_shortlisted = $conn->query(
    "SELECT COUNT(*) FROM job_match_results
     WHERE shortlist_status = 'Shortlisted'"
)->fetchColumn();

// Recent Applications

$stmt = $conn->query(
    "SELECT
        applications.id,
        candidate.name AS candidate_name,
        jobs.job_title,
        applications.status,
        applications.applied_at
     FROM applications
     INNER JOIN users AS candidate
        ON applications.candidate_id = candidate.id
     INNER JOIN jobs
        ON applications.job_id = jobs.id
     ORDER BY applications.applied_at DESC
     LIMIT 5"
);

$recent_applications = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - ATS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<?php
$page_title = "Admin Dashboard";
require "../includes/sidebar.php";
?>

<main class="main-content">

    <h1>Welcome, <?= htmlspecialchars($_SESSION["name"]) ?>!</h1>

    <p class="subtitle">
        System administration overview.
    </p>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Users</h3>
            <p><?= $total_users ?></p>
        </div>

        <div class="stat-card">
            <h3>Candidates</h3>
            <p><?= $total_candidates ?></p>
        </div>

        <div class="stat-card">
            <h3>Recruiters</h3>
            <p><?= $total_recruiters ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Jobs</h3>
            <p><?= $total_jobs ?></p>
        </div>

        <div class="stat-card">
            <h3>Active Jobs</h3>
            <p><?= $active_jobs ?></p>
        </div>

        <div class="stat-card">
            <h3>Applications</h3>
            <p><?= $total_applications ?></p>
        </div>

        <div class="stat-card">
            <h3>Shortlisted Candidates</h3>
            <p><?= $total_shortlisted ?></p>
        </div>

    </div>

    <section class="content-card">

        <h2>Recent Applications</h2>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Candidate</th>
                    <th>Job Title</th>
                    <th>Status</th>
                    <th>Applied At</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($recent_applications) > 0): ?>

                    <?php foreach ($recent_applications as $application): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars((string)$application["id"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($application["candidate_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($application["job_title"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($application["status"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($application["applied_at"]) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No applications found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

    <section class="content-card">

        <h2>System Overview</h2>

        <p>
            Monitor users, recruiters, job posts, applications
            and candidate shortlisting.
        </p>

    </section>

</main>

</body>
</html>
