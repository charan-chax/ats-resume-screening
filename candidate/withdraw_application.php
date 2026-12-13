
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// CSRF validation
if (
    !isset($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    exit("Invalid security token.");
}

$application_id = filter_input(
    INPUT_POST,
    "application_id",
    FILTER_VALIDATE_INT
);

if (!$application_id || $application_id <= 0) {
    exit("Invalid application ID.");
}

try {

    $conn->beginTransaction();

    // Verify ownership and current shortlist status
    $stmt = $conn->prepare(
        "SELECT
            a.id,
            a.status,
            m.shortlist_status

         FROM applications a

         LEFT JOIN job_match_results m
            ON a.id = m.application_id

         WHERE a.id = ?
         AND a.candidate_id = ?

         FOR UPDATE"
    );

    $stmt->execute([
        $application_id,
        $user_id
    ]);

    $application = $stmt->fetch();

    if (!$application) {

        $conn->rollBack();
        exit("Application not found.");

    }

    if (
        $application["status"] === "Withdrawn" ||
        in_array(
            $application["shortlist_status"],
            ["Shortlisted", "Not Shortlisted"],
            true
        )
    ) {

        $conn->rollBack();
        exit("This application can no longer be withdrawn.");

    }

    // Update application status
    $update = $conn->prepare(
        "UPDATE applications
         SET status = 'Withdrawn'
         WHERE id = ? AND candidate_id = ?"
    );

    $update->execute([
        $application_id,
        $user_id
    ]);

    $conn->commit();

    header("Location: my_applications.php?withdrawn=1");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Application withdrawal error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to withdraw application. Please try again.");

}
