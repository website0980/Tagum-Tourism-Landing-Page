<?php
require_once dirname(__DIR__) . '/includes/database_path.php';

function ensureItineraryInquiriesTable(): void
{
    $databasePath = appDatabasePath();
    $directory = dirname($databasePath);
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the application database directory.');
    }

    $database = new SQLite3($databasePath, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
    $database->enableExceptions(true);
    try {
        $database->exec('CREATE TABLE IF NOT EXISTS itinerary_inquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            package_key TEXT NOT NULL CHECK (package_key IN ("A", "B", "C", "custom")),
            destination_ids TEXT NOT NULL,
            destination_names TEXT NOT NULL,
            visitor_name TEXT NOT NULL,
            visitor_email TEXT,
            visitor_phone TEXT,
            visit_date TEXT,
            party_size INTEGER NOT NULL CHECK (party_size BETWEEN 1 AND 50),
            visitor_notes TEXT,
            privacy_consent INTEGER NOT NULL DEFAULT 0 CHECK (privacy_consent IN (0, 1)),
            consent_at TEXT,
            status TEXT NOT NULL DEFAULT "new" CHECK (status IN ("new", "contacted", "closed")),
            admin_notes TEXT NOT NULL DEFAULT "",
            notification_status TEXT NOT NULL DEFAULT "pending" CHECK (notification_status IN ("pending", "sent", "failed")),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_by INTEGER
        )');
        $database->exec('CREATE INDEX IF NOT EXISTS idx_itinerary_inquiries_status_created ON itinerary_inquiries(status, created_at DESC)');
        $database->exec('CREATE INDEX IF NOT EXISTS idx_itinerary_inquiries_created ON itinerary_inquiries(created_at DESC)');
    } finally {
        $database->close();
    }
}

function insertItineraryInquiry(array $data): int
{
    ensureItineraryInquiriesTable();
    $database = new SQLite3(appDatabasePath(), SQLITE3_OPEN_READWRITE);
    $database->enableExceptions(true);
    try {
        $insert = $database->prepare('INSERT INTO itinerary_inquiries (
            package_key, destination_ids, destination_names, visitor_name, visitor_email,
            visitor_phone, visit_date, party_size, visitor_notes, privacy_consent, consent_at
        ) VALUES (
            :package_key, :destination_ids, :destination_names, :visitor_name, :visitor_email,
            :visitor_phone, :visit_date, :party_size, :visitor_notes, 1, CURRENT_TIMESTAMP
        )');
        $insert->bindValue(':package_key', $data['package_key'], SQLITE3_TEXT);
        $insert->bindValue(':destination_ids', json_encode($data['destination_ids'], JSON_THROW_ON_ERROR), SQLITE3_TEXT);
        $insert->bindValue(':destination_names', json_encode($data['destination_names'], JSON_THROW_ON_ERROR), SQLITE3_TEXT);
        $insert->bindValue(':visitor_name', $data['visitor_name'], SQLITE3_TEXT);
        $insert->bindValue(':visitor_email', $data['visitor_email'] !== '' ? $data['visitor_email'] : null, $data['visitor_email'] !== '' ? SQLITE3_TEXT : SQLITE3_NULL);
        $insert->bindValue(':visitor_phone', $data['visitor_phone'] !== '' ? $data['visitor_phone'] : null, $data['visitor_phone'] !== '' ? SQLITE3_TEXT : SQLITE3_NULL);
        $insert->bindValue(':visit_date', $data['visit_date'] !== '' ? $data['visit_date'] : null, $data['visit_date'] !== '' ? SQLITE3_TEXT : SQLITE3_NULL);
        $insert->bindValue(':party_size', $data['party_size'], SQLITE3_INTEGER);
        $insert->bindValue(':visitor_notes', $data['visitor_notes'] !== '' ? $data['visitor_notes'] : null, $data['visitor_notes'] !== '' ? SQLITE3_TEXT : SQLITE3_NULL);
        $insert->execute();
        return $database->lastInsertRowID();
    } finally {
        $database->close();
    }
}

