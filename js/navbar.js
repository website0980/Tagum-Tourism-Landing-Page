function toggleMobileMenu(e) {
  const menu = document.querySelector('.nav-menu');
  const hamburger = document.querySelector('.hamburger');
  if (!menu || !hamburger) return;

  if (e && typeof e.stopPropagation === 'function') e.stopPropagation();

  menu.classList.toggle('active');
  hamburger.classList.toggle('active');

  const isExpanded = hamburger.classList.contains('active');
  hamburger.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
}

// Close the menu
function closeMenu() {
  const menu = document.querySelector('.nav-menu');
  const hamburger = document.querySelector('.hamburger');
  if (!menu || !hamburger) return;
  menu.classList.remove('active');
  hamburger.classList.remove('active');
  hamburger.setAttribute('aria-expanded', 'false');
}

function setupMenu() {
  const hamburger = document.querySelector('.hamburger');
  const menu = document.querySelector('.nav-menu');

  // Button already has inline onclick handler in HTML.
  // Avoid duplicate listeners that can toggle menu multiple times per click.

  document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', (e) => {
      closeMenu();
    });
  });

  // outside click
  document.addEventListener('click', (e) => {
    if (!menu || !hamburger) return;
    if (menu.classList.contains('active') && !menu.contains(e.target) && !hamburger.contains(e.target)) {
      closeMenu();
    }
  });

  // escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeMenu();
  });

  // add a helper class when orientation is landscape (for CSS)
  function updateLandscapeClass() {
    if (window.matchMedia && window.matchMedia('(orientation: landscape)').matches) {
      document.body.classList.add('landscape');
    } else {
      document.body.classList.remove('landscape');
    }
  }
  window.addEventListener('orientationchange', updateLandscapeClass);
  window.addEventListener('resize', updateLandscapeClass);
  updateLandscapeClass();
}

function setupLogoSwap() {
  const logo = document.querySelector('.logo-swap');
  if (!logo) return;

  const images = Array.from(logo.querySelectorAll('.logo-swap-image'));
  if (images.length < 2) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let activeIndex = Math.max(0, images.findIndex(image => image.classList.contains('is-active')));
  let intervalId = null;

  const swapLogo = () => {
    images[activeIndex].classList.remove('is-active');
    activeIndex = (activeIndex + 1) % images.length;
    images[activeIndex].classList.add('is-active');
    images.forEach((image, index) => image.setAttribute('aria-hidden', index === activeIndex ? 'false' : 'true'));
  };

  const stopRotation = () => {
    if (intervalId !== null) {
      window.clearInterval(intervalId);
      intervalId = null;
    }
  };

  const startRotation = () => {
    stopRotation();
    if (!reducedMotion.matches && !document.hidden) {
      intervalId = window.setInterval(swapLogo, 6000);
    }
  };

  logo.addEventListener('mouseenter', stopRotation);
  logo.addEventListener('mouseleave', startRotation);
  logo.addEventListener('focusin', stopRotation);
  logo.addEventListener('focusout', startRotation);
  document.addEventListener('visibilitychange', startRotation);

  if (typeof reducedMotion.addEventListener === 'function') {
    reducedMotion.addEventListener('change', startRotation);
  } else if (typeof reducedMotion.addListener === 'function') {
    reducedMotion.addListener(startRotation);
  }

  startRotation();
}

document.addEventListener('DOMContentLoaded', () => {
  setupMenu();
  setupLogoSwap();
});

