
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM jobs WHERE recruiter_id = ?"
);
$stmt->execute([$user_id]);
$total_jobs = $stmt->fetchColumn();

$stmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM applications a
     JOIN jobs j ON a.job_id = j.id
     WHERE j.recruiter_id = ?"
);
$stmt->execute([$user_id]);
$total_applications = $stmt->fetchColumn();

$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT a.candidate_id)
     FROM applications a
     JOIN jobs j ON a.job_id = j.id
     WHERE j.recruiter_id = ?"
);
$stmt->execute([$user_id]);
$total_candidates = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recruiter Dashboard - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<?php
$page_title = "Recruiter Dashboard";
require "../includes/sidebar.php";
?>

<main class="main-content">

    <h1>Welcome, <?= htmlspecialchars($_SESSION["name"]) ?>!</h1>
    <p class="subtitle">Manage your recruitment activities.</p>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>My Job Posts</h3>
            <p><?= $total_jobs ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Applications</h3>
            <p><?= $total_applications ?></p>
        </div>

        <div class="stat-card">
            <h3>Unique Candidates</h3>
            <p><?= $total_candidates ?></p>
        </div>

    </div>

    <section class="content-card">
        <h2>Recruitment Overview</h2>
        <p>Your job posts and candidate applications will appear here.</p>
        <p>The next module will allow you to create and manage job vacancies.</p>
    </section>

</main>

</body>
</html>
