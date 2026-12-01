(() => {
  const storageKey = 'altoqueUiTheme';
  let theme = 'day';

  try {
    const saved = window.ALTOQUE_UI?.theme ?? localStorage.getItem(storageKey);
    if (saved === 'night') theme = 'night';
  } catch (error) {
    console.warn('No se pudo cargar la preferencia de interfaz.', error);
  }

  document.documentElement.dataset.uiTheme = theme;

  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('uiNightToggle');
    if (!toggle) return;

    toggle.checked = theme === 'night';
    toggle.disabled = Boolean(window.ALTOQUE_UI?.userId);
    document.addEventListener('altoque:preferences-ready', (event) => {
      if (event.detail.theme) theme = event.detail.theme;
      toggle.checked = theme === 'night';
      toggle.disabled = false;
      document.documentElement.dataset.uiTheme = theme;
      document.dispatchEvent(new Event('altoque:themechange'));
    });
    toggle.addEventListener('change', async () => {
      const next = toggle.checked ? 'night' : 'day';
      const help = document.getElementById('uiThemeHelp');
      toggle.disabled = true;
      try {
        if (window.ALTOQUE_UI?.userId) {
          const response = await fetch(window.ALTOQUE_UI.preferencesUrl, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ALTOQUE_UI.csrfToken },
            body: JSON.stringify({ theme: next }),
          });
          if (!response.ok) throw new Error('No se pudo guardar el tema en tu cuenta.');
        } else {
          localStorage.setItem(storageKey, next);
        }
        theme = next;
        document.documentElement.dataset.uiTheme = theme;
        document.dispatchEvent(new Event('altoque:themechange'));
        help.textContent = 'Cambia los colores de la interfaz y del mapa.';
        help.classList.remove('text-danger');
      } catch (error) {
        toggle.checked = theme === 'night';
        help.textContent = 'No se pudo guardar el tema. Inténtalo nuevamente.';
        help.classList.add('text-danger');
        console.error(error);
      } finally {
        toggle.disabled = false;
      }
    });
  });
})();
