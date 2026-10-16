<?php
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/database/setup_itinerary_inquiries.php';
requireAuth();
ensureItineraryInquiriesTable();

$status = (string)($_GET['status'] ?? 'all');
if (!in_array($status, ['all', 'new', 'contacted', 'closed'], true)) {
    $status = 'all';
}
$search = trim((string)($_GET['q'] ?? ''));
$where = [];
$params = [];
if ($status !== 'all') {
    $where[] = 'status = :status';
    $params[':status'] = [$status, SQLITE3_TEXT];
}
if ($search !== '') {
    $where[] = '(visitor_name LIKE :search OR visitor_email LIKE :search OR visitor_phone LIKE :search OR destination_names LIKE :search)';
    $params[':search'] = ['%' . $search . '%', SQLITE3_TEXT];
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$database = adminAuthDatabase();
$query = $database->prepare('SELECT id, created_at, status, package_key, destination_names,
    visitor_name, visitor_email, visitor_phone, visit_date, party_size, visitor_notes, admin_notes
    FROM itinerary_inquiries' . $whereSql . ' ORDER BY created_at DESC, id DESC');
foreach ($params as $name => [$value, $type]) {
    $query->bindValue($name, $value, $type);
}
$result = $query->execute();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="itinerary-inquiries-' . date('Y-m-d') . '.csv"');
header('X-Content-Type-Options: nosniff');
$output = fopen('php://output', 'wb');
fwrite($output, "\xEF\xBB\xBF");
$writeCsvRow = static function ($handle, array $values): void {
    $safeValues = array_map(static function ($value): string {
        $value = (string)$value;
        if (preg_match('/\A[\s]*[=+@-]/u', $value)) {
            $value = "'" . $value;
        }
        return $value;
    }, $values);
    fputcsv($handle, $safeValues);
};
$writeCsvRow($output, ['ID', 'Created at', 'Status', 'Receipt', 'Package', 'Destinations', 'Visitor name', 'Email', 'Phone', 'Visit date', 'Party size', 'Visitor notes', 'Internal notes']);
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $destinations = json_decode((string)$row['destination_names'], true);
    $destinations = is_array($destinations) ? implode('; ', $destinations) : '';
    $package = $row['package_key'] === 'custom' ? 'Custom itinerary' : 'Set ' . $row['package_key'];
    $writeCsvRow($output, [
        $row['id'], $row['created_at'], $row['status'], 'Submitted', $package,
        $destinations, $row['visitor_name'], $row['visitor_email'], $row['visitor_phone'],
        $row['visit_date'], $row['party_size'], $row['visitor_notes'], $row['admin_notes']
    ]);
}
fclose($output);
$database->close();
