/**
 * Promo banner dismiss handler.
 *
 * Clicking the close button hides the banner and persists the dismissal
 * via localStorage so the banner stays dismissed across page loads in the
 * same browser.
 *
 * Markup contract (templates/parts/header-nav.php):
 *   header[data-js-header]
 *     div.site-header__banner
 *       button[data-js="banner-dismiss"]
 *
 * The CSS hook `[data-banner-dismissed="true"]` set on the header element
 * collapses the banner to display:none.
 */

const STORAGE_KEY = 'estatein:banner-dismissed';

export function init() {
  const header = document.querySelector('[data-js-header]');
  const button = document.querySelector('[data-js="banner-dismiss"]');
  if (!header || !button) return;

  // Apply prior dismissal silently on load.
  try {
    if (localStorage.getItem(STORAGE_KEY) === '1') {
      header.setAttribute('data-banner-dismissed', 'true');
    }
  } catch (_) {
    // Private-mode browsers throw on localStorage access — ignore; the
    // banner just won't persist its dismissed state across loads.
  }

  button.addEventListener('click', () => {
    header.setAttribute('data-banner-dismissed', 'true');
    try {
      localStorage.setItem(STORAGE_KEY, '1');
    } catch (_) {
      // Same as above — non-fatal if localStorage is unavailable.
    }
  });
}
