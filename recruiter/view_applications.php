
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

$recruiterId = $_SESSION['user_id'];

// Get applications belonging to this recruiter
$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        a.candidate_id,
        a.job_id,
        a.resume_path,
        a.status,
        a.applied_at,

        u.name AS candidate_name,
        u.email AS candidate_email,

        j.job_title,

        r.original_name,
        r.id AS resume_id,
        r.extraction_status,

        m.match_percentage,
        m.matched_skills,
        m.missing_skills,
        m.total_required,
        m.total_matched

     FROM applications a

     JOIN jobs j
        ON j.id = a.job_id

     JOIN users u
        ON u.id = a.candidate_id

     LEFT JOIN resumes r
        ON r.file_path = a.resume_path
        AND r.candidate_id = a.candidate_id

     LEFT JOIN job_match_results m
        ON m.application_id = a.id

     WHERE j.recruiter_id = ?

     ORDER BY a.applied_at DESC"
);

$stmt->execute([$recruiterId]);

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>View Applications - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "View Applications";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>Candidate Applications</h1>

    <p class="subtitle">
        Review candidate profiles and resume matching results.
    </p>

    <?php if (count($applications) > 0): ?>

        <?php foreach ($applications as $application): ?>

            <section class="content-card">

                <h2>
                    <?= htmlspecialchars(
                        $application['candidate_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h2>

                <p>
                    <strong>Application ID:</strong>
                    <?= (int)$application['application_id'] ?>
                </p>

                <p>
                    <strong>Email:</strong>

                    <?= htmlspecialchars(
                        $application['candidate_email'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>Job:</strong>

                    <?= htmlspecialchars(
                        $application['job_title'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>Resume:</strong>

                    <?= htmlspecialchars(
                        $application['original_name'] ?? 'Resume not found',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>Application Status:</strong>

                    <?= htmlspecialchars(
                        $application['status'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>Applied Date:</strong>

                    <?= htmlspecialchars(
                        $application['applied_at'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <hr>

                <h3>Resume Matching Result</h3>

                <?php if ($application['match_percentage'] !== null): ?>

                    <h2 style="color:green">

                        <?= number_format(
                            (float)$application['match_percentage'],
                            2
                        ) ?>%

                    </h2>

                    <p>
                        <strong>Matched Skills:</strong>

                        <?= htmlspecialchars(
                            $application['matched_skills'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Missing Skills:</strong>

                        <?= htmlspecialchars(
                            $application['missing_skills'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Skills Matched:</strong>

                        <?= (int)$application['total_matched'] ?>
                        /
                        <?= (int)$application['total_required'] ?>

                    </p>

                <?php else: ?>

                    <p>Matching has not been calculated yet.</p>

                <?php endif; ?>

                <hr>

                <h3>Candidate Profile</h3>

                <a href="candidate_details.php?application_id=<?= (int)$application['application_id'] ?>">
                    View Candidate Details
                </a>

                <br><br>

                <?php if (
                    $application['resume_id'] &&
                    $application['extraction_status'] === 'success'
                ): ?>

                    <form method="POST"
                          action="calculate_match.php">

                        <input
                            type="hidden"
                            name="application_id"
                            value="<?= (int)$application['application_id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION['csrf_token'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                        <button type="submit">
                            Calculate Match
                        </button>

                    </form>

                <?php else: ?>

                    <p style="color:red">
                        Resume extraction is required before matching.
                    </p>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <section class="content-card">

            <h2>No Applications Yet</h2>

            <p>
                Candidates' applications will appear here.
            </p>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
