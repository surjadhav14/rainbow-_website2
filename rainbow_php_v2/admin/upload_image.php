<?php
/**
 * upload_image.php  –  Shared image uploader for admin (Gallery, Products, Services)
 * Returns JSON: { "success": true, "url": "/uploads/filename.jpg" }
 *            or { "success": false, "error": "..." }
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

header('Content-Type: application/json');

$allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$maxSize     = 5 * 1024 * 1024; // 5 MB

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['image'])) {
    echo json_encode(['success' => false, 'error' => 'No file received.']);
    exit;
}

$file = $_FILES['image'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $msgs = [
        UPLOAD_ERR_INI_SIZE   => 'File too large (server limit).',
        UPLOAD_ERR_FORM_SIZE  => 'File too large (form limit).',
        UPLOAD_ERR_PARTIAL    => 'Upload was incomplete.',
        UPLOAD_ERR_NO_FILE    => 'No file selected.',
        UPLOAD_ERR_NO_TMP_DIR => 'No temp directory.',
        UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk.',
        UPLOAD_ERR_EXTENSION  => 'Upload blocked by server.',
    ];
    echo json_encode(['success' => false, 'error' => $msgs[$file['error']] ?? 'Upload error.']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'File must be under 5 MB.']);
    exit;
}

// Verify MIME via finfo (not just extension)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowedMime)) {
    echo json_encode(['success' => false, 'error' => 'Only JPG, PNG, WEBP, or GIF images allowed.']);
    exit;
}

$ext      = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime];
$filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destDir  = __DIR__ . '/../uploads/';
$destPath = $destDir . $filename;

if (!is_dir($destDir)) {
    mkdir($destDir, 0755, true);
}

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    echo json_encode(['success' => false, 'error' => 'Failed to save file. Check folder permissions.']);
    exit;
}

// Return a root-relative URL
echo json_encode(['success' => true, 'url' => '/uploads/' . $filename]);
