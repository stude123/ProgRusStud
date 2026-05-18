<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Image upload failed.'
    ]);
    exit();
}

$file = $_FILES['image'];

if ($file['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'The image is too large. Maximum size is 5 MB.'
    ]);
    exit();
}

$imageInfo = @getimagesize($file['tmp_name']);
if ($imageInfo === false) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'The uploaded file is not a valid image.'
    ]);
    exit();
}

$allowedMimeTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp'
];

$mimeType = $imageInfo['mime'] ?? '';
if (!isset($allowedMimeTypes[$mimeType])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Only JPG, PNG, GIF, and WEBP files are allowed.'
    ]);
    exit();
}

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'theory';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create upload directory.'
    ]);
    exit();
}

$filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeTypes[$mimeType];
$targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save the uploaded image.'
    ]);
    exit();
}

echo json_encode([
    'success' => true,
    'url' => 'uploads/theory/' . $filename
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
