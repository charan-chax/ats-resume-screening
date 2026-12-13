
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $job_title = trim($_POST["job_title"] ?? "");
    $company_name = trim($_POST["company_name"] ?? "");
    $description = trim($_POST["job_description"] ?? "");
    $skills = trim($_POST["required_skills"] ?? "");

    if (
        $job_title === "" ||
        $company_name === "" ||
        $description === "" ||
        $skills === ""
    ) {
        $error = "Please fill in all fields.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO jobs
            (recruiter_id, job_title, company_name,
             job_description, required_skills)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $_SESSION["user_id"],
            $job_title,
            $company_name,
            $description,
            $skills
        ]);

        $message = "Job posted successfully!";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Job - ATS</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<main class="main-content" style="margin-left:0">

    <section class="content-card">

        <h1>Post a New Job</h1>

        <?php if ($message): ?>
            <p class="success">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <label>Job Title</label>
            <input type="text" name="job_title"
                placeholder="Example: PHP Developer" required>

            <label>Company Name</label>
            <input type="text" name="company_name"
                placeholder="Enter company name" required>

            <label>Job Description</label>
            <textarea name="job_description"
                rows="6" required
                placeholder="Enter job responsibilities and qualifications..."
                style="width:100%;padding:12px"></textarea>

            <label>Required Skills</label>
            <textarea name="required_skills"
                rows="4" required
                placeholder="PHP, MySQL, HTML, CSS, JavaScript"
                style="width:100%;padding:12px"></textarea>

            <button type="submit">Publish Job</button>

        </form>

        <br>

        <a href="manage_jobs.php">Manage My Jobs</a>

    </section>

</main>

</body>
</html>
