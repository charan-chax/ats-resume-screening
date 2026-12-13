
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

$recruiterId = $_SESSION['user_id'];

// Validate application ID
$applicationId = filter_input(
    INPUT_GET,
    'application_id',
    FILTER_VALIDATE_INT
);

if (!$applicationId) {
    exit("Invalid application ID.");
}

// Fetch candidate details only for this recruiter's job
$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.applied_at,

        u.id AS candidate_id,
        u.name AS candidate_name,
        u.email AS candidate_email,
        u.created_at AS account_created,

        j.job_title,
        j.company_name,

        r.id AS resume_id,
        r.original_name,
        r.file_size,
        r.extraction_status,
        r.extracted_text,

        m.match_percentage,
        m.matched_skills,
        m.missing_skills,
        m.total_required,
        m.total_matched,
        m.shortlist_status

     FROM applications a

     INNER JOIN jobs j
        ON j.id = a.job_id

     INNER JOIN users u
        ON u.id = a.candidate_id

     LEFT JOIN resumes r
        ON r.file_path = a.resume_path
        AND r.candidate_id = a.candidate_id

     LEFT JOIN job_match_results m
        ON m.application_id = a.id

     WHERE a.id = ?
       AND j.recruiter_id = ?"
);

$stmt->execute([
    $applicationId,
    $recruiterId
]);

$candidate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$candidate) {
    http_response_code(404);
    exit("Candidate not found or access denied.");
}

// Fetch detected skills
$skills = [];

if ($candidate['resume_id']) {

    $skillStmt = $conn->prepare(
        "SELECT s.skill_name

         FROM resume_skills rs

         INNER JOIN skills s
            ON s.id = rs.skill_id

         WHERE rs.resume_id = ?

         ORDER BY s.skill_name"
    );

    $skillStmt->execute([
        $candidate['resume_id']
    ]);

    $skills = $skillStmt->fetchAll(PDO::FETCH_COLUMN);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Candidate Details - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "Candidate Details";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>Candidate Details</h1>

    <p class="subtitle">
        Complete applicant information and resume analysis.
    </p>

    <!-- Candidate Information -->

    <section class="content-card">

        <h2>Personal Information</h2>

        <p>
            <strong>Candidate ID:</strong>
            <?= (int)$candidate['candidate_id'] ?>
        </p>

        <p>
            <strong>Name:</strong>
            <?= htmlspecialchars($candidate['candidate_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars($candidate['candidate_email']) ?>
        </p>

        <p>
            <strong>Account Created:</strong>
            <?= htmlspecialchars($candidate['account_created']) ?>
        </p>

    </section>

    <!-- Application Information -->

    <section class="content-card">

        <h2>Application Information</h2>

        <p>
            <strong>Application ID:</strong>
            <?= (int)$candidate['application_id'] ?>
        </p>

        <p>
            <strong>Job Title:</strong>
            <?= htmlspecialchars($candidate['job_title']) ?>
        </p>

        <p>
            <strong>Company:</strong>
            <?= htmlspecialchars($candidate['company_name']) ?>
        </p>

        <p>
            <strong>Application Status:</strong>
            <?= htmlspecialchars($candidate['application_status']) ?>
        </p>

        <p>
            <strong>Applied Date:</strong>
            <?= htmlspecialchars($candidate['applied_at']) ?>
        </p>

    </section>

    <!-- Resume Information -->

    <section class="content-card">

        <h2>Resume Information</h2>

        <?php if ($candidate['resume_id']): ?>

            <p>
                <strong>Resume:</strong>
<?= htmlspecialchars($candidate['original_name']) ?>

<br><br>

<a href="download_candidate_resume.php?resume_id=<?= (int)$candidate['resume_id'] ?>"
   class="btn btn-primary">

    Download Candidate Resume

</a>
            </p>

            <p>
                <strong>File Size:</strong>
                <?= number_format(
                    (int)$candidate['file_size'] / 1024,
                    2
                ) ?> KB
            </p>

            <p>
                <strong>Extraction Status:</strong>
                <?= htmlspecialchars($candidate['extraction_status']) ?>
            </p>

            <?php if ($candidate['extraction_status'] === 'success'): ?>

                <p style="color:green;">
                    Resume text extracted successfully.
                </p>

            <?php else: ?>

                <p style="color:red;">
                    Resume text extraction is not successful.
                </p>

            <?php endif; ?>

        <?php else: ?>

            <p>Resume record not found.</p>

        <?php endif; ?>

    </section>

    <!-- Detected Skills -->

    <section class="content-card">

        <h2>Detected Candidate Skills</h2>

        <?php if (count($skills) > 0): ?>

            <ul>

                <?php foreach ($skills as $skill): ?>

                    <li>
                        <?= htmlspecialchars($skill) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        <?php else: ?>

            <p>No skills detected from this resume.</p>

        <?php endif; ?>

    </section>

    <!-- Matching Results -->

    <section class="content-card">

        <h2>Resume Matching Results</h2>

        <?php if ($candidate['match_percentage'] !== null): ?>

            <h2 style="color:green;">

                <?= number_format(
                    (float)$candidate['match_percentage'],
                    2
                ) ?>%

            </h2>

            <p>
                <strong>Matched Skills:</strong>
                <?= htmlspecialchars($candidate['matched_skills'] ?? '') ?>
            </p>

            <p>
                <strong>Missing Skills:</strong>
                <?= htmlspecialchars($candidate['missing_skills'] ?? '') ?>
            </p>

            <p>
                <strong>Skills Matched:</strong>

                <?= (int)$candidate['total_matched'] ?>
                /
                <?= (int)$candidate['total_required'] ?>

            </p>

            <p>
                <strong>Shortlist Status:</strong>
                <?= htmlspecialchars($candidate['shortlist_status'] ?? 'Pending') ?>
            </p>

        <?php else: ?>

            <p>Matching has not been calculated yet.</p>

        <?php endif; ?>

    </section>

    <br>

    <a href="view_applications.php">
        Back to Applications
    </a>

</main>

</body>
</html>
