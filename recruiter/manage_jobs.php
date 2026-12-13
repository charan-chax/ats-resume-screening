
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$user_id = $_SESSION["user_id"];
$message = "";
$message_type = "";

// Deactivate job
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !isset($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $job_id = filter_input(
        INPUT_POST,
        "job_id",
        FILTER_VALIDATE_INT
    );

    if ($job_id) {

        $stmt = $conn->prepare(
            "UPDATE jobs
             SET is_active = 0
             WHERE id = ? AND recruiter_id = ?"
        );

        $stmt->execute([$job_id, $user_id]);

        $message = $stmt->rowCount() > 0
            ? "Job deactivated successfully."
            : "Job not found or already inactive.";

        $message_type = "info";
    }
}

// Deletion feedback
if (isset($_GET["deleted"])) {
    $message = "Job deleted successfully.";
    $message_type = "success";

} elseif (isset($_GET["error"])) {

    if ($_GET["error"] === "applications") {
        $message = "This job cannot be deleted because applications already exist.";

    } elseif ($_GET["error"] === "notfound") {
        $message = "Job not found or access denied.";

    } else {
        $message = "Unable to delete the job.";
    }

    $message_type = "error";
}

// Fetch recruiter jobs
$stmt = $conn->prepare(
    "SELECT j.*,

        (SELECT COUNT(*)
         FROM applications a
         WHERE a.job_id = j.id) AS total_applications

     FROM jobs j

     WHERE j.recruiter_id = ?

     ORDER BY j.created_at DESC"
);

$stmt->execute([$user_id]);

$jobs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Jobs - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php

$page_title = "Manage Jobs";

require "../includes/sidebar.php";

?>

<main class="main-content">

    <h1>Manage My Jobs</h1>

    <p class="subtitle">
        View, edit, deactivate and delete your job postings.
    </p>

    <br>

    <a href="add_job.php">+ Post New Job</a>

    <?php if ($message !== ""): ?>

        <p style="color:
            <?= $message_type === "success" ? "green" :
                ($message_type === "error" ? "red" : "blue") ?>;">

            <?= htmlspecialchars($message) ?>

        </p>

    <?php endif; ?>

    <section class="content-card">

        <h2>My Job Posts</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Job Title</th>
                        <th>Company</th>
                        <th>Applications</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($jobs as $job): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($job["job_title"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($job["company_name"] ?? "") ?>
                            </td>

                            <td>
                                <?= (int)$job["total_applications"] ?>
                            </td>

                            <td>
                                <?= (int)$job["is_active"] === 1
                                    ? "Active"
                                    : "Inactive" ?>
                            </td>

                            <td>

                                <a href="edit_job.php?id=<?= (int)$job["id"] ?>">
                                    Edit Job
                                </a>

                                <?php if ((int)$job["is_active"] === 1): ?>

                                    <form method="POST"
                                          style="margin-top:8px;">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="job_id"
                                            value="<?= (int)$job["id"] ?>"
                                        >

                                        <button type="submit">
                                            Deactivate
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <form
                                    method="POST"
                                    action="delete_job.php"
                                    style="margin-top:8px;"
                                    onsubmit="return confirm('Are you sure you want to delete this job? Jobs with applications cannot be deleted.');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="job_id"
                                        value="<?= (int)$job["id"] ?>"
                                    >

                                    <button type="submit">
                                        Delete Job
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (count($jobs) === 0): ?>

                        <tr>
                            <td colspan="5">
                                No jobs posted yet.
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
