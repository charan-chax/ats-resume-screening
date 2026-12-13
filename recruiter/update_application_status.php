
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token']
    )
) {
    http_response_code(403);
    exit("Invalid security token.");
}

// Validate application ID
$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

if (!$applicationId || $applicationId <= 0) {
    exit("Invalid application ID.");
}

// Validate requested status
$allowedStatuses = [
    'Under Review',
    'Interview Scheduled',
    'Selected',
    'Rejected'
];

$newStatus = $_POST['status'] ?? '';

if (!in_array($newStatus, $allowedStatuses, true)) {
    exit("Invalid application status.");
}

$recruiterId = $_SESSION['user_id'];

try {

    // Verify application belongs to this recruiter's job
    $checkStmt = $conn->prepare(
        "SELECT a.id, a.status
         FROM applications a
         INNER JOIN jobs j ON j.id = a.job_id
         WHERE a.id = ?
           AND j.recruiter_id = ?
         FOR UPDATE"
    );

    $conn->beginTransaction();

    $checkStmt->execute([
        $applicationId,
        $recruiterId
    ]);

    $application = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        $conn->rollBack();
        http_response_code(404);
        exit("Application not found or access denied.");
    }

    // Do not change withdrawn applications
    if ($application['status'] === 'Withdrawn') {
        $conn->rollBack();
        header("Location: view_applications.php?error=withdrawn");
        exit;
    }

    // Update application status
    $updateStmt = $conn->prepare(
        "UPDATE applications
         SET status = ?
         WHERE id = ?"
    );

    $updateStmt->execute([
        $newStatus,
        $applicationId
    ]);

    $conn->commit();

    header("Location: view_applications.php?updated=1");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Application status update error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to update application status. Please try again.");

}
