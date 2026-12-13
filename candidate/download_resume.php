
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$resume_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$resume_id) {
    http_response_code(400);
    exit("Invalid resume ID.");
}

$stmt = $conn->prepare(
    "SELECT original_name, stored_name
     FROM resumes
     WHERE id = ? AND candidate_id = ?"
);

$stmt->execute([
    $resume_id,
    $_SESSION["user_id"]
]);

$resume = $stmt->fetch();

if (!$resume) {
    http_response_code(404);
    exit("Resume not found.");
}

$storedName = $resume["stored_name"];

if (!preg_match('/\A[a-f0-9]{48}\.pdf\z/', $storedName)) {
    http_response_code(400);
    exit("Invalid stored file.");
}

$file = dirname(__DIR__) .
        "/uploads/resumes/" . $storedName;

if (!is_file($file)) {
    http_response_code(404);
    exit("File not found.");
}

$originalName = str_replace(
    ["\r", "\n", '"', "\\"],
    "_",
    $resume["original_name"]
);

header("Content-Type: application/pdf");
header("X-Content-Type-Options: nosniff");
header("Content-Length: " . filesize($file));
header(
    "Content-Disposition: attachment; filename=\"resume.pdf\"; filename*=UTF-8''" .
    rawurlencode($originalName)
);

readfile($file);
exit;

?>
