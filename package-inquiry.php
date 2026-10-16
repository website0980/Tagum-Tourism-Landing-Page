<?php
require_once __DIR__ . '/admin/config.php';
require_once __DIR__ . '/database/setup_itinerary_inquiries.php';

if (!function_exists('packageInquiryRedirect')) {
    function packageInquiryRedirect(string $status): void
    {
        $_SESSION['package_inquiry_status'] = $status;
        header('Location: index.php#featured', true, 303);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#featured', true, 303);
    exit;
}

if (!validateCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
    packageInquiryRedirect('failed');
}

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    packageInquiryRedirect('submitted');
}

$lastSubmission = (int) ($_SESSION['package_inquiry_last_submission'] ?? 0);
if ($lastSubmission > 0 && time() - $lastSubmission < 20) {
    packageInquiryRedirect('failed');
}

$visitorName = trim((string) ($_POST['visitor_name'] ?? ''));
$visitorEmail = trim((string) ($_POST['visitor_email'] ?? ''));
$visitorPhone = trim((string) ($_POST['visitor_phone'] ?? ''));
$visitDate = trim((string) ($_POST['visit_date'] ?? ''));
$partySize = filter_var($_POST['party_size'] ?? null, FILTER_VALIDATE_INT);
$visitorNotes = trim(strip_tags((string) ($_POST['visitor_notes'] ?? '')));
$packageKey = trim((string) ($_POST['package_key'] ?? 'custom'));
$selectedIds = $_POST['selected_destination_ids'] ?? [];
$privacyConsent = (string) ($_POST['privacy_consent'] ?? '') === '1';

if (
    $visitorName === '' || strlen($visitorName) > 400 ||
    (!$visitorEmail && !$visitorPhone) ||
    ($visitorEmail !== '' && (!filter_var($visitorEmail, FILTER_VALIDATE_EMAIL) || strlen($visitorEmail) > 254)) ||
    strlen($visitorPhone) > 30 ||
    ($partySize === false || $partySize < 1 || $partySize > 50) ||
    (!$privacyConsent) ||
    !in_array($packageKey, ['A', 'B', 'C', 'custom'], true) ||
    !is_array($selectedIds) || count($selectedIds) < 1 || count($selectedIds) > 50 ||
    strlen($visitorNotes) > 4000
) {
    packageInquiryRedirect('failed');
}

if ($visitDate !== '') {
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $visitDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$parsedDate || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $parsedDate->format('Y-m-d') !== $visitDate || $parsedDate < new DateTimeImmutable('today')) {
        packageInquiryRedirect('failed');
    }
}

$normalizedIds = [];
foreach ($selectedIds as $id) {
    $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($validatedId === false) {
        packageInquiryRedirect('failed');
    }
    $normalizedIds[$validatedId] = $validatedId;
}

try {
    ensureItineraryInquiriesTable();
    $db = new SQLite3(appDatabasePath(), SQLITE3_OPEN_READWRITE);
    $db->enableExceptions(true);
    $placeholders = implode(',', array_fill(0, count($normalizedIds), '?'));
    $statement = $db->prepare("SELECT id, name FROM destinations WHERE id IN ($placeholders) ORDER BY name COLLATE NOCASE");
    foreach (array_values($normalizedIds) as $index => $id) {
        $statement->bindValue($index + 1, $id, SQLITE3_INTEGER);
    }
    $result = $statement->execute();
    $destinationNames = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $destinationNames[] = (string) $row['name'];
    }

    if (count($destinationNames) !== count($normalizedIds)) {
        $db->close();
        packageInquiryRedirect('failed');
    }
    $db->close();
    $inquiryId = insertItineraryInquiry([
        'package_key' => $packageKey,
        'destination_ids' => array_values($normalizedIds),
        'destination_names' => $destinationNames,
        'visitor_name' => $visitorName,
        'visitor_email' => $visitorEmail,
        'visitor_phone' => $visitorPhone,
        'visit_date' => $visitDate,
        'party_size' => $partySize,
        'visitor_notes' => $visitorNotes,
    ]);
} catch (Throwable $exception) {
    packageInquiryRedirect('failed');
}

$_SESSION['package_inquiry_last_submission'] = time();
packageInquiryRedirect('submitted');