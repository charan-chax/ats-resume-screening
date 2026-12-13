
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

// 1. Available Jobs
$total_jobs = $conn->query(
    "SELECT COUNT(*) FROM jobs WHERE is_active = 1"
)->fetchColumn();

// 2. Total Applications
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM applications WHERE candidate_id = ?"
);
$stmt->execute([$user_id]);
$total_applications = (int)$stmt->fetchColumn();

// 3. Shortlisted Applications
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM job_match_results
     WHERE candidate_id = ?
     AND shortlist_status = 'Shortlisted'"
);
$stmt->execute([$user_id]);
$shortlisted = (int)$stmt->fetchColumn();

// 4. Withdrawn Applications
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM applications
     WHERE candidate_id = ? AND status = 'Withdrawn'"
);
$stmt->execute([$user_id]);
$withdrawn = (int)$stmt->fetchColumn();

// 5. Unread Notifications
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM notifications
     WHERE user_id = ? AND is_read = 0"
);
$stmt->execute([$user_id]);
$unread_notifications = (int)$stmt->fetchColumn();

// 6. Recent Applications
$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        j.job_title,
        j.company_name,
        a.status AS application_status,
        a.applied_at,
        m.match_percentage,
        m.matched_skills,
        m.missing_skills,
        m.shortlist_status
     FROM applications a
     INNER JOIN jobs j ON a.job_id = j.id
     LEFT JOIN job_match_results m ON a.id = m.application_id
     WHERE a.candidate_id = ?
     ORDER BY a.applied_at DESC
     LIMIT 10"
);

$stmt->execute([$user_id]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Candidate Dashboard - ATS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/candidate-dashboard.css">

</head>

<body>

<?php
$page_title = "Candidate Dashboard";
require "../includes/sidebar.php";
?>

<main class="main-content candidate-dashboard">

    <!-- Welcome Section -->

    <section class="candidate-welcome">

        <div>
            <span class="welcome-label">CANDIDATE PORTAL</span>

            <h1>
                Welcome, <?= htmlspecialchars($_SESSION["name"]) ?>!
            </h1>

            <p>
                Track your applications and take the next step in your career.
            </p>
        </div>

        <div class="welcome-icon">ATS</div>

    </section>

    <!-- Statistics -->

    <section class="candidate-stats">

        <div class="candidate-stat-card">
            <p>Available Jobs</p>
            <h2><?= (int)$total_jobs ?></h2>
            <a href="jobs.php">Explore jobs →</a>
        </div>

        <div class="candidate-stat-card">
            <p>My Applications</p>
            <h2><?= $total_applications ?></h2>
            <a href="my_applications.php">View applications →</a>
        </div>

        <div class="candidate-stat-card">
            <p>Shortlisted</p>
            <h2><?= $shortlisted ?></h2>
            <span class="stat-note">Application progress</span>
        </div>

        <div class="candidate-stat-card">
            <p>Withdrawn</p>
            <h2><?= $withdrawn ?></h2>
            <span class="stat-note">Withdrawn applications</span>
        </div>

        <div class="candidate-stat-card">
            <p>Unread Notifications</p>
            <h2><?= $unread_notifications ?></h2>
            <a href="notifications.php">View notifications →</a>
        </div>

    </section>

    <!-- Quick Actions -->

    <section class="candidate-panel">

        <div class="candidate-section-heading">
            <div>
                <h2>Quick Actions</h2>
                <p>Access your important candidate activities.</p>
            </div>
        </div>

        <div class="candidate-actions">

            <a href="jobs.php" class="candidate-action">
                <span class="action-icon">01</span>
                <span>
                    <strong>Browse Jobs</strong>
                    <small>Find available opportunities</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="my_applications.php" class="candidate-action">
                <span class="action-icon">02</span>
                <span>
                    <strong>My Applications</strong>
                    <small>Track your job applications</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="my_resumes.php" class="candidate-action">
                <span class="action-icon">03</span>
                <span>
                    <strong>My Resumes</strong>
                    <small>Manage your uploaded resumes</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="notifications.php" class="candidate-action">
                <span class="action-icon">04</span>
                <span>
                    <strong>Notifications</strong>
                    <small>Check your latest updates</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

            <a href="profile.php" class="candidate-action">
                <span class="action-icon">05</span>
                <span>
                    <strong>My Profile</strong>
                    <small>Manage your personal details</small>
                </span>
                <span class="action-arrow">→</span>
            </a>

        </div>

    </section>

    <!-- Application Tracking -->

    <section class="candidate-panel">

        <div class="candidate-section-heading">
            <div>
                <h2>My Application Tracking</h2>
                <p>Review your latest job application progress.</p>
            </div>

            <a href="my_applications.php" class="candidate-view-all">
                View All →
            </a>
        </div>

        <div class="candidate-table-wrapper">

            <table class="candidate-table">

                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Company</th>
                        <th>Application Status</th>
                        <th>Match %</th>
                        <th>Matched Skills</th>
                        <th>Missing Skills</th>
                        <th>Shortlist Status</th>
                        <th>Applied Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($applications) > 0): ?>

                    <?php foreach ($applications as $app): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($app["job_title"]) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($app["company_name"]) ?>
                            </td>

                            <td>
                                <span class="candidate-status">
                                    <?= htmlspecialchars($app["application_status"]) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($app["match_percentage"] !== null): ?>
                                    <strong>
                                        <?= number_format(
                                            (float)$app["match_percentage"], 2
                                        ) ?>%
                                    </strong>
                                <?php else: ?>
                                    Pending
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $app["matched_skills"] ?? "Not calculated"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $app["missing_skills"] ?? "Not calculated"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $app["shortlist_status"] ?? "Pending"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($app["applied_at"]) ?>
                            </td>

                            <td>
                                <a
                                    class="candidate-details-btn"
                                    href="application_details.php?id=<?= (int)$app["application_id"] ?>"
                                >
                                    Details
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="candidate-empty">
                            No applications yet. Browse available jobs to get started.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
