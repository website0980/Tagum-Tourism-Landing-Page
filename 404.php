<?php
http_response_code(404);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page Not Found | Tagum Tourism</title>
    <meta name="robots" content="noindex,follow">
    <link rel="icon" type="image/png" sizes="128x128" href="/images/favicon.png">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/accessibility-contrast.css">
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>
<main style="max-width: 760px; margin: 4rem auto; padding: 0 1.25rem; text-align: center;">
    <p>404</p>
    <h1>We couldn't find that page</h1>
    <p>The address may be outdated or the page may have moved.</p>
    <a class="btn btn-primary" href="/">Return to the Tagum Tourism homepage</a>
</main>
</body>
</html>
