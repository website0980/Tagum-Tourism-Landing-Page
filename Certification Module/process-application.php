<?php

require_once dirname(__DIR__) . '/includes/accommodation_form_helpers.php';

$errors = [];
$successId = null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

if (
    !isset($_POST['csrf_token'], $_SESSION['accommodation_csrf']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals((string) $_SESSION['accommodation_csrf'], $_POST['csrf_token'])
) {
    $errors[] = 'Your session expired. Please refresh the form and try again.';
    return;
}

$honeypot = $_POST['website'] ?? '';
if (!is_string($honeypot) || trim($honeypot) !== '') {
    $errors[] = 'Unable to submit the application. Please try again.';
    return;
}

$lastSubmission = (int) ($_SESSION['accommodation_last_submission'] ?? 0);
if ($lastSubmission > 0 && time() - $lastSubmission < 30) {
    $errors[] = 'Please wait before submitting another application.';
    return;
}

$scalarFields = [
    'certification_track', 'application_type', 'application_date', 'establishment_name',
    'owner_name', 'address', 'telephone', 'mobile_number', 'email', 'facebook',
    'category', 'other_category_text', 'year_started', 'total_rooms', 'total_capacity',
    'total_employees', 'male_employees', 'female_employees', 'previous_certificate',
    'renewal_date'
];
foreach ($scalarFields as $field) {
    if (isset($_POST[$field]) && !is_scalar($_POST[$field])) {
        $errors[] = 'Please check the submitted form values.';
        return;
    }
}
foreach (['room_type_name', 'room_type_rate', 'room_type_number', 'amenity_name'] as $field) {
    if (isset($_POST[$field]) && (!is_array($_POST[$field]) || count($_POST[$field]) > 50)) {
        $errors[] = 'Please check the submitted form values.';
        return;
    }
    if (isset($_POST[$field])) {
        foreach ($_POST[$field] as $value) {
            if (!is_scalar($value)) {
                $errors[] = 'Please check the submitted form values.';
                return;
            }
        }
    }
}

$data = parseAccommodationFormPost($_POST);
$errors = validateAccommodationApplication($data);

if (!empty($errors)) {
    return;
}

$successId = saveAccommodationApplication($data);

if ($successId) {
    $_SESSION['accommodation_last_submission'] = time();
    $_SESSION['accommodation_csrf'] = bin2hex(random_bytes(32));
    // Preserve certification track so application-success can send user back to correct hotel tab.
    $track = $data['certification_track'] ?? null;
    $trackParam = ($track === 'dot_accredited') ? 'dot' : 'local';
    header('Location: application-success.php?id=' . (int)$successId . '&track=' . $trackParam);
    exit;
}

$errors[] = 'Unable to save your application. Please try again.';