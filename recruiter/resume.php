
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

// Validate resume ID
$resumeId = filter_input(
    INPUT_GET,
    'resume_id',
    FILTER_VALIDATE_INT
);

if (!$resumeId || $resumeId <= 0) {
    http_response_code(400);
    exit("Invalid resume ID.");
}

$recruiterId = $_SESSION['user_id'];

// Verify that this resume belongs to a candidate
// who applied for a job owned by this recruiter.
$stmt = $conn->prepare(
    "SELECT
        r.original_name,
        r.stored_name,
        r.file_path

     FROM resumes r

     INNER JOIN applications a
        ON a.resume_path = r.file_path
        AND a.candidate_id = r.candidate_id

     INNER JOIN jobs j
        ON j.id = a.job_id

     WHERE r.id = ?
       AND j.recruiter_id = ?

     LIMIT 1"
);

$stmt->execute([
    $resumeId,
    $recruiterId
]);

$resume = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resume) {
    http_response_code(404);
    exit("Resume not found or access denied.");
}

// Validate stored filename
$storedName = $resume['stored_name'];

if (!preg_match('/\A[a-f0-9]{48}\.pdf\z/', $storedName)) {
    http_response_code(400);
    exit("Invalid resume file.");
}

// Build the secure file path
$uploadDirectory = realpath(
    __DIR__ . '/../uploads/resumes'
);

if ($uploadDirectory === false) {
    http_response_code(500);
    exit("Resume storage directory not found.");
}

$filePath = realpath(
    $uploadDirectory . DIRECTORY_SEPARATOR . $storedName
);

// Ensure the file is inside the resume directory
if (
    $filePath === false ||
    dirname($filePath) !== $uploadDirectory ||
    !is_file($filePath) ||
    !is_readable($filePath)
) {
    http_response_code(404);
    exit("Resume file not found.");
}

// Prepare safe download filename
$downloadName = basename($resume['original_name']);

$downloadName = preg_replace(
    '/[^A-Za-z0-9._-]/',
    '_',
    $downloadName
);

if (strtolower(pathinfo($downloadName, PATHINFO_EXTENSION)) !== 'pdf') {
    $downloadName .= '.pdf';
}

// Send PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($filePath);
exit;

