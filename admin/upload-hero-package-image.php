<?php
require_once 'config.php';
requireAuth();

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Use POST to upload an image.']);
    exit;
}

if (!validateCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Your session expired. Refresh the page and try again.']);
    exit;
}

$file = $_FILES['image_file'] ?? null;
if (!is_array($file)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Choose an image to upload.']);
    exit;
}

$result = saveHeroPackageImage($file);
if (!$result['success']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $result['error']]);
    exit;
}

echo json_encode(['success' => true, 'path' => $result['path']]);
