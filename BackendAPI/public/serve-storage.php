<?php
// Simple file server for storage files
// This bypasses symlink issues on shared hosting

$path = $_GET['path'] ?? '';

// Security: prevent directory traversal
$path = str_replace(['../', '..\\'], '', $path);

$filePath = __DIR__ . '/../storage/app/public/' . $path;

// Check if file exists
if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    die('File not found');
}

// Check if file is readable
if (!is_readable($filePath)) {
    http_response_code(403);
    die('File not readable');
}

// Get MIME type
$mimeType = mime_content_type($filePath);

// Set headers
header('Content-Type: ' . $mimeType);
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=31536000');
header('Content-Length: ' . filesize($filePath));

// Output file
readfile($filePath);
exit;
