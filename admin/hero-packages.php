<?php
require_once 'config.php';
requireAuth();

// Resolve an image path stored in the DB to a URL that works from the /admin/ directory.
// Handles full URLs, absolute paths, already-prefixed relative paths, and bare relative paths.
function adminImagePath($path) {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    // Full URL (http:// or https://) - leave as-is
    if (stripos($path, 'http') === 0) {
        return $path;
    }
    // Absolute path from site root (e.g. /images/...) - leave as-is
    if (strpos($path, '/') === 0) {
        return $path;
    }
    // Already prefixed to escape the /admin/ directory - leave as-is
    if (strpos($path, '../') === 0) {
        return $path;
    }
    // Bare relative path (e.g. images/destinations/...) - prepend ../ to escape /admin/
    return '../' . $path;
}

$packageMonth = (int) ($_GET['month'] ?? 0);
if ($packageMonth < 1 || $packageMonth > 12) {
    header('Location: dashboard.php?tab=carousel');
    exit();
}

$package = loadHeroPackage($packageMonth);
$package = array_merge([
    'active' => 0,
    'title' => '',
    'script' => '',
    'description' => '',
    'meta_1' => '',
    'meta_2' => '',
    'meta_3' => '',
    'cta' => '',
    'image_1' => '',
    'image_2' => '',
    'image_3' => '',
], $package);
$imageFields = ['image_1', 'image_2', 'image_3'];
$errors = [];
$pendingImagePaths = array_fill_keys($imageFields, '');

function resolveUploadedHeroPackageImage(string $path): ?string {
    $prefix = HERO_PACKAGES_IMAGES_URL;
    if ($path === '' || strpos($path, $prefix) !== 0) {
        return null;
    }

    $filename = substr($path, strlen($prefix));
    if ($filename === '' || basename($filename) !== $filename) {
        return null;
    }

    $directory = realpath(HERO_PACKAGES_IMAGES_DIR);
    $resolved = $directory !== false
        ? realpath($directory . DIRECTORY_SEPARATOR . $filename)
        : false;
    if ($resolved === false || dirname($resolved) !== $directory || !is_file($resolved)) {
        return null;
    }

    return $prefix . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid or expired session. Please refresh and try again.';
    }

    $packageData = [
        'month' => $packageMonth,
        'active' => isset($_POST['active']) ? 1 : 0,
        'title' => trim((string) ($_POST['title'] ?? '')),
        'script' => trim((string) ($_POST['script'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'meta_1' => trim((string) ($_POST['meta_1'] ?? '')),
        'meta_2' => trim((string) ($_POST['meta_2'] ?? '')),
        'meta_3' => trim((string) ($_POST['meta_3'] ?? '')),
        'cta' => trim((string) ($_POST['cta'] ?? '')),
    ];

    foreach (['title', 'script', 'description', 'meta_1', 'meta_2', 'meta_3', 'cta'] as $field) {
        if ($packageData[$field] === '') {
            $errors[] = 'Please complete every text field.';
        }
    }

    $uploadedImages = [];
    foreach ($imageFields as $field) {
        $postedImagePath = trim((string) ($_POST[$field . '_uploaded_path'] ?? ''));
        if ($postedImagePath !== '') {
            $resolvedImagePath = resolveUploadedHeroPackageImage($postedImagePath);
            if ($resolvedImagePath === null) {
                $errors[] = 'A replacement image could not be verified. Please upload it again.';
            } else {
                $pendingImagePaths[$field] = $resolvedImagePath;
                $uploadedImages[$field] = ['success' => true, 'path' => $resolvedImagePath];
            }
        } elseif (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $validation = validateImageUpload($_FILES[$field]);
            if (!$validation['success']) {
                $errors[] = $validation['error'];
            } else {
                $uploadedImages[$field] = saveHeroPackageImage($_FILES[$field]);
                if (!$uploadedImages[$field]['success']) {
                    $errors[] = $uploadedImages[$field]['error'];
                }
            }
        }
    }

    if (!$package) {
        foreach ($imageFields as $field) {
            if (empty($uploadedImages[$field])) {
                $errors[] = 'Upload one image in each of the three picture slots.';
            }
        }
    }

    if (empty($errors)) {
        $packageData['image_1'] = $uploadedImages['image_1']['path'] ?? $package['image_1'];
        $packageData['image_2'] = $uploadedImages['image_2']['path'] ?? $package['image_2'];
        $packageData['image_3'] = $uploadedImages['image_3']['path'] ?? $package['image_3'];
        if (saveHeroPackage($packageData)) {
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            header('Location: dashboard.php?tab=carousel&message=hero_package_saved&month=' . $packageMonth, true, 303);
            exit();
        }
        $errors[] = 'The package could not be saved.';
    }
}

$monthName = date('F', mktime(0, 0, 0, $packageMonth, 1, 2026));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $monthName; ?> Hero Package - Tagum Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-content">
            <div class="admin-title">
                <a href="dashboard.php?tab=carousel" class="back-link">← Carousel</a>
                <h1><?php echo $monthName; ?> Hero Package</h1>
            </div>
        </div>
    </header>

    <main class="admin-main">
        <div class="admin-container">
            <?php if ($errors): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?><p><?php echo htmlspecialchars($error); ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="hero-package-form">
                <?php echo csrfField(); ?>
                <div class="hero-package-layout">
                    <section class="hero-package-card hero-package-content-card">
                        <div class="hero-package-heading">
                            <div>
                                <span class="hero-package-eyebrow">Monthly hero</span>
                                <h2>Package details</h2>
                                <p class="hero-package-design-note">This month’s visual design is preset. Update its content, images, and website visibility; these edits won’t change its colors or style.</p>
                            </div>
                            <label class="package-active-control">
                                <input type="checkbox" name="active" value="1" <?php echo !empty($package['active']) ? 'checked' : ''; ?>>
                                <span>Show this package on the website</span>
                            </label>
                        </div>

                        <div class="hero-package-grid">
                            <div class="form-group">
                                <label for="title">Hero title</label>
                                <input id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($package['title']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="script">Short tagline</label>
                                <input id="script" name="script" class="form-control" value="<?php echo htmlspecialchars($package['script']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" class="form-textarea" rows="3" required><?php echo htmlspecialchars($package['description']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="cta">Button text</label>
                                <input id="cta" name="cta" class="form-control" value="<?php echo htmlspecialchars($package['cta']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="meta_1">Highlight 1</label>
                                <input id="meta_1" name="meta_1" class="form-control" value="<?php echo htmlspecialchars($package['meta_1']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="meta_2">Highlight 2</label>
                                <input id="meta_2" name="meta_2" class="form-control" value="<?php echo htmlspecialchars($package['meta_2']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="meta_3">Highlight 3</label>
                                <input id="meta_3" name="meta_3" class="form-control" value="<?php echo htmlspecialchars($package['meta_3']); ?>" required>
                            </div>
                        </div>
                    </section>

                    <section class="hero-package-card">
                        <div class="hero-package-heading">
                            <div>
                                <span class="hero-package-eyebrow">Three-image package</span>
                                <h2>Hero pictures</h2>
                            </div>
                            <span class="package-limit">3 / 3 slots</span>
                        </div>

                        <?php foreach ($imageFields as $index => $field): ?>
                            <div class="package-image-slot">
                                <div class="package-image-slot-heading">
                                    <strong>Picture <?php echo $index + 1; ?></strong>
                                    <span><?php echo $index === 0 ? 'Main picture' : ($index === 1 ? 'Side picture' : 'Supporting picture'); ?></span>
                                </div>
                                <?php $imagePath = $pendingImagePaths[$field] ?: ($package[$field] ?? ''); ?>
                                <?php if ($imagePath): ?>
                                    <div class="package-image-preview">
                                        <img data-image-preview src="<?php echo htmlspecialchars(adminImagePath($imagePath)); ?>" alt="Current <?php echo $monthName; ?> picture <?php echo $index + 1; ?>">
                                    </div>
                                <?php else: ?>
                                    <div class="package-image-preview" hidden>
                                        <img data-image-preview alt="Selected <?php echo $monthName; ?> picture <?php echo $index + 1; ?>">
                                    </div>
                                <?php endif; ?>
                                <span class="package-image-status<?php echo $pendingImagePaths[$field] ? ' is-uploaded' : ''; ?>" data-image-status="<?php echo $pendingImagePaths[$field] ? 'ready' : ($imagePath ? 'uploaded' : 'empty'); ?>" role="status" aria-live="polite">
                                    <?php
                                    if ($pendingImagePaths[$field]) {
                                        echo '✓ Replacement uploaded — ready to save';
                                    } else {
                                        echo $imagePath ? '✓ Image already uploaded' : '○ No image uploaded';
                                    }
                                    ?>
                                </span>
                                <label class="package-upload-label" for="<?php echo $field; ?>">
                                    <?php echo $imagePath ? 'Replace picture' : 'Upload picture'; ?>
                                    <input id="<?php echo $field; ?>" name="<?php echo $field; ?>" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                                </label>
                                <input type="hidden" name="<?php echo $field; ?>_uploaded_path" value="<?php echo htmlspecialchars($pendingImagePaths[$field], ENT_QUOTES, 'UTF-8'); ?>">
                                <small>JPG, PNG, WebP, or GIF. Maximum 10 MB.</small>
                            </div>
                        <?php endforeach; ?>

                        <div class="hero-package-actions">
                            <button type="submit" class="btn btn-primary" data-save-button>Save <?php echo $monthName; ?> Package</button>
                            <a href="dashboard.php?tab=carousel" class="btn btn-secondary">Cancel</a>
                        </div>
                    </section>
                </div>
            </form>
        </div>
    </main>

    <script>
        document.querySelectorAll('.hero-package-form').forEach((form) => {
            const submitButton = form.querySelector('[data-save-button]');
            const defaultButtonText = submitButton.textContent;
            const activeUploads = new Set();

            form.querySelectorAll('input[type="file"]').forEach((input) => {
                const slot = input.closest('.package-image-slot');
                const status = slot.querySelector('[data-image-status]');
                const preview = slot.querySelector('.package-image-preview');
                const previewImage = preview.querySelector('[data-image-preview]');
                const uploadedPath = slot.querySelector(`input[name="${input.name}_uploaded_path"]`);
                let request = null;
                let previewUrl = null;
                const handleUploadFailure = (message) => {
                    input.value = '';
                    if (previewUrl) URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                    preview.hidden = !previewImage.dataset.originalSrc;
                    if (previewImage.dataset.originalSrc) {
                        previewImage.src = previewImage.dataset.originalSrc;
                    } else {
                        previewImage.removeAttribute('src');
                    }
                    status.dataset.imageStatus = uploadedPath.value ? 'ready' : (previewImage.dataset.originalSrc ? 'uploaded' : 'empty');
                    status.textContent = message || (uploadedPath.value
                        ? 'Upload failed. The previous replacement is still ready to save.'
                        : 'Upload failed. The current picture is unchanged.');
                    status.classList.remove('is-uploading', 'is-uploaded');
                    status.classList.add('is-error');
                    activeUploads.delete(input);
                    request = null;
                    if (activeUploads.size === 0) {
                        submitButton.disabled = false;
                        submitButton.textContent = defaultButtonText;
                    }
                };

                input.addEventListener('change', () => {
                    const file = input.files[0];
                    if (!file) return;

                    if (request) request.abort();
                    if (previewUrl) URL.revokeObjectURL(previewUrl);
                    previewUrl = URL.createObjectURL(file);
                    previewImage.src = previewUrl;
                    preview.hidden = false;
                    status.dataset.imageStatus = 'uploading';
                    status.textContent = 'Uploading replacement: 0%';
                    status.classList.add('is-uploading');
                    status.classList.remove('is-uploaded', 'is-error');
                    activeUploads.add(input);
                    submitButton.disabled = true;
                    submitButton.textContent = 'Uploading picture…';

                    const data = new FormData();
                    data.append('image_file', file);
                    data.append('csrf_token', form.querySelector('input[name="csrf_token"]').value);

                    request = new XMLHttpRequest();
                    request.open('POST', 'upload-hero-package-image.php');
                    request.timeout = 120000;
                    request.upload.addEventListener('progress', (event) => {
                        if (event.lengthComputable) {
                            if (event.loaded >= event.total) {
                                status.textContent = 'Upload sent; verifying image…';
                            } else {
                                status.textContent = `Uploading replacement: ${Math.round((event.loaded / event.total) * 100)}%`;
                            }
                        }
                    });
                    request.addEventListener('load', () => {
                        let response = {};
                        try {
                            response = JSON.parse(request.responseText);
                        } catch (error) {
                            response = {};
                        }
                        if (request.status >= 200 && request.status < 300 && response.success && response.path) {
                            uploadedPath.value = response.path;
                            input.value = '';
                            previewImage.src = `../${response.path}`;
                            previewImage.dataset.originalSrc = previewImage.src;
                            status.dataset.imageStatus = 'ready';
                            status.textContent = '✓ Replacement uploaded — ready to save';
                            status.classList.remove('is-uploading', 'is-error');
                            status.classList.add('is-uploaded');
                            activeUploads.delete(input);
                            request = null;
                            if (activeUploads.size === 0) {
                                submitButton.disabled = false;
                                submitButton.textContent = defaultButtonText;
                            }
                        } else {
                            handleUploadFailure(response.error);
                        }
                    });
                    request.addEventListener('error', () => handleUploadFailure());
                    request.addEventListener('timeout', () => handleUploadFailure(uploadedPath.value
                        ? 'Upload timed out. The previous replacement is still ready to save.'
                        : 'Upload timed out. The current picture is unchanged.'));
                    request.send(data);
                });

                if (previewImage.getAttribute('src')) {
                    previewImage.dataset.originalSrc = previewImage.src;
                }
            });

            form.addEventListener('submit', (event) => {
                const unuploadedSelection = Array.from(form.querySelectorAll('input[type="file"]'))
                    .some((input) => input.files.length > 0);
                if (activeUploads.size > 0 || unuploadedSelection) {
                    event.preventDefault();
                    return;
                }
                submitButton.disabled = true;
                submitButton.textContent = 'Saving package…';
            });
        });
    </script>
</body>
</html>
