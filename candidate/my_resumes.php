
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$stmt = $conn->prepare(
    "SELECT
        r.id,
        r.original_name,
        r.file_size,
        r.uploaded_at,
        r.extraction_status,
        EXISTS (
            SELECT 1
            FROM applications a
            WHERE a.resume_path = r.file_path
        ) AS is_used
     FROM resumes r
     WHERE r.candidate_id = ?
     ORDER BY r.uploaded_at DESC"
);

$stmt->execute([$_SESSION["user_id"]]);
$resumes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$messages = [
    "deleted" => "Resume deleted successfully.",
];

$errors = [
    "invalid" => "Invalid resume selection.",
    "not_found" => "Resume not found.",
    "in_use" => "This resume is already used in a job application and cannot be deleted.",
    "delete_failed" => "Unable to delete the resume. Please try again."
];

$successMessage = $messages[$_GET["deleted"] ?? ""] ?? "";
$errorMessage = $errors[$_GET["error"] ?? ""] ?? "";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Resumes - ATS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/resume.css">
</head>

<body>

<main class="resume-page">

    <header class="resume-header">
        <div>
            <p class="resume-eyebrow">CANDIDATE PORTAL</p>
            <h1>My Resumes</h1>
            <p class="resume-subtitle">
                Manage your uploaded resumes and extraction status.
            </p>
        </div>

        <a href="upload_resume.php" class="resume-primary-btn">
            + Upload New Resume
        </a>
    </header>

    <?php if ($successMessage): ?>
        <div class="resume-alert resume-success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="resume-alert resume-error">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <section class="resume-panel">

        <div class="resume-panel-heading">
            <div>
                <h2>Uploaded Documents</h2>
                <p>
                    Total resumes:
                    <strong><?= count($resumes) ?></strong>
                </p>
            </div>
        </div>

        <?php if (count($resumes) > 0): ?>

            <div class="resume-table-wrapper">

                <table class="resume-table">

                    <thead>
                        <tr>
                            <th>Resume Name</th>
                            <th>File Size</th>
                            <th>Uploaded Date</th>
                            <th>Extraction</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($resumes as $resume): ?>

                        <tr>

                            <td>
                                <div class="resume-file-name">
                                    <span class="resume-pdf-icon">PDF</span>

                                    <span>
                                        <?= htmlspecialchars(
                                            $resume["original_name"]
                                        ) ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <?= number_format(
                                    $resume["file_size"] / 1024,
                                    2
                                ) ?> KB
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $resume["uploaded_at"]
                                ) ?>
                            </td>

                            <td>
                                <span class="resume-status
                                    <?= $resume["extraction_status"] === "success"
                                        ? "status-success"
                                        : "status-pending" ?>">

                                    <?= htmlspecialchars(
                                        ucfirst($resume["extraction_status"])
                                    ) ?>

                                </span>
                            </td>

                            <td>

                                <div class="resume-actions">

                                    <a
                                        class="resume-action-btn"
                                        href="download_resume.php?id=<?= (int)$resume["id"] ?>"
                                    >
                                        Download
                                    </a>

                                    <?php if ($resume["extraction_status"] !== "success"): ?>

                                        <form
                                            action="extract_resume.php"
                                            method="POST"
                                        >
                                            <input
                                                type="hidden"
                                                name="resume_id"
                                                value="<?= (int)$resume["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $_SESSION["csrf_token"]
                                                ) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="resume-action-btn"
                                            >
                                                Extract
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <form
                                            action="detect_skills.php"
                                            method="POST"
                                        >
                                            <input
                                                type="hidden"
                                                name="resume_id"
                                                value="<?= (int)$resume["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $_SESSION["csrf_token"]
                                                ) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="resume-action-btn"
                                            >
                                                Detect Skills
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                    <?php if (!(int)$resume["is_used"]): ?>

                                        <form
                                            action="delete_resume.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to permanently delete this resume?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="resume_id"
                                                value="<?= (int)$resume["id"] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $_SESSION["csrf_token"]
                                                ) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="resume-delete-btn"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span class="resume-locked">
                                            Used in application
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="resume-empty">

                <div class="resume-empty-icon">PDF</div>

                <h3>No resumes uploaded yet</h3>

                <p>
                    Upload your PDF resume to get started.
                </p>

                <a href="upload_resume.php" class="resume-primary-btn">
                    Upload Your First Resume
                </a>

            </div>

        <?php endif; ?>

    </section>

    <a href="dashboard.php" class="resume-back-link">
        ← Back to Dashboard
    </a>

</main>

</body>
</html>
