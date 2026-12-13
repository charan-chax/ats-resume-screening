
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

// Validate job ID
$job_id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$job_id) {
    exit("Invalid job ID.");
}

// Fetch only the recruiter's own job
$stmt = $conn->prepare(
    "SELECT *
     FROM jobs
     WHERE id = ? AND recruiter_id = ?"
);

$stmt->execute([$job_id, $user_id]);

$job = $stmt->fetch();

if (!$job) {
    http_response_code(404);
    exit("Job not found or access denied.");
}

// Update job
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !isset($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    $job_title = trim($_POST["job_title"] ?? "");
    $company_name = trim($_POST["company_name"] ?? "");
    $job_description = trim($_POST["job_description"] ?? "");
    $required_skills = trim($_POST["required_skills"] ?? "");

    if (
        $job_title === "" ||
        $company_name === "" ||
        $job_description === "" ||
        $required_skills === ""
    ) {

        $message = "All fields are required.";
        $message_type = "error";

    } else {

        try {

            $update = $conn->prepare(
                "UPDATE jobs

                 SET job_title = ?,
                     company_name = ?,
                     job_description = ?,
                     required_skills = ?

                 WHERE id = ?
                 AND recruiter_id = ?"
            );

            $update->execute([
                $job_title,
                $company_name,
                $job_description,
                $required_skills,
                $job_id,
                $user_id
            ]);

            // Update displayed values
            $job["job_title"] = $job_title;
            $job["company_name"] = $company_name;
            $job["job_description"] = $job_description;
            $job["required_skills"] = $required_skills;

            $message = "Job updated successfully.";
            $message_type = "success";

        } catch (PDOException $e) {

            error_log("Job update error: " . $e->getMessage());

            $message = "Unable to update job. Please try again.";
            $message_type = "error";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Job - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "Edit Job";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>Edit Job</h1>

    <p class="subtitle">
        Update your job posting information.
    </p>

    <section class="content-card">

        <?php if ($message !== ""): ?>

            <p style="color: <?= $message_type === "success" ? "green" : "red" ?>;">
                <?= htmlspecialchars($message) ?>
            </p>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <label>Job Title</label>

            <input
                type="text"
                name="job_title"
                value="<?= htmlspecialchars($job["job_title"]) ?>"
                maxlength="255"
                required
            >

            <br><br>

            <label>Company Name</label>

            <input
                type="text"
                name="company_name"
                value="<?= htmlspecialchars($job["company_name"]) ?>"
                maxlength="255"
                required
            >

            <br><br>

            <label>Job Description</label>

            <textarea
                name="job_description"
                rows="7"
                required
            ><?= htmlspecialchars($job["job_description"]) ?></textarea>

            <br><br>

            <label>Required Skills</label>

            <textarea
                name="required_skills"
                rows="4"
                required
            ><?= htmlspecialchars($job["required_skills"]) ?></textarea>

            <p>
                Separate skills using commas.
                Example: PHP, MySQL, HTML, CSS, JavaScript
            </p>

            <br>

            <button type="submit">
                Update Job
            </button>

            <a href="manage_jobs.php">
                Cancel
            </a>

        </form>

    </section>

</main>

</body>
</html>
