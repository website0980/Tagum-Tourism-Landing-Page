<?php
require_once 'config.php';
requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

registerLegacyMediaExceptionHandler();
$pdo = connectLegacyMediaDatabase();

// Create table if not exists
$pdo->exec("CREATE TABLE IF NOT EXISTS media_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type ENUM('image','audio','video') NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Initialize variables
$message = '';
$edit_file = null;

function legacyMediaBaseDir(): string {
    $base = realpath(__DIR__ . '/../assets/media');
    return $base !== false ? $base : '';
}

function normalizeLegacyMediaPath($path): string {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    $base = legacyMediaBaseDir();
    if ($base === '') {
        return '';
    }
    $candidate = basename(str_replace('\\', '/', $path));
    if ($candidate === '' || $candidate === '.' || $candidate === '..') {
        return '';
    }
    $full = $base . DIRECTORY_SEPARATOR . $candidate;
    $real = realpath($full);
    if ($real === false || strpos($real, $base) !== 0 || !is_file($real)) {
        return '';
    }
    return '../assets/media/' . $candidate;
}

function resolveLegacyMediaFile($path): string {
    $normalized = normalizeLegacyMediaPath($path);
    if ($normalized === '') {
        return '';
    }
    $base = legacyMediaBaseDir();
    $candidate = basename($normalized);
    return $base !== '' ? ($base . DIRECTORY_SEPARATOR . $candidate) : '';
}

// Handle Edit Form: load existing file
if(isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM media_files WHERE id=?");
    $stmt->execute([$edit_id]);
    $edit_file = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle Upload / Update
if($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Default to existing file if editing
    $file_path = '';
    if ($edit_file && isset($edit_file['file_path'])) {
        $file_path = normalizeLegacyMediaPath($edit_file['file_path']);
    }
    $postedCurrent = normalizeLegacyMediaPath($_POST['current_file'] ?? '');
    if ($postedCurrent !== '') {
        $file_path = $postedCurrent;
    }
    $type = $edit_file['type'] ?? 'image';
    $name = trim((string)($_POST['name'] ?? ''));

    // Uploads disabled - image upload removed

    // Insert or Update DB
    if(isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
        $stmt = $pdo->prepare("UPDATE media_files SET name=?, type=?, file_path=? WHERE id=?");
        $stmt->execute([$name, $type, $file_path, (int)$_POST['edit_id']]);
        $message = '<div class="alert alert-success">File updated successfully!</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO media_files (name,type,file_path) VALUES (?,?,?)");
        $stmt->execute([$name, $type, $file_path]);
        $message = '<div class="alert alert-success">File uploaded successfully!</div>';
    }
}

// Handle Delete
if(isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("SELECT file_path FROM media_files WHERE id=?");
    $stmt->execute([(int)$_POST['delete_id']]);
    $row = $stmt->fetch();
    if($row) {
        $abs = resolveLegacyMediaFile($row['file_path'] ?? '');
        if ($abs !== '' && file_exists($abs)) unlink($abs);
    }
    $stmt = $pdo->prepare("DELETE FROM media_files WHERE id=?");
    $stmt->execute([(int)$_POST['delete_id']]);
    $message = '<div class="alert alert-success">File deleted!</div>';
}

// Load all media
$stmt = $pdo->query("SELECT * FROM media_files ORDER BY upload_date DESC");
$media_files = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media CRUD - Tagum Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="admin-title">
                <h2><?php echo $edit_file ? 'Edit Media' : 'Upload New Media'; ?></h2>
            </div>
            <div class="admin-nav">
                <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="admin-main">
        <div class="admin-container">
            <?php if($message): echo $message; endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="edit_id" value="<?php echo $edit_file['id'] ?? ''; ?>">
                <input type="hidden" name="current_file" value="<?php echo htmlspecialchars(normalizeLegacyMediaPath($edit_file['file_path'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

                <label>Name:</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($edit_file['name'] ?? ''); ?>" optional>

                <label>File (optional when editing)</label>
                <!-- Uploads disabled -->
                <?php if($edit_file): ?>
                    <p>Current file: <?php echo htmlspecialchars(basename($edit_file['file_path'])); ?></p>
                <?php endif; ?>

                <button type="submit"><?php echo $edit_file ? 'Update' : 'Upload'; ?></button>
                <a href="media-crud.php" class="btn btn-secondary">Cancel</a>
            </form>

            <!-- Files List -->
            <h2>All Files</h2>
            <table>
                <tr><th>ID</th><th>Name</th><th>Type</th><th>File</th><th>Date</th><th>Actions</th></tr>
                <?php foreach ($media_files as $file): ?>
                    <tr>
                        <td><?php echo $file['id']; ?></td>
                        <td><?php echo htmlspecialchars($file['name']); ?></td>
                        <td><?php echo ucfirst($file['type']); ?></td>
                        <td><?php echo htmlspecialchars(basename($file['file_path'])); ?></td>
                        <td><?php echo $file['upload_date']; ?></td>
                        <td>
                            <a href="?edit=<?php echo $file['id']; ?>">Edit</a>
                            <form method="POST" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="delete_id" value="<?php echo $file['id']; ?>">
                                <button onclick="return confirm('Delete?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </main>
</body>
</html>
