<?php
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/database/setup_itinerary_inquiries.php';
requireAuth();
ensureItineraryInquiriesTable();

$currentAdmin = currentAdminUser();
$canManageInquiries = adminCan('inquiries', 'manage', $currentAdmin);
$message = '';
$messageType = 'success';
$allowedStatuses = ['new', 'contacted', 'closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageInquiries) {
        http_response_code(403);
        exit('You do not have permission to update inquiries.');
    }
    if (!validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $message = 'Your session expired. Refresh and try again.';
        $messageType = 'error';
    } else {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = (string)($_POST['status'] ?? '');
        $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));
        if ($id === false || !in_array($status, $allowedStatuses, true) || strlen($adminNotes) > 4000) {
            $message = 'The inquiry update is invalid.';
            $messageType = 'error';
        } else {
            try {
                $database = adminAuthDatabase();
                $update = $database->prepare('UPDATE itinerary_inquiries
                    SET status = :status, admin_notes = :admin_notes, updated_at = CURRENT_TIMESTAMP, updated_by = :updated_by
                    WHERE id = :id');
                $update->bindValue(':status', $status, SQLITE3_TEXT);
                $update->bindValue(':admin_notes', $adminNotes, SQLITE3_TEXT);
                $update->bindValue(':updated_by', (int)$currentAdmin['id'], SQLITE3_INTEGER);
                $update->bindValue(':id', $id, SQLITE3_INTEGER);
                $update->execute();
                $message = $database->changes() > 0 ? 'Inquiry updated.' : 'Inquiry saved.';
                $database->close();
            } catch (Throwable $exception) {
                $message = 'The inquiry could not be updated.';
                $messageType = 'error';
            }
        }
    }
}

$statusFilter = (string)($_GET['status'] ?? 'all');
if ($statusFilter !== 'all' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}
$search = trim((string)($_GET['q'] ?? ''));
$database = adminAuthDatabase();
$where = [];
$parameters = [];
if ($statusFilter !== 'all') {
    $where[] = 'status = :status';
    $parameters[':status'] = [$statusFilter, SQLITE3_TEXT];
}
if ($search !== '') {
    $where[] = '(visitor_name LIKE :search OR visitor_email LIKE :search OR visitor_phone LIKE :search OR destination_names LIKE :search)';
    $parameters[':search'] = ['%' . $search . '%', SQLITE3_TEXT];
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 25;
$countStatement = $database->prepare('SELECT COUNT(*) FROM itinerary_inquiries' . $whereSql);
foreach ($parameters as $name => [$value, $type]) {
    $countStatement->bindValue($name, $value, $type);
}
$totalCount = (int)$countStatement->execute()->fetchArray(SQLITE3_NUM)[0];
$totalPages = max(1, (int)ceil($totalCount / $pageSize));
$page = min($page, $totalPages);
$list = $database->prepare('SELECT * FROM itinerary_inquiries' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
foreach ($parameters as $name => [$value, $type]) {
    $list->bindValue($name, $value, $type);
}
$list->bindValue(':limit', $pageSize, SQLITE3_INTEGER);
$list->bindValue(':offset', ($page - 1) * $pageSize, SQLITE3_INTEGER);
$result = $list->execute();
$inquiries = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $inquiries[] = $row;
}
$database->close();

$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$queryString = http_build_query(array_filter(['status' => $statusFilter, 'q' => $search], static fn($value) => $value !== '' && $value !== 'all'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Itinerary Inquiries - Tourism Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .inquiry-toolbar{display:flex;gap:.75rem;align-items:end;flex-wrap:wrap;margin:1rem 0}
        .inquiry-toolbar label,.inquiry-card label{display:grid;gap:.35rem;font-weight:600}
        .inquiry-toolbar input,.inquiry-toolbar select,.inquiry-card select,.inquiry-card textarea{padding:.6rem;border:1px solid #cbd5d1;border-radius:5px}
        .inquiry-list{display:grid;gap:1rem}.inquiry-card{background:#fff;border:1px solid #d7e1da;border-radius:8px;padding:1rem}
        .inquiry-card h3{margin:.15rem 0}.inquiry-meta{display:flex;gap:.75rem;flex-wrap:wrap;color:#596579;font-size:.9rem}
        .inquiry-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem;margin:.75rem 0}
        .inquiry-notes{white-space:pre-wrap;overflow-wrap:anywhere}.inquiry-card form{display:grid;gap:.75rem;margin-top:1rem}
        .inquiry-card textarea{min-height:90px}.inquiry-actions{display:flex;gap:.75rem;align-items:center;flex-wrap:wrap}
        .inquiry-pagination{display:flex;gap:.75rem;justify-content:center;margin:1.25rem}.inquiry-status{font-weight:700;text-transform:capitalize}
    </style>
</head>
<body>
<header class="admin-header"><div class="admin-header-content"><div class="admin-title"><span>Itinerary Inquiries</span></div><div class="admin-nav"><span class="admin-user">Welcome, <strong><?php echo $escape($currentAdmin['username']); ?></strong></span><a href="dashboard.php" class="btn btn-primary tab-btn">Dashboard</a><a href="logout.php" class="btn btn-primary tab-btn logout-btn">Logout</a></div></div></header>
<main class="admin-main"><div class="admin-container">
    <?php if ($message !== ''): ?><div class="alert alert-<?php echo $escape($messageType); ?>" role="status"><?php echo $escape($message); ?></div><?php endif; ?>
    <h1>Itinerary Inquiries</h1>
    <p>Review visitor requests and follow up using the contact details provided.</p>
    <form class="inquiry-toolbar" method="get">
        <label>Status<select name="status"><option value="all">All statuses</option><?php foreach ($allowedStatuses as $status): ?><option value="<?php echo $escape($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>><?php echo ucfirst($escape($status)); ?></option><?php endforeach; ?></select></label>
        <label>Search<input type="search" name="q" maxlength="100" value="<?php echo $escape($search); ?>" placeholder="Visitor or destination"></label>
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($canManageInquiries): ?><a class="btn btn-primary" href="itinerary-inquiries-export.php<?php echo $queryString !== '' ? '?' . $escape($queryString) : ''; ?>">Export CSV</a><?php endif; ?>
    </form>
    <p><?php echo $totalCount; ?> inquiry<?php echo $totalCount === 1 ? '' : 'ies'; ?> · Page <?php echo $page; ?> of <?php echo $totalPages; ?></p>
    <div class="inquiry-list">
    <?php if (!$inquiries): ?><div class="empty-state"><p>No itinerary inquiries match this filter.</p></div><?php endif; ?>
    <?php foreach ($inquiries as $inquiry):
        $destinationNames = json_decode((string)$inquiry['destination_names'], true);
        $destinationNames = is_array($destinationNames) ? $destinationNames : [];
    ?>
        <article class="inquiry-card">
            <div class="inquiry-meta"><span>Inquiry #<?php echo (int)$inquiry['id']; ?></span><span><?php echo $escape($inquiry['created_at']); ?></span><span class="inquiry-status"><?php echo $escape($inquiry['status']); ?></span><span>Receipt: Submitted</span></div>
            <h3><?php echo $escape($inquiry['visitor_name']); ?> · <?php echo $inquiry['package_key'] === 'custom' ? 'Custom itinerary' : 'Set ' . $escape($inquiry['package_key']); ?></h3>
            <div class="inquiry-grid">
                <div><strong>Destinations</strong><p><?php echo $escape(implode(', ', $destinationNames)); ?></p></div>
                <div><strong>Contact</strong><p><?php echo $escape($inquiry['visitor_email'] ?: 'No email'); ?><br><?php echo $escape($inquiry['visitor_phone'] ?: 'No phone'); ?></p></div>
                <div><strong>Visit details</strong><p>Date: <?php echo $escape($inquiry['visit_date'] ?: 'Not specified'); ?><br>Party size: <?php echo (int)$inquiry['party_size']; ?></p></div>
            </div>
            <?php if ((string)$inquiry['visitor_notes'] !== ''): ?><p><strong>Visitor notes</strong></p><p class="inquiry-notes"><?php echo $escape($inquiry['visitor_notes']); ?></p><?php endif; ?>
            <?php if ((string)$inquiry['admin_notes'] !== ''): ?><p><strong>Internal notes</strong></p><p class="inquiry-notes"><?php echo $escape($inquiry['admin_notes']); ?></p><?php endif; ?>
            <?php if ($canManageInquiries): ?>
            <details><summary>Update inquiry</summary>
                <form method="post">
                    <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$inquiry['id']; ?>">
                    <label>Status<select name="status" required><?php foreach ($allowedStatuses as $status): ?><option value="<?php echo $escape($status); ?>" <?php echo $inquiry['status'] === $status ? 'selected' : ''; ?>><?php echo ucfirst($escape($status)); ?></option><?php endforeach; ?></select></label>
                    <label>Internal notes<textarea name="admin_notes" maxlength="4000"><?php echo $escape($inquiry['admin_notes']); ?></textarea></label>
                    <button class="btn btn-primary" type="submit">Save update</button>
                </form>
            </details>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?><nav class="inquiry-pagination" aria-label="Inquiry pages"><?php if ($page > 1): ?><a href="?<?php echo $escape(http_build_query(array_filter(['status' => $statusFilter, 'q' => $search, 'page' => $page - 1], static fn($value) => $value !== '' && $value !== 'all'))); ?>">Previous</a><?php endif; ?><?php if ($page < $totalPages): ?><a href="?<?php echo $escape(http_build_query(array_filter(['status' => $statusFilter, 'q' => $search, 'page' => $page + 1], static fn($value) => $value !== '' && $value !== 'all'))); ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</div></main>
</body>
</html>
