
<?php
require_once __DIR__ . '/vendor/autoload.php';

try {
    $parser = new \Smalot\PdfParser\Parser();

    echo "PDF Parser Installed Successfully!";
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage();
}
?>
