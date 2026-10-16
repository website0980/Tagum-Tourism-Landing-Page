<?php
$databasePath = tempnam(sys_get_temp_dir(), 'tagum-inquiries-');
if ($databasePath === false) {
    throw new RuntimeException('Could not allocate a temporary SQLite database.');
}
unlink($databasePath);
putenv('TAGUM_DATABASE_PATH=' . $databasePath);
require_once dirname(__DIR__) . '/database/setup_itinerary_inquiries.php';
require_once dirname(__DIR__) . '/admin/config.php';

function inquirySmokeAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

try {
    ensureItineraryInquiriesTable();
    ensureItineraryInquiriesTable();
    $database = adminAuthDatabase();
    $database->exec('CREATE TABLE destinations (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
    $database->exec("INSERT INTO destinations (id, name) VALUES (1, 'Smoke Destination')");
    $columns = [];
    $columnResult = $database->query('PRAGMA table_info(itinerary_inquiries)');
    while ($column = $columnResult->fetchArray(SQLITE3_ASSOC)) {
        $columns[$column['name']] = true;
    }
    inquirySmokeAssert(isset($columns['consent_at'], $columns['notification_status'], $columns['admin_notes']), 'Inquiry table schema is missing expected tracking fields.');
    inquirySmokeAssert(!function_exists('updateItineraryInquiryNotification'), 'Email notification update helper should not be available.');
    $database->close();

    $id = insertItineraryInquiry([
        'package_key' => 'custom',
        'destination_ids' => [1],
        'destination_names' => ['Smoke Destination'],
        'visitor_name' => 'Test Visitor',
        'visitor_email' => 'visitor@example.test',
        'visitor_phone' => '',
        'visit_date' => '',
        'party_size' => 2,
        'visitor_notes' => 'Please contact me.',
    ]);
    $database = adminAuthDatabase();
    $lookup = $database->prepare('SELECT * FROM itinerary_inquiries WHERE id = :id');
    $lookup->bindValue(':id', $id, SQLITE3_INTEGER);
    $inquiry = $lookup->execute()->fetchArray(SQLITE3_ASSOC);
    $database->close();
    inquirySmokeAssert($inquiry !== false, 'Inquiry was not persisted.');
    inquirySmokeAssert($inquiry['visitor_name'] === 'Test Visitor' && (int)$inquiry['privacy_consent'] === 1, 'Visitor information or consent did not persist.');
    inquirySmokeAssert($inquiry['notification_status'] === 'pending', 'Legacy notification column should remain at its compatibility default.');
    inquirySmokeAssert(json_decode($inquiry['destination_names'], true) === ['Smoke Destination'], 'Destination snapshot was not saved.');

    $token = generateCsrfToken();
    $_SESSION['csrf_token'] = $token;
    inquirySmokeAssert(validateCsrfToken($token), 'CSRF helper rejected the generated token.');
    inquirySmokeAssert(!validateCsrfToken('invalid-token'), 'CSRF helper accepted an invalid token.');

    echo "Itinerary inquiry persistence smoke test passed.\n";
} finally {
    if (is_file($databasePath)) {
        unlink($databasePath);
    }
}
