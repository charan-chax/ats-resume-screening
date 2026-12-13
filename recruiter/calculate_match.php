
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Verify CSRF token.
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Invalid request.');
}

$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

if (!$applicationId) {
    exit('Invalid application ID.');
}

try {

    // Get application, job and candidate information.
    // Ensure the job belongs to the logged-in recruiter.
    $stmt = $conn->prepare(
        "SELECT
            a.id AS application_id,
            a.candidate_id,
            a.job_id,
            r.id AS resume_id,
            r.extraction_status,
            r.extracted_text,
            j.required_skills
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN resumes r
            ON r.file_path = a.resume_path
            AND r.candidate_id = a.candidate_id
         WHERE a.id = ?
           AND j.recruiter_id = ?
         LIMIT 1"
    );

    $stmt->execute([
        $applicationId,
        $_SESSION['user_id']
    ]);

    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        throw new Exception('Application or resume not found.');
    }

    if ($application['extraction_status'] !== 'success') {
        throw new Exception('Resume extraction is not completed.');
    }

    if (empty($application['extracted_text'])) {
        throw new Exception('Extracted resume text is empty.');
    }

    // Read required skills from the job.
    $requiredText = trim($application['required_skills'] ?? '');

    // Split comma-separated job skills.
    $requiredNames = preg_split('/[,;\n]+/', $requiredText);

    $requiredNames = array_values(array_unique(array_filter(
        array_map('trim', $requiredNames)
    )));

    if (count($requiredNames) === 0) {
        throw new Exception('No required skills are specified for this job.');
    }

    // Read detected skills from resume_skills.
    $skillStmt = $conn->prepare(
        "SELECT s.skill_name
         FROM resume_skills rs
         JOIN skills s ON s.id = rs.skill_id
         WHERE rs.resume_id = ?"
    );

    $skillStmt->execute([
        $application['resume_id']
    ]);

    $candidateSkills = $skillStmt->fetchAll(PDO::FETCH_COLUMN);

    // Compare required and detected skills.
    $candidateLookup = [];

    foreach ($candidateSkills as $skill) {
        $candidateLookup[strtolower(trim($skill))] = true;
    }

    $matchedSkills = [];
    $missingSkills = [];

    foreach ($requiredNames as $requiredSkill) {

        $key = strtolower(trim($requiredSkill));

        if (isset($candidateLookup[$key])) {
            $matchedSkills[] = $requiredSkill;
        } else {
            $missingSkills[] = $requiredSkill;
        }
    }

    $totalRequired = count($requiredNames);
    $totalMatched = count($matchedSkills);

    $percentage = round(
        ($totalMatched / $totalRequired) * 100,
        2
    );

    // Save the matching result.
    $save = $conn->prepare(
        "INSERT INTO job_match_results
        (
            application_id,
            candidate_id,
            job_id,
            matched_skills,
            missing_skills,
            total_required,
            total_matched,
            match_percentage
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            candidate_id = VALUES(candidate_id),
            job_id = VALUES(job_id),
            matched_skills = VALUES(matched_skills),
            missing_skills = VALUES(missing_skills),
            total_required = VALUES(total_required),
            total_matched = VALUES(total_matched),
            match_percentage = VALUES(match_percentage),
            calculated_at = CURRENT_TIMESTAMP"
    );

    $save->execute([
        $application['application_id'],
        $application['candidate_id'],
        $application['job_id'],
        implode(', ', $matchedSkills),
        implode(', ', $missingSkills),
        $totalRequired,
        $totalMatched,
        $percentage
    ]);

    $_SESSION['match_message'] =
        'Matching calculated successfully: ' . $percentage . '%';

    header('Location: view_applications.php');
    exit;

} catch (Throwable $e) {

    error_log('Matching engine error: ' . $e->getMessage());

    http_response_code(400);

    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
}
