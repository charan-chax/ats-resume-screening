
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/auth.php";

require_login();
require_role("candidate");

$user_id = $_SESSION["user_id"];

$job_id = filter_input(INPUT_GET, "job_id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $job_id = filter_input(INPUT_POST, "job_id", FILTER_VALIDATE_INT);
}

if (!$job_id) {
    http_response_code(400);
    exit("Invalid job.");
}

$stmt = $conn->prepare(
    "SELECT id, job_title, company_name
     FROM jobs
     WHERE id = ? AND is_active = 1"
);

$stmt->execute([$job_id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    http_response_code(404);
    exit("Job not available.");
}

$stmt = $conn->prepare(
    "SELECT id, original_name
     FROM resumes
     WHERE candidate_id = ?
       AND extraction_status = 'success'
     ORDER BY uploaded_at DESC"
);

$stmt->execute([$user_id]);
$resumes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"], $_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $resume_id = filter_input(
        INPUT_POST,
        "resume_id",
        FILTER_VALIDATE_INT
    );

    if (!$resume_id) {
        $error = "Please select a valid resume.";
    } else {

        $stmt = $conn->prepare(
            "SELECT file_path
             FROM resumes
             WHERE id = ?
               AND candidate_id = ?
               AND extraction_status = 'success'
             LIMIT 1"
        );

        $stmt->execute([$resume_id, $user_id]);
        $resume = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resume) {
            $error = "Please select a successfully extracted resume.";
        } else {

            try {

                // Prevent duplicate applications.
                $check = $conn->prepare(
                    "SELECT id
                     FROM applications
                     WHERE candidate_id = ? AND job_id = ?
                     LIMIT 1"
                );

                $check->execute([$user_id, $job_id]);

                if ($check->fetch()) {

                    $error = "You have already applied for this job.";

                } else {

                    $insert = $conn->prepare(
                        "INSERT INTO applications
                         (candidate_id, job_id, resume_path)
                         VALUES (?, ?, ?)"
                    );

                    $insert->execute([
                        $user_id,
                        $job_id,
                        $resume["file_path"]
                    ]);

                    $success = "Application submitted successfully!";
                }

            } catch (PDOException $e) {

                error_log("Application error: " . $e->getMessage());
                $error = "Application failed. Please try again.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Job - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<main class="main-content" style="margin-left:0">

    <section class="content-card">

        <h1>Apply for Job</h1>

        <h2><?= htmlspecialchars($job["job_title"], ENT_QUOTES, "UTF-8") ?></h2>

        <p>
            Company:
            <?= htmlspecialchars($job["company_name"] ?? "", ENT_QUOTES, "UTF-8") ?>
        </p>

        <?php if ($success): ?>

            <p class="success">
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
            </p>

        <?php else: ?>

            <?php if ($error): ?>
                <p class="error">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <?php if (count($resumes) > 0): ?>

                <form method="POST">

                    <input type="hidden" name="job_id"
                        value="<?= (int)$job_id ?>">

                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                    <label>Select Your Resume</label>

                    <select name="resume_id" required>

                        <option value="">Choose Resume</option>

                        <?php foreach ($resumes as $resume): ?>

                            <option value="<?= (int)$resume["id"] ?>">
                                <?= htmlspecialchars($resume["original_name"], ENT_QUOTES, "UTF-8") ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit">
                        Submit Application
                    </button>

                </form>

            <?php else: ?>

                <p>Please upload and extract your resume before applying.</p>

                <a href="upload_resume.php">Upload Resume</a>

            <?php endif; ?>

        <?php endif; ?>

        <br><br>

        <a href="jobs.php">Back to Available Jobs</a>

    </section>

</main>

</body>
</html>
