
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT
        a.id AS application_id,
        j.job_title,
        j.company_name,
        a.status AS application_status,
        a.applied_at,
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

    WHERE a.candidate_id = ?

    ORDER BY a.applied_at DESC"
);

$stmt->execute([$user_id]);

$applications = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Applications</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .content {
            padding: 25px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #243b55;
            color: white;
        }

        .empty-message {
            padding: 20px;
            background: white;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <h2>My Applications</h2>

    <p>Track your submitted job applications and matching results.</p>

    <?php if (count($applications) > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>Job Title</th>
                    <th>Company</th>
                    <th>Resume</th>
                    <th>Application Status</th>
                    <th>Match Percentage</th>
                    <th>Matched Skills</th>
                    <th>Missing Skills</th>
                    <th>Shortlist Status</th>
                    <th>Applied Date</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($applications as $app): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($app["job_title"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["company_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["original_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["application_status"]) ?>
                        </td>

                        <td>
                            <?php
                            echo $app["match_percentage"] !== null
                                ? htmlspecialchars($app["match_percentage"]) . "%"
                                : "Pending";
                            ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["matched_skills"] ?? "Not calculated") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["missing_skills"] ?? "Not calculated") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["shortlist_status"] ?? "Pending") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($app["applied_at"]) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Applications Found</h3>
            <p>You have not applied for any jobs yet.</p>
            <a href="jobs.php">Browse Available Jobs</a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
