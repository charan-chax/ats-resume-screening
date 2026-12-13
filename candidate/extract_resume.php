
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login();
require_role('candidate');

$message = '';
$success = false;

// Update these paths if your installation folders differ.
$tesseractPath = 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe';
$popplerPath = 'C:\\poppler\\Library\\bin\\pdftoppm.exe';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $resumeId = filter_input(INPUT_POST, 'resume_id', FILTER_VALIDATE_INT);

    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Invalid request. Please refresh the page.');
    }

    try {

        if (!$resumeId) {
            throw new Exception('Invalid resume ID.');
        }

        // Find the resume belonging to the logged-in candidate.
        $stmt = $conn->prepare(
            "SELECT id, stored_name
             FROM resumes
             WHERE id = :id AND candidate_id = :candidate_id
             LIMIT 1"
        );

        $stmt->execute([
            ':id' => $resumeId,
            ':candidate_id' => $_SESSION['user_id']
        ]);

        $resume = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resume) {
            throw new Exception('Resume not found.');
        }

        // Validate stored filename.
        if (!preg_match('/\A[a-f0-9]{48}\.pdf\z/', $resume['stored_name'])) {
            throw new Exception('Invalid stored filename.');
        }

        $uploadDirectory = realpath(__DIR__ . '/../uploads/resumes');

        if ($uploadDirectory === false) {
            throw new Exception('Resume folder not found.');
        }

        $pdfPath = $uploadDirectory . DIRECTORY_SEPARATOR . $resume['stored_name'];

        if (!is_file($pdfPath)) {
            throw new Exception('Uploaded PDF file not found.');
        }

        if (!is_file($tesseractPath)) {
            throw new Exception('Tesseract executable not found. Check its path.');
        }

        if (!is_file($popplerPath)) {
            throw new Exception('Poppler executable not found. Check its path.');
        }

        if (!function_exists('exec')) {
            throw new Exception('PHP exec() is disabled. Contact your system administrator.');
        }

        require_once __DIR__ . '/../vendor/autoload.php';

        // First try normal PDF text extraction.
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($pdfPath);

        $extractedText = trim($pdf->getText());
        $extractionMethod = 'PDF text extraction';

        // If no text exists, use OCR.
        if ($extractedText === '') {

            $pages = $pdf->getPages();
            $totalPages = count($pages);

            if ($totalPages === 0) {
                throw new Exception('No PDF pages found.');
            }

            // Process at most five pages per request.
            $pagesToProcess = min($totalPages, 5);

            $tempDirectory = sys_get_temp_dir()
                . DIRECTORY_SEPARATOR
                . 'ats_ocr_' . bin2hex(random_bytes(8));

            if (!mkdir($tempDirectory, 0700, true)) {
                throw new Exception('Could not create temporary OCR folder.');
            }

            try {

                // Help Poppler locate its required DLL files.
                $popplerBin = dirname($popplerPath);
                putenv('PATH=' . $popplerBin . ';' . getenv('PATH'));

                $outputPrefix = $tempDirectory . DIRECTORY_SEPARATOR . 'resume';

                $convertCommand =
                    escapeshellarg($popplerPath) .
                    ' -f 1 -l ' . $pagesToProcess .
                    ' -r 150 -png ' .
                    escapeshellarg($pdfPath) . ' ' .
                    escapeshellarg($outputPrefix) .
                    ' 2>&1';

                $convertOutput = [];
                $convertStatus = 0;

                exec($convertCommand, $convertOutput, $convertStatus);

                if ($convertStatus !== 0) {
                    throw new Exception('PDF-to-image conversion failed.');
                }

                $images = glob($outputPrefix . '-*.png');

                if (!$images) {
                    throw new Exception('No page images were created.');
                }

                natsort($images);

                $ocrText = [];

                foreach ($images as $imagePath) {

                    $ocrCommand =
                        escapeshellarg($tesseractPath) . ' ' .
                        escapeshellarg($imagePath) .
                        ' stdout -l eng 2>&1';

                    $ocrOutput = [];
                    $ocrStatus = 0;

                    exec($ocrCommand, $ocrOutput, $ocrStatus);

                    if ($ocrStatus !== 0) {
                        throw new Exception('Tesseract OCR failed.');
                    }

                    $pageText = trim(implode("\n", $ocrOutput));

                    if ($pageText !== '') {
                        $ocrText[] = $pageText;
                    }
                }

                $extractedText = trim(implode("\n\n", $ocrText));
                $extractionMethod = 'Tesseract OCR';

                if ($extractedText === '') {
                    throw new Exception('OCR could not recognize readable text.');
                }

            } finally {

                // Delete temporary page images.
                foreach (glob($tempDirectory . DIRECTORY_SEPARATOR . '*') as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }

                rmdir($tempDirectory);
            }
        }

        // Save extracted text.
        $update = $conn->prepare(
            "UPDATE resumes
             SET extracted_text = :text,
                 extraction_status = 'success',
                 extracted_at = NOW()
             WHERE id = :id AND candidate_id = :candidate_id"
        );

        $update->execute([
            ':text' => $extractedText,
            ':id' => $resumeId,
            ':candidate_id' => $_SESSION['user_id']
        ]);

        // STEP 10 PART 3: Automatically identify resume skills.

        // Get all available skills from the skills table.
        $skillQuery = $conn->query(
            "SELECT id, skill_name FROM skills ORDER BY skill_name"
        );

        $availableSkills = $skillQuery->fetchAll(PDO::FETCH_ASSOC);

        // Start a transaction for updating detected skills.
        $conn->beginTransaction();

        try {

            // Remove previously detected skills for this resume.
            $deleteSkills = $conn->prepare(
                "DELETE FROM resume_skills WHERE resume_id = :resume_id"
            );

            $deleteSkills->execute([
                ':resume_id' => $resumeId
            ]);

            // Prepare the insert query.
            $insertSkill = $conn->prepare(
                "INSERT INTO resume_skills (resume_id, skill_id)
                 VALUES (:resume_id, :skill_id)"
            );

            $detectedCount = 0;

            foreach ($availableSkills as $skill) {

                $skillName = trim($skill['skill_name']);

                if ($skillName === '') {
                    continue;
                }

                // Escape special regex characters.
                $pattern = preg_quote($skillName, '/');

                // Allow flexible spaces in multi-word skills.
                $pattern = preg_replace('/\s+/', '\\s+', $pattern);

                // Match complete words, not partial words.
                $endingBoundary = '(?![\p{L}\p{N}_])';

                // Prevent C from matching inside C++ or C#.
                if (strcasecmp($skillName, 'C') === 0) {
                    $endingBoundary = '(?![\p{L}\p{N}_+#])';
                }

                $regex = '/(?<![\p{L}\p{N}_])'
                    . $pattern
                    . $endingBoundary . '/iu';

                if (preg_match($regex, $extractedText)) {

                    $insertSkill->execute([
                        ':resume_id' => $resumeId,
                        ':skill_id' => $skill['id']
                    ]);

                    $detectedCount++;
                }
            }

            $conn->commit();

        } catch (Throwable $skillError) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $skillError;
        }

              $success = true;
        $message = 'Resume text extracted successfully using '
            . $extractionMethod
            . '! Skills detected: '
            . $detectedCount;
            
    } catch (Throwable $e) {

        error_log('Resume extraction error: ' . $e->getMessage());

        $message = 'Resume extraction failed. Please check the server error log.';

        if (isset($resumeId) && $resumeId) {
            $failed = $conn->prepare(
                "UPDATE resumes
                 SET extraction_status = 'failed'
                 WHERE id = :id AND candidate_id = :candidate_id"
            );

            $failed->execute([
                ':id' => $resumeId,
                ':candidate_id' => $_SESSION['user_id']
            ]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Resume Text Extraction</title>
</head>
<body>

<h2>PDF Resume Text Extraction</h2>

<?php if ($message !== ''): ?>
    <p style="color: <?php echo $success ? 'green' : 'red'; ?>;">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>
<?php endif; ?>

<form method="POST">

    <label>Enter Resume ID:</label>

    <input type="number" name="resume_id" min="1" required>

    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
    >

    <button type="submit">Extract Resume Text</button>

</form>

</body>
</html>
