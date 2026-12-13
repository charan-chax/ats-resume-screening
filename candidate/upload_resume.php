
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF validation
    if (
        !hash_equals(
            $_SESSION["csrf_token"] ?? "",
            $_POST["csrf_token"] ?? ""
        )
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page.");
    }

    if (
        !isset($_FILES["resume"]) ||
        !is_array($_FILES["resume"])
    ) {
        $error = "Please select a PDF resume.";

    } else {

        $file = $_FILES["resume"];

        if ($file["error"] !== UPLOAD_ERR_OK) {

            $error = "File upload failed. Please try again.";

        } elseif ($file["size"] > 5 * 1024 * 1024) {

            $error = "File size must be less than 5 MB.";

        } elseif ($file["size"] <= 0) {

            $error = "Empty files are not allowed.";

        } elseif (!is_uploaded_file($file["tmp_name"])) {

            $error = "Invalid uploaded file.";

        } else {

            $extension = strtolower(
                pathinfo($file["name"], PATHINFO_EXTENSION)
            );

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            $handle = fopen($file["tmp_name"], "rb");
            $signature = $handle ? fread($handle, 5) : "";

            if ($handle) {
                fclose($handle);
            }

            if (
                $extension !== "pdf" ||
                $mime !== "application/pdf" ||
                $signature !== "%PDF-"
            ) {

                $error = "Only valid PDF files are accepted.";

            } else {

                $originalName = basename($file["name"]);

                $originalName = preg_replace(
                    '/[\x00-\x1F\x7F]/',
                    '',
                    $originalName
                );

                $storedName = bin2hex(random_bytes(24)) . ".pdf";

                $uploadDir = dirname(__DIR__) .
                             "/uploads/resumes/";

                $destination = $uploadDir . $storedName;

                if (!is_dir($uploadDir)) {

                    $error = "Resume storage folder is missing.";

                } elseif (!is_writable($uploadDir)) {

                    $error = "Resume storage folder is not writable.";

                } elseif (
                    move_uploaded_file(
                        $file["tmp_name"],
                        $destination
                    )
                ) {

                    try {

                        $sql = "INSERT INTO resumes
                                (
                                    candidate_id,
                                    original_name,
                                    stored_name,
                                    file_path,
                                    file_size
                                )
                                VALUES (?, ?, ?, ?, ?)";

                        $stmt = $conn->prepare($sql);

                        $relativePath = "uploads/resumes/" .
                                        $storedName;

                        $stmt->execute([
                            $_SESSION["user_id"],
                            $originalName,
                            $storedName,
                            $relativePath,
                            $file["size"]
                        ]);

                        $message = "Your resume was uploaded successfully!";

                    } catch (PDOException $e) {

                        if (is_file($destination)) {
                            unlink($destination);
                        }

                        error_log($e->getMessage());

                        $error = "Could not save resume details.";
                    }

                } else {

                    $error = "Unable to store the uploaded file.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Upload Resume - ATS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/upload.css">

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content upload-page">

    <div class="upload-heading">

        <div>
            <p class="upload-eyebrow">CANDIDATE PORTAL</p>

            <h1>Upload Your Resume</h1>

            <p class="upload-subtitle">
                Add your latest resume to get started with job applications.
            </p>
        </div>

    </div>

    <?php if ($message): ?>

        <div class="upload-alert upload-success">
            <strong>Success!</strong>
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="upload-alert upload-error">
            <strong>Upload failed.</strong>
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <section class="upload-card">

        <div class="upload-card-heading">

            <div class="upload-icon">PDF</div>

            <div>
                <h2>Upload your document</h2>

                <p>
                    Select a PDF file from your computer.
                </p>
            </div>

        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
            class="upload-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <label for="resume" class="upload-drop-area">

                <span class="upload-cloud-icon">↑</span>

                <strong>Choose your resume PDF</strong>

                <span class="upload-file-instruction">
                    Click below to browse your computer
                </span>

                <input
                    type="file"
                    id="resume"
                    name="resume"
                    accept=".pdf,application/pdf"
                    required
                >

                <span id="selected-file" class="selected-file">
                    No file selected
                </span>

            </label>

            <div class="upload-file-info">

                <span>PDF format only</span>
                <span>Maximum size: 5 MB</span>

            </div>

            <button type="submit" class="upload-submit-btn">
                Upload Resume
            </button>

        </form>

        <div class="upload-footer">

            <a href="my_resumes.php">
                View My Resumes
            </a>

            <span>·</span>

            <a href="dashboard.php">
                Back to Dashboard
            </a>

        </div>

    </section>

</main>

<script>
const resumeInput = document.getElementById("resume");
const selectedFile = document.getElementById("selected-file");

resumeInput.addEventListener("change", function () {

    if (this.files.length > 0) {
        selectedFile.textContent = "Selected: " + this.files[0].name;
    } else {
        selectedFile.textContent = "No file selected";
    }

});
</script>

</body>
</html>
