<?php require_once dirname(__DIR__) . '/includes/database_path.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Festival Details - Tagum City</title>
    <?php include dirname(__DIR__) . '/includes/public_meta.php'; ?>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/experience-details.css">
    <style>
        .event-detail-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .event-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .event-image {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        .event-content {
            line-height: 1.8;
            color: #555;
        }
        .event-section {
            margin: 2rem 0;
            padding: 1.5rem;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color, #1d5a3d);
        }
        .event-section h3 {
            color: var(--primary-color, #1d5a3d);
            margin-bottom: 1rem;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 1rem;
            padding: 0.75rem 1.5rem;
            background: var(--primary-color, #1d5a3d);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.3s;
        }
        .back-btn:hover {
            background: var(--dark-green, #145233);
        }

        @media (max-width: 768px) {
            .event-detail-container {
                margin: 1.5rem auto;
                padding: 1.5rem;
            }
            .event-image {
                max-height: 320px;
            }
        }

        @media (max-width: 480px) {
            .event-detail-container {
                margin: 1rem auto;
                padding: 1rem;
                border-radius: 8px;
            }
            .event-image {
                max-height: 240px;
            }
            .event-section {
                padding: 1.1rem;
            }
        }
    </style>
</head>
<body>
<?php include '../navbar.php'; ?>

    <!-- Festival Detail -->
    <section class="explore-full-page">
        <div class="event-detail-container">
            <a href="explore.php?section=festivals" class="back-btn">← Back to Festivals</a>

            <?php
            $dbFile = appDatabasePath();
            $id = $_GET['id'] ?? null;
            $festival = null;

            if ($id !== null && is_numeric($id)) {
                if (file_exists($dbFile)) {
                    try {
                        $db = new SQLite3($dbFile);
                        $stmt = $db->prepare('SELECT * FROM festivals WHERE id = :id');
                        $stmt->bindValue(':id', (int)$id, SQLITE3_INTEGER);
                        $result = $stmt->execute();
                        $festival = $result->fetchArray(SQLITE3_ASSOC);
                        $db->close();
                    } catch (Exception $e) {
                        $festival = null;
                    }
                }
            }

            if ($festival):
            ?>

            <div class="event-header">
                <h1><?php echo htmlspecialchars($festival['name']); ?></h1>
            </div>

            <?php
            $imagePath = $festival['image'] ?? '';
            // Fix image path for Explore Module subdirectory
            if (strpos($imagePath, 'images/') === 0) {
                $imagePath = '../' . $imagePath;
            } elseif (strpos($imagePath, 'assets/') === 0) {
                $imagePath = '../' . $imagePath;
            }
            if (!empty($imagePath)): ?>
                <img src="<?php echo htmlspecialchars($imagePath); ?>" alt="<?php echo htmlspecialchars($festival['name']); ?>" class="event-image" loading="lazy" onerror="this.style.display='none'">
            <?php endif; ?>

            <div class="event-content">
                <?php if (!empty($festival['description'])): ?>
                    <div class="event-section">
                        <h3>📝 About</h3>
                        <p><?php echo nl2br(htmlspecialchars($festival['description'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($festival['date'])): ?>
                    <div class="event-section">
                        <h3>📅 Date</h3>
                        <p><?php echo htmlspecialchars($festival['date']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($festival['highlights'])): ?>
                    <div class="event-section">
                        <h3>⭐ Highlights</h3>
                        <p><?php echo nl2br(htmlspecialchars($festival['highlights'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($festival['activities'])): ?>
                    <div class="event-section">
                        <h3>✨ Activities</h3>
                        <p><?php echo nl2br(htmlspecialchars($festival['activities'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <?php else: ?>
                <div class="event-section">
                    <h2>Festival Not Found</h2>
                    <p>Sorry, we couldn't find the festival you're looking for. <a href="explore.php?section=festivals">Go back to festivals</a></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <p></p>
            <div class="footer-links">
                <a href="#"></a>
                <a href="#"></a>
                <a href="#"></a>
            </div>
        </div>
    </footer>

    <script src="../js/navbar.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
