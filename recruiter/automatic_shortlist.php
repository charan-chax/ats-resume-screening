
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('recruiter');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        die('Invalid security token.');
    }

    $threshold = filter_input(
        INPUT_POST,
        'threshold',
        FILTER_VALIDATE_INT
    );

    if (
        $threshold === false ||
        $threshold === null ||
        $threshold < 0 ||
        $threshold > 100
    ) {

        $message = 'Please enter a percentage between 0 and 100.';

    } else {

        try {

            $conn->beginTransaction();

            // Get existing matching results for this recruiter
            $selectStmt = $conn->prepare(
                "SELECT
                    m.application_id,
                    m.candidate_id,
                    m.match_percentage,
                    m.shortlist_status,
                    j.job_title,
                    CASE
                        WHEN m.match_percentage >= ?
                        THEN 'Shortlisted'
                        ELSE 'Not Shortlisted'
                    END AS new_status

                 FROM job_match_results m

                 INNER JOIN applications a
                    ON a.id = m.application_id

                 INNER JOIN jobs j
                    ON j.id = a.job_id

                 WHERE j.recruiter_id = ?"
            );

            $selectStmt->execute([
                $threshold,
                $_SESSION['user_id']
            ]);

            $results = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

            // Prepare notification insertion
            $notificationStmt = $conn->prepare(
                "INSERT INTO notifications
                    (user_id, message)
                 VALUES (?, ?)"
            );

            // Create notifications only when status changes
            foreach ($results as $result) {

                $oldStatus = $result['shortlist_status'];
                $newStatus = $result['new_status'];

                if ($oldStatus !== $newStatus) {

                    $notificationMessage =
                        "Your application for " .
                        $result['job_title'] .
                        " has been marked as " .
                        $newStatus .
                        ". Match percentage: " .
                        $result['match_percentage'] .
                        "%.";

                    $notificationStmt->execute([
                        $result['candidate_id'],
                        $notificationMessage
                    ]);
                }
            }

            // Update shortlist status
            $updateStmt = $conn->prepare(
                "UPDATE job_match_results m

                 INNER JOIN applications a
                    ON a.id = m.application_id

                 INNER JOIN jobs j
                    ON j.id = a.job_id

                 SET m.shortlist_status =
                    CASE
                        WHEN m.match_percentage >= ?
                        THEN 'Shortlisted'
                        ELSE 'Not Shortlisted'
                    END

                 WHERE j.recruiter_id = ?"
            );

            $updateStmt->execute([
                $threshold,
                $_SESSION['user_id']
            ]);

            $conn->commit();

            $message = 'Shortlisting completed successfully. Candidate notifications have been updated.';

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log(
                'Shortlisting error: ' . $e->getMessage()
            );

            $message = 'Unable to complete shortlisting. Please try again.';
        }
    }
}

// Retrieve summary
$summaryStmt = $conn->prepare(
    "SELECT
        m.shortlist_status,
        COUNT(*) AS total

     FROM job_match_results m

     INNER JOIN applications a
        ON a.id = m.application_id

     INNER JOIN jobs j
        ON j.id = a.job_id

     WHERE j.recruiter_id = ?

     GROUP BY m.shortlist_status"
);

$summaryStmt->execute([$_SESSION['user_id']]);

$summary = $summaryStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$shortlisted = (int)($summary['Shortlisted'] ?? 0);
$notShortlisted = (int)($summary['Not Shortlisted'] ?? 0);
$pending = (int)($summary['Pending'] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Automatic Shortlisting - ATS</title>

    <link rel="stylesheet"
          href="../assets/css/dashboard.css">

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content" 

    <h1>Automatic Candidate Shortlisting</h1>

    <p>
        Select a minimum resume matching percentage
        to identify candidates for further review.
    </p>

    <?php if ($message !== ''): ?>

        <p>
            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

    <?php endif; ?>

    <section class="content-card">

        <h2>Set Matching Threshold</h2>

        <form method="POST">

            <label for="threshold">
                Minimum Match Percentage
            </label>

            <input
                type="number"
                id="threshold"
                name="threshold"
                min="0"
                max="100"
                value="60"
                required
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <button type="submit">
                Run Automatic Shortlisting
            </button>

        </form>

    </section>

    <section class="content-card">

        <h2>Shortlisting Summary</h2>

        <p>
            <strong>Shortlisted:</strong>
            <?= $shortlisted ?>
        </p>

        <p>
            <strong>Not Shortlisted:</strong>
            <?= $notShortlisted ?>
        </p>

        <p>
            <strong>Pending:</strong>
            <?= $pending ?>
        </p>

    </section>

    <br>

    <a href="candidate_ranking.php">
        View Candidate Ranking
    </a>

    <br><br>

    <a href="dashboard.php">
        Back to Recruiter Dashboard
    </a>

</main>

</body>
</html>
