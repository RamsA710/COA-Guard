<?php
// view_pdf.php
// Safely serves the PDFs from the backend data directory so they can be viewed in the browser

if (!isset($_GET['file'])) {
    die("No file specified.");
}

// basename() prevents directory traversal attacks (e.g. ?file=../../etc/passwd)
$filename = basename($_GET['file']); 
$filepath = dirname(__DIR__) . '/data/pdfs/' . $filename;

if (file_exists($filepath)) {
    // Send the correct headers to tell the browser this is a PDF to display inline
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    
    // Read the binary file and stream it directly to the browser
    readfile($filepath);
    exit;
} else {
    // Fallback if the file hasn't been downloaded yet
    die("Error: COA PDF not found in local cache. Please run the ingestion pipeline.");
}
?>
