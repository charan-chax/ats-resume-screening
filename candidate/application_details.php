
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

$application_id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$application_id || $application_id <= 0) {
    exit("Invalid application ID.");
}

$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.applied_at,
        j.job_title,
        j.company_name,
        j.job_description,
        j.required_skills,
        r.original_name,
        m.match_percentage,
        m.matched_skills,
        m.missing_skills,
        m.shortlist_status

    FROM applications a

    JOIN jobs j
        ON a.job_id = j.id

    JOIN resumes r
        ON a.resume_path = r.file_path
        AND r.candidate_id = a.candidate_id

    LEFT JOIN job_match_results m
        ON a.id = m.application_id

    WHERE a.id = ?
    AND a.candidate_id = ?

    LIMIT 1"
);

$stmt->execute([$application_id, $user_id]);

$application = $stmt->fetch();

if (!$application) {
    http_response_code(404);
    exit("Application not found.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Details</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>

        .content {
            padding: 25px;
        }

        .details-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            max-width: 900px;
        }

        .details-card h3 {
            color: #243b55;
            margin-top: 25px;
        }

        .detail-row {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row strong {
            display: inline-block;
            width: 190px;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #243b55;
            font-weight: bold;
        }

    </style>

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content">
    
    <h2>Application Details</h2>

    <div class="details-card">

        <h3>Job Information</h3>

        <div class="detail-row">
            <strong>Job Title:</strong>
            <?= htmlspecialchars($application["job_title"]) ?>
        </div>

        <div class="detail-row">
            <strong>Company:</strong>
            <?= htmlspecialchars($application["company_name"]) ?>
        </div>

        <div class="detail-row">
            <strong>Job Description:</strong>
            <?= nl2br(htmlspecialchars($application["job_description"])) ?>
        </div>

        <div class="detail-row">
            <strong>Required Skills:</strong>
            <?= htmlspecialchars($application["required_skills"]) ?>
        </div>

        <h3>Submitted Resume</h3>

        <div class="detail-row">
            <strong>Resume Name:</strong>
            <?= htmlspecialchars($application["original_name"]) ?>
        </div>

        <h3>Matching Results</h3>

        <div class="detail-row">
            <strong>Match Percentage:</strong>

            <?= $application["match_percentage"] !== null
                ? htmlspecialchars($application["match_percentage"]) . "%"
                : "Pending" ?>
        </div>

        <div class="detail-row">
            <strong>Matched Skills:</strong>
            <?= htmlspecialchars($application["matched_skills"] ?? "Not calculated") ?>
        </div>

        <div class="detail-row">
            <strong>Missing Skills:</strong>
            <?= htmlspecialchars($application["missing_skills"] ?? "Not calculated") ?>
        </div>

        <h3>Application Status</h3>

        <div class="detail-row">
            <strong>Application Status:</strong>
            <?= htmlspecialchars($application["application_status"]) ?>
        </div>

        <div class="detail-row">
            <strong>Shortlist Status:</strong>
            <?= htmlspecialchars($application["shortlist_status"] ?? "Pending") ?>
        </div>

        <div class="detail-row">
            <strong>Applied Date:</strong>
            <?= htmlspecialchars($application["applied_at"]) ?>
        </div>

        <a href="my_applications.php" class="back-link">
            ← Back to My Applications
        </a>

    </div>

</main>

</body>
</html>
