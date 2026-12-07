<?php
$siteUrl = 'https://tagumtourism.gov.ph';
$sitePath = strtolower(rawurldecode(parse_url($_SERVER['SCRIPT_NAME'] ?? '/', PHP_URL_PATH) ?: '/'));
$siteMeta = [
    '/index.php' => ['Tagum Tourism | Discover Tagum City', 'Explore Tagum City destinations, festivals, accommodations, restaurants, cultural heritage, and travel experiences.'],
    '/terms.php' => ['Terms of Use | Tagum Tourism', 'Terms that apply when using the Tagum Tourism website and its visitor services.'],
    '/explore.php' => ['Explore Tagum City | Tagum Tourism', 'Explore attractions, events, festivals, and things to do in Tagum City.'],
    '/cultural heritage module/cultural-heritage.php' => ['Cultural Heritage | Tagum Tourism', 'Discover the cultural heritage, landmarks, and stories of Tagum City.'],
    '/experience module/experience.php' => ['Experiences | Tagum Tourism', 'Find memorable tourism experiences and activities in Tagum City.'],
    '/experience module/event-detail.php' => ['Event Details | Tagum Tourism', 'View event information, highlights, location, and visitor details for Tagum City.'],
    '/explore module/explore.php' => ['Explore Tagum | Tagum Tourism', 'Browse destinations and attractions across Tagum City.'],
    '/explore module/events.php' => ['Events | Tagum Tourism', 'Find upcoming events and festivals in Tagum City.'],
    '/explore module/events-calendar.php' => ['Events & Festivals Calendar | Tagum Tourism', 'Browse the Tagum City events and festivals calendar.'],
    '/explore module/event-detail.php' => ['Event Details | Tagum Tourism', 'View event information, highlights, location, and visitor details for Tagum City.'],
    '/explore module/event1-detail.php' => ['Event Details | Tagum Tourism', 'View event information, highlights, location, and visitor details for Tagum City.'],
    '/explore module/festival-detail.php' => ['Festival Details | Tagum Tourism', 'Discover festival details, schedules, and visitor information for Tagum City.'],
    '/hotel module/hotels.php' => ['Hotels & Accommodations | Tagum Tourism', 'Browse accommodations and hotels in Tagum City.'],
    '/hotel module/hotel-detail.php' => ['Hotel Details | Tagum Tourism', 'View accommodation details, photos, and contact information in Tagum City.'],
    '/restaurant module/restaurants.php' => ['Restaurants | Tagum Tourism', 'Find restaurants and local dining options in Tagum City.'],
    '/restaurant module/restaurant-detail.php' => ['Restaurant Details | Tagum Tourism', 'View restaurant details, photos, and dining information in Tagum City.'],
    '/plan module/destination.php' => ['Plan Your Visit | Tagum Tourism', 'Plan a visit to Tagum City with destination information and travel details.'],
    '/feedback module/public-reviews.php' => ['Visitor Reviews | Tagum Tourism', 'Read visitor feedback about hotels and restaurants in Tagum City.'],
    '/feedback module/feedback-form.php' => ['Share Feedback | Tagum Tourism', 'Share feedback about your experience at a Tagum City hotel or restaurant.'],
    '/certification module/accommodation-form.php' => ['Accommodation Certification Application | Tagum Tourism', 'Apply for local or DOT-accredited accommodation certification in Tagum City.'],
    '/certification module/application-success.php' => ['Application Submitted | Tagum Tourism', 'Your accommodation certification application has been received.']
];

$defaultMeta = ['Tagum Tourism | Discover Tagum City', 'Discover destinations, events, accommodations, dining, and travel information for Tagum City.'];
[$defaultTitle, $description] = $siteMeta[$sitePath] ?? $defaultMeta;
$title = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== '' ? $pageTitle : $defaultTitle;
$canonicalPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $canonicalPath .= '?id=' . (int) $_GET['id'];
}
$canonical = $siteUrl . $canonicalPath;
$socialImage = $siteUrl . '/images/social-preview.jpg';
$noIndexPaths = [
    '/feedback module/feedback-form.php',
    '/certification module/accommodation-form.php',
    '/certification module/application-success.php'
];
?>
<meta name="description" content="<?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="canonical" href="<?php echo htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="icon" type="image/png" sizes="128x128" href="/images/favicon.png">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Tagum Tourism">
<meta property="og:title" content="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:description" content="<?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:url" content="<?php echo htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:image" content="<?php echo htmlspecialchars($socialImage, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:image:alt" content="Tagum City tourism and cultural identity">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="twitter:description" content="<?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="twitter:image" content="<?php echo htmlspecialchars($socialImage, ENT_QUOTES, 'UTF-8'); ?>">
<?php if (in_array($sitePath, $noIndexPaths, true)): ?>
<meta name="robots" content="noindex,follow">
<?php endif; ?>
