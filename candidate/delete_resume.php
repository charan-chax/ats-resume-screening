
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Validate CSRF token.
if (
    !hash_equals(
        $_SESSION["csrf_token"] ?? "",
        $_POST["csrf_token"] ?? ""
    )
) {
    http_response_code(403);
    exit("Invalid request. Please refresh the page.");
}

$resumeId = filter_input(INPUT_POST, "resume_id", FILTER_VALIDATE_INT);

if (!$resumeId || $resumeId <= 0) {
    header("Location: my_resumes.php?error=invalid");
    exit;
}

$candidateId = (int) $_SESSION["user_id"];

try {
    $conn->beginTransaction();

    // Fetch and lock the candidate's resume.
    $stmt = $conn->prepare(
        "SELECT id, stored_name, file_path
         FROM resumes
         WHERE id = ? AND candidate_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$resumeId, $candidateId]);
    $resume = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resume) {
        $conn->rollBack();
        header("Location: my_resumes.php?error=not_found");
        exit;
    }

    // Check whether this resume is used in an application.
    $stmt = $conn->prepare(
        "SELECT COUNT(*)
         FROM applications
         WHERE resume_path = ?"
    );

    $stmt->execute([$resume["file_path"]]);

    if ((int) $stmt->fetchColumn() > 0) {
        $conn->rollBack();
        header("Location: my_resumes.php?error=in_use");
        exit;
    }

    // Validate the stored filename.
    $storedName = $resume["stored_name"];

    if (!preg_match('/\A[a-f0-9]{48}\.pdf\z/', $storedName)) {
        throw new RuntimeException("Invalid stored filename.");
    }

    // Delete detected skills associated with this resume.
    $stmt = $conn->prepare(
        "DELETE FROM resume_skills WHERE resume_id = ?"
    );
    $stmt->execute([$resumeId]);

    // Delete the resume database record.
    $stmt = $conn->prepare(
        "DELETE FROM resumes
         WHERE id = ? AND candidate_id = ?"
    );

    $stmt->execute([$resumeId, $candidateId]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException("Resume record could not be deleted.");
    }

    $conn->commit();

    // Delete the physical PDF file.
    $uploadDir = realpath(dirname(__DIR__) . "/uploads/resumes");

    if ($uploadDir !== false) {
        $filePath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;

        if (is_file($filePath) && !unlink($filePath)) {
            error_log("Could not delete resume file: " . $filePath);
        }
    }

    header("Location: my_resumes.php?deleted=1");
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Resume deletion error: " . $e->getMessage());

    header("Location: my_resumes.php?error=delete_failed");
    exit;
}
