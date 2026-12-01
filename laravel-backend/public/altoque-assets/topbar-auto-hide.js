document.addEventListener('DOMContentLoaded', () => {
  const topBar = document.getElementById('topBar');
  const appView = document.getElementById('appView');
  const menuToggle = document.getElementById('appMenuToggle');
  const showButton = document.getElementById('showTopBarBtn');
  const mapStage = document.getElementById('tripMapStage');
  let hideTimer;

  function updateHeight() {
    if (topBar.offsetHeight) {
      document.body.style.setProperty('--topbar-height', `${topBar.offsetHeight}px`);
    }
  }

  function resizeMap() {
    window.dispatchEvent(new Event('resize'));
  }

  function available() {
    return !appView.classList.contains('d-none') && !topBar.classList.contains('d-none');
  }

  function scheduleHide() {
    clearTimeout(hideTimer);
    if (!available() || document.hidden || document.body.classList.contains('topbar-auto-hidden')) return;
    hideTimer = setTimeout(() => {
      if (menuToggle.getAttribute('aria-expanded') === 'true' ||
          (topBar.contains(document.activeElement) && document.activeElement.matches(':focus-visible'))) return;
      document.body.classList.add('topbar-auto-hidden');
      requestAnimationFrame(resizeMap);
    }, 3000);
  }

  function reveal() {
    if (document.body.classList.contains('topbar-auto-hidden')) {
      document.body.classList.remove('topbar-auto-hidden');
      requestAnimationFrame(resizeMap);
    }
    scheduleHide();
  }

  showButton.addEventListener('click', () => {
    reveal();
    menuToggle.focus();
  });
  document.addEventListener('pointerdown', scheduleHide, { passive: true, capture: true });
  document.addEventListener('pointerup', scheduleHide, { passive: true, capture: true });
  document.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'mouse') scheduleHide();
  }, { passive: true });
  document.addEventListener('wheel', scheduleHide, { passive: true });
  document.addEventListener('keydown', scheduleHide, true);
  topBar.addEventListener('focusin', scheduleHide);
  topBar.addEventListener('focusout', () => setTimeout(scheduleHide, 0));
  topBar.addEventListener('shown.bs.dropdown', scheduleHide);
  topBar.addEventListener('hidden.bs.dropdown', scheduleHide);
  topBar.addEventListener('transitionend', (event) => {
    if (event.target === topBar && event.propertyName === 'margin-bottom') resizeMap();
  });
  mapStage.addEventListener('transitionend', (event) => {
    if (event.target === mapStage && event.propertyName === 'height') resizeMap();
  });
  document.addEventListener('visibilitychange', scheduleHide);
  window.addEventListener('resize', updateHeight);
  if ('ResizeObserver' in window) new ResizeObserver(updateHeight).observe(topBar);
  new MutationObserver(() => {
    updateHeight();
    scheduleHide();
  }).observe(appView, { attributes: true, attributeFilter: ['class'] });
  new MutationObserver(() => {
    updateHeight();
    scheduleHide();
  }).observe(topBar, { attributes: true, attributeFilter: ['class'] });

  updateHeight();
  scheduleHide();
});
