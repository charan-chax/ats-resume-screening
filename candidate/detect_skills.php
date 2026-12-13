
<?php

require_once "../includes/auth.php";
require_once "../config/database.php";

require_login();
require_role("candidate");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_resumes.php");
    exit;
}

// Verify CSRF token
if (
    !isset($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid security token.");
}

$resume_id = filter_input(INPUT_POST, "resume_id", FILTER_VALIDATE_INT);

if (!$resume_id) {
    die("Invalid resume ID.");
}

$candidate_id = $_SESSION["user_id"];

try {

    // Get candidate's extracted resume text
    $stmt = $conn->prepare("
        SELECT id, extracted_text
        FROM resumes
        WHERE id = :resume_id
        AND candidate_id = :candidate_id
        AND extraction_status = 'success'
    ");

    $stmt->execute([
        ":resume_id" => $resume_id,
        ":candidate_id" => $candidate_id
    ]);

    $resume = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resume || empty($resume["extracted_text"])) {
        die("Resume text is not available. Extract the resume first.");
    }

    $resume_text = mb_strtolower($resume["extracted_text"]);

    // Retrieve available skills
    $skill_stmt = $conn->query("
        SELECT id, skill_name
        FROM skills
    ");

    $skills = $skill_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Start database transaction
    $conn->beginTransaction();

    $insert_stmt = $conn->prepare("
        INSERT IGNORE INTO resume_skills
        (resume_id, skill_id)
        VALUES (:resume_id, :skill_id)
    ");

    $detected_count = 0;

    foreach ($skills as $skill) {

        $skill_name = trim($skill["skill_name"]);
        $skill_id = (int) $skill["id"];

        if ($skill_name === "") {
            continue;
        }

        // Match complete skill names, not partial words
        $pattern = '/(?<![\p{L}\p{N}_])'
            . preg_quote(mb_strtolower($skill_name), '/')
            . '(?![\p{L}\p{N}_])/iu';

        if (preg_match($pattern, $resume_text)) {

            $insert_stmt->execute([
                ":resume_id" => $resume_id,
                ":skill_id" => $skill_id
            ]);

            if ($insert_stmt->rowCount() > 0) {
                $detected_count++;
            }
        }
    }

    $conn->commit();

    echo "<h2>Skill Detection Completed!</h2>";
    echo "<p>New skills detected and saved: "
        . htmlspecialchars((string) $detected_count)
        . "</p>";

    echo '<a href="my_resumes.php">Back to My Resumes</a>';

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Skill detection error: " . $e->getMessage());

    die("Something went wrong while detecting skills.");
}
?>
