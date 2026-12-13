
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

$recruiterId = $_SESSION['user_id'];

// Get all applications and matching results
$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.applied_at,
        u.name AS candidate_name,
        j.id AS job_id,
        j.job_title,
        m.match_percentage,
        m.shortlist_status

    FROM applications a

    INNER JOIN jobs j
        ON j.id = a.job_id

    INNER JOIN users u
        ON u.id = a.candidate_id

    LEFT JOIN job_match_results m
        ON m.application_id = a.id

    WHERE j.recruiter_id = ?

    ORDER BY
        j.id ASC,
        m.match_percentage DESC,
        a.applied_at ASC"
);

$stmt->execute([$recruiterId]);

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate ranking separately for each job
$rankings = [];
$previousJob = null;
$previousPercentage = null;
$currentRank = 0;
$position = 0;

foreach ($applications as $application) {

    $jobId = $application['job_id'];

    if ($previousJob !== $jobId) {
        $currentRank = 0;
        $position = 0;
        $previousPercentage = null;
        $previousJob = $jobId;
    }

    $position++;

    if ($application['match_percentage'] === null) {
        $application['rank'] = 'Pending';
    } else {

        $percentage = (float)$application['match_percentage'];

        if ($previousPercentage === null ||
            $percentage !== $previousPercentage) {

            $currentRank = $position;
        }

        $application['rank'] = $currentRank;
        $previousPercentage = $percentage;
    }

    $rankings[] = $application;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Candidate Ranking - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<main class="main-content" style="margin-left:0">

    <h1>Automatic Candidate Ranking</h1>

    <p>
        Candidates are ranked according to their
        resume matching percentage for each job.
    </p>

    <?php if (empty($rankings)): ?>

        <h2>No Applications Available</h2>

        <p>Candidate applications will appear here.</p>

    <?php else: ?>

        <?php
        $displayedJob = null;
        ?>

        <?php foreach ($rankings as $candidate): ?>

            <?php if ($displayedJob !== $candidate['job_id']): ?>

                <?php
                $displayedJob = $candidate['job_id'];
                ?>

                <h2>
                    Job:
                    <?= htmlspecialchars(
                        $candidate['job_title'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h2>

                <table border="1"
                       cellpadding="10"
                       cellspacing="0"
                       width="100%">

                    <tr>
                        <th>Rank</th>
                        <th>Candidate</th>
                        <th>Match %</th>
                        <th>Shortlist Status</th>
                    </tr>

            <?php endif; ?>

            <tr>

                <td>
                    <?= htmlspecialchars(
                        (string)$candidate['rank'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </td>

                <td>
                    <?= htmlspecialchars(
                        $candidate['candidate_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </td>

                <td>
                    <?php if ($candidate['match_percentage'] !== null): ?>

                        <?= number_format(
                            (float)$candidate['match_percentage'],
                            2
                        ) ?>%

                    <?php else: ?>

                        Pending

                    <?php endif; ?>
                </td>

                <td>
                    <?= htmlspecialchars(
                        $candidate['shortlist_status'] ?? 'Pending',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </td>

            </tr>

        <?php endforeach; ?>

        </table>

    <?php endif; ?>

    <br>

    <a href="dashboard.php">
        Back to Recruiter Dashboard
    </a>

</main>

</body>
</html>
