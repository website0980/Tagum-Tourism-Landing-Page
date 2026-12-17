<?php
$isSubdir = (strpos(strtolower($_SERVER['PHP_SELF'] ?? ''), 'module') !== false);
$isHome = basename($_SERVER['PHP_SELF'] ?? '') === 'index.php';
$prefix = $isHome ? '' : ($isSubdir ? '../index.php' : 'index.php');
$logoPath = $isSubdir ? '../images/TagumTourism.jpg' : 'images/TagumTourism.jpg';
$cityLogoPath = $isSubdir ? '../images/City of Tagum.png' : 'images/City of Tagum.png';
$harmonyLogoPath = $isSubdir ? '../images/CITY OF HARMONY LOCAL.png' : 'images/CITY OF HARMONY LOCAL.png';
$adminPath = $isSubdir ? '../admin/login.php' : 'admin/login.php';
$jsPath = $isSubdir ? '../js/navbar.js' : 'js/navbar.js';

// Only surface the Admin link to signed-in administrators.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
$showAdminLink = !empty($_SESSION['admin_logged_in']);
?>
<link rel="stylesheet" href="<?php echo $isSubdir ? '../css/mobile-navbar.css' : 'css/mobile-navbar.css'; ?>">
<link rel="stylesheet" href="<?php echo $isSubdir ? '../css/logo-swap.css' : 'css/logo-swap.css'; ?>">
<link rel="stylesheet" href="<?php echo $isSubdir ? '../css/accessibility-contrast.css' : 'css/accessibility-contrast.css'; ?>">
<nav class="navbar">
    <div class="nav-container">
        <div class="logo" style="display: flex; align-items: center; gap: 10px; min-width: 0;">
            <a class="logo-swap" href="<?php echo $prefix; ?>#home" aria-label="Tagum Tourism home">
                <img src="<?php echo $logoPath; ?>" alt="Tagum Tourism" class="logo-img logo-swap-image is-active" width="48" height="48" fetchpriority="high">
                <img src="<?php echo $cityLogoPath; ?>" alt="" class="logo-img logo-swap-image" width="48" height="48" aria-hidden="true">
                <img src="<?php echo $harmonyLogoPath; ?>" alt="" class="logo-img logo-swap-image" width="48" height="48" aria-hidden="true">
            </a>
            <button class="hamburger" aria-label="Toggle Menu" aria-expanded="false" onclick="toggleMobileMenu(event)" style="order:3; margin-left: 8px;">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
        <ul class="nav-menu" id="mobile-menu">


            <li><a href="<?php echo $prefix; ?>#home" class="nav-link">Home</a></li>
            <li><a href="<?php echo $prefix; ?>#explore" class="nav-link">Explore</a></li>
            <li><a href="<?php echo $prefix; ?>#experiences" class="nav-link">Experiences</a></li>
            <li><a href="<?php echo $prefix; ?>#cultural-heritage" class="nav-link smooth-scroll">Cultural Heritage</a></li>
            <li><a href="<?php echo $prefix; ?>#plan" class="nav-link">Plan</a></li>
            <li><a href="<?php echo $prefix; ?>#hotels-restaurants" class="nav-link hotels-restaurants-link">Hotels & Restaurants</a></li>
            <li><a href="<?php echo $prefix; ?>#contact" class="nav-link">Contact</a></li>
            <li><a href="<?php echo $isSubdir ? '../terms.php' : 'terms.php'; ?>" class="nav-link">Terms of Use</a></li>

            <?php if ($showAdminLink): ?>
            <li><a href="<?php echo $adminPath; ?>" class="admin-btn nav-link">Admin</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
<script src="<?php echo $jsPath; ?>"></script>
