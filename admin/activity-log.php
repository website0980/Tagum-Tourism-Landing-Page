<?php
require_once __DIR__ . '/config.php';
requireAuth();

// Super Admin only: this is the master audit trail of who changed the website.
$currentAdmin = currentAdminUser();
if (!$currentAdmin || (int)$currentAdmin['is_super_admin'] !== 1) {
    renderAdminAccessDenied('Activity log is restricted', 'Only a Super Admin can review the site activity log.');
}

$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$actionLabels = adminActivityActions();
$moduleLabels = adminActivityModules();

// Build filters from the query string.
$filters = [];
$filterUserId = (int)($_GET['user_id'] ?? 0);
if ($filterUserId > 0) {
    $filters['user_id'] = $filterUserId;
}
$filterModule = trim((string)($_GET['module'] ?? ''));
if ($filterModule !== '' && array_key_exists($filterModule, $moduleLabels)) {
    $filters['module'] = $filterModule;
}
$filterAction = trim((string)($_GET['action'] ?? ''));
if ($filterAction !== '' && array_key_exists($filterAction, $actionLabels)) {
    $filters['action'] = $filterAction;
}
$filterSearch = trim((string)($_GET['q'] ?? ''));
if ($filterSearch !== '') {
    $filters['search'] = substr($filterSearch, 0, 100);
}
$filterFrom = trim((string)($_GET['from'] ?? ''));
if ($filterFrom !== '' && ($ts = strtotime($filterFrom)) !== false) {
    $filters['date_from'] = $ts;
}
$filterTo = trim((string)($_GET['to'] ?? ''));
if ($filterTo !== '' && ($ts = strtotime($filterTo . ' 23:59:59')) !== false) {
    $filters['date_to'] = $ts;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 50;
$totalCount = countAdminActivityLog($filters);
$totalPages = max(1, (int)ceil($totalCount / $pageSize));
$page = min($page, $totalPages);
$entries = getAdminActivityLog($filters, $pageSize, ($page - 1) * $pageSize);

// Distinct users for the filter dropdown.
$database = adminAuthDatabase();
$userResult = $database->query('SELECT id, username FROM admin_users ORDER BY username COLLATE NOCASE');
$filterUsers = [];
while ($row = $userResult->fetchArray(SQLITE3_ASSOC)) {
    $filterUsers[] = $row;
}
$database->close();

$queryString = http_build_query(array_filter([
    'user_id' => $filterUserId > 0 ? $filterUserId : '',
    'module' => $filters['module'] ?? '',
    'action' => $filters['action'] ?? '',
    'q' => $filters['search'] ?? '',
    'from' => $filterFrom,
    'to' => $filterTo
], static fn($value) => $value !== '' && $value !== null));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log - Tourism Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .log-toolbar{display:flex;gap:.75rem;align-items:end;flex-wrap:wrap;margin:1rem 0}
        .log-toolbar label{display:grid;gap:.35rem;font-weight:600}
        .log-toolbar input,.log-toolbar select{padding:.6rem;border:1px solid #cbd5d1;border-radius:5px}
        .log-table{width:100%;border-collapse:collapse;background:#fff}
        .log-table th,.log-table td{padding:.6rem .7rem;border-bottom:1px solid #e2e8e4;text-align:left;vertical-align:top;font-size:.92rem}
        .log-table th{background:#f3f6f4;font-weight:700;white-space:nowrap}
        .log-table tr:hover td{background:#fafcfb}
        .log-action{display:inline-block;padding:.15rem .5rem;border-radius:999px;background:#e7f4ec;color:#1d5a3d;font-weight:700;font-size:.8rem;white-space:nowrap}
        .log-action.is-danger{background:#fdecec;color:#a12626}
        .log-meta{color:#596579;font-size:.85rem}
        .log-pagination{display:flex;gap:.75rem;justify-content:center;margin:1.25rem}
        .log-empty{padding:2rem;text-align:center;color:#596579}
    </style>
</head>
<body>
<header class="admin-header"><div class="admin-header-content"><div class="admin-title"><span>Activity Log</span></div><div class="admin-nav"><span class="admin-user">Welcome, <strong><?php echo $escape($currentAdmin['username']); ?></strong></span><a href="dashboard.php" class="btn btn-primary tab-btn">Dashboard</a><a href="access-management.php" class="btn btn-primary tab-btn">Accounts &amp; Roles</a><a href="logout.php" class="btn btn-primary tab-btn logout-btn">Logout</a></div></div></header>
<main class="admin-main"><div class="admin-container">
    <h1>Site Activity Log</h1>
    <p>Every recorded admin action: who changed what, and when. <?php echo number_format($totalCount); ?> entr<?php echo $totalCount === 1 ? 'y' : 'ies'; ?> found.</p>

    <form class="log-toolbar" method="get">
        <label>User<select name="user_id"><option value="">All users</option><?php foreach ($filterUsers as $user): ?><option value="<?php echo (int)$user['id']; ?>" <?php echo $filterUserId === (int)$user['id'] ? 'selected' : ''; ?>><?php echo $escape($user['username']); ?></option><?php endforeach; ?></select></label>
        <label>Module<select name="module"><option value="">All modules</option><?php foreach ($moduleLabels as $key => $label): ?><option value="<?php echo $escape($key); ?>" <?php echo ($filters['module'] ?? '') === $key ? 'selected' : ''; ?>><?php echo $escape($label); ?></option><?php endforeach; ?></select></label>
        <label>Action<select name="action"><option value="">All actions</option><?php foreach ($actionLabels as $key => $label): ?><option value="<?php echo $escape($key); ?>" <?php echo ($filters['action'] ?? '') === $key ? 'selected' : ''; ?>><?php echo $escape($label); ?></option><?php endforeach; ?></select></label>
        <label>From<input type="date" name="from" value="<?php echo $escape($filterFrom); ?>"></label>
        <label>To<input type="date" name="to" value="<?php echo $escape($filterTo); ?>"></label>
        <label>Search<input type="search" name="q" maxlength="100" value="<?php echo $escape($filters['search'] ?? ''); ?>" placeholder="Summary, user, or ID"></label>
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($queryString !== ''): ?><a class="btn btn-primary" href="activity-log.php">Clear</a><?php endif; ?>
    </form>

    <div class="table-responsive">
        <?php if (empty($entries)): ?>
            <div class="log-empty">No activity matches these filters.</div>
        <?php else: ?>
            <table class="log-table">
                <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Module</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <?php
                        $actionKey = (string)$entry['action'];
                        $actionLabel = $actionLabels[$actionKey] ?? $actionKey;
                        $moduleLabel = $moduleLabels[$entry['module']] ?? ($entry['module'] !== '' ? $entry['module'] : '—');
                        $isDanger = in_array($actionKey, ['delete', 'login_failed', 'role_delete', 'user_delete'], true);
                    ?>
                    <tr>
                        <td class="log-meta"><?php echo $escape(date('M j, Y g:i A', (int)$entry['created_at'])); ?></td>
                        <td><?php echo $escape($entry['username'] !== '' ? $entry['username'] : '—'); ?><?php if ($entry['role_name'] !== ''): ?><div class="log-meta"><?php echo $escape($entry['role_name']); ?></div><?php endif; ?></td>
                        <td><span class="log-action<?php echo $isDanger ? ' is-danger' : ''; ?>"><?php echo $escape($actionLabel); ?></span></td>
                        <td><?php echo $escape($moduleLabel); ?></td>
                        <td><?php echo $escape($entry['summary']); ?><?php if (!empty($entry['entity_type'])): ?><div class="log-meta"><?php echo $escape($entry['entity_type']); ?><?php echo $entry['entity_id'] !== null && $entry['entity_id'] !== '' ? ' #' . $escape($entry['entity_id']) : ''; ?></div><?php endif; ?></td>
                        <td class="log-meta"><?php echo $escape($entry['ip']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="log-pagination">
            <?php if ($page > 1): ?><a class="btn btn-primary" href="?<?php echo $escape(http_build_query(array_filter(array_merge($_GET, ['page' => $page - 1]), static fn($v) => $v !== ''))); ?>">← Newer</a><?php endif; ?>
            <span class="log-meta">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
            <?php if ($page < $totalPages): ?><a class="btn btn-primary" href="?<?php echo $escape(http_build_query(array_filter(array_merge($_GET, ['page' => $page + 1]), static fn($v) => $v !== ''))); ?>">Older →</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div></main>
</body>
</html>
