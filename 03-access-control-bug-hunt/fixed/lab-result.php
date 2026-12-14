<?php
// ✅ FIX BUG-02: the only way to get a lab-result PDF:  lab-result.php?id=2
// The files live in storage/lab-results/ under random names. storage/.htaccess blocks direct downloads (Apache);
// tools/dev-router.php does the same for "php -S".
require __DIR__ . '/app/boot.php';

$user = require_role('patient');

// ✅ FIX BUG-02: looked up by id AND owner. Someone else's result gets the same 404 as one that doesn't exist.
$lab = one('SELECT id, file_name FROM lab_results WHERE id = ? AND patient_id = ?', [id_from($_GET), $user['id']]);
$path = $lab ? __DIR__ . '/storage/lab-results/' . basename($lab['file_name']) : '';
if (!$lab || !is_file($path)) {
    deny(404);
}

header_remove('Content-Security-Policy');      // object-src 'none' would stop the browser's built-in PDF viewer
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="lab-result-' . (int) $lab['id'] . '.pdf"');
header('Cache-Control: private, no-store');
readfile($path);
