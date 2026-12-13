
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("recruiter");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token
$csrf_token = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrf_token)
) {
    http_response_code(403);
    exit("Invalid security token.");
}

$job_id = filter_input(
    INPUT_POST,
    "job_id",
    FILTER_VALIDATE_INT
);

if (!$job_id) {
    exit("Invalid job ID.");
}

$user_id = $_SESSION["user_id"];

try {

    $conn->beginTransaction();

    // Lock and verify job ownership
    $stmt = $conn->prepare(
        "SELECT id
         FROM jobs
         WHERE id = ? AND recruiter_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$job_id, $user_id]);

    $job = $stmt->fetch();

    if (!$job) {

        $conn->rollBack();

        header("Location: manage_jobs.php?error=notfound");
        exit;
    }

    // Check existing applications
    $stmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM applications
         WHERE job_id = ?"
    );

    $stmt->execute([$job_id]);

    $total_applications = (int)$stmt->fetchColumn();

    if ($total_applications > 0) {

        $conn->rollBack();

        header("Location: manage_jobs.php?error=applications");
        exit;
    }

    // Delete only if no applications exist
    $stmt = $conn->prepare(
        "DELETE FROM jobs
         WHERE id = ? AND recruiter_id = ?"
    );

    $stmt->execute([$job_id, $user_id]);

    $conn->commit();

    header("Location: manage_jobs.php?deleted=1");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Job deletion error: " . $e->getMessage());

    header("Location: manage_jobs.php?error=delete");
    exit;
}
