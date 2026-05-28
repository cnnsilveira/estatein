/**
 * Mobile nav drawer.
 *
 * Behaviour:
 *   - Toggle button opens/closes the nav panel.
 *   - Open state adds `nav-is-open` to <body>, sets aria-expanded on the
 *     toggle, applies `inert` to main/footer/cta-strip, and locks scroll.
 *   - Esc closes, clicking a link inside closes, focus returns to toggle.
 *   - Resizing up to desktop (>= 1024px) auto-closes.
 *
 * Markup contract (Stage 11.3 header-nav.php):
 *   button[data-js="nav-toggle"]   aria-controls=<panel id>
 *   nav[data-js="nav-panel"]       id matches aria-controls
 */

const $ = (sel, root = document) => root.querySelector(sel);

export function init() {
  const toggle = $('[data-js="nav-toggle"]');
  const panel  = $('[data-js="nav-panel"]');
  if (!toggle || !panel) return;

  const setOpen = (open) => {
    document.body.classList.toggle('nav-is-open', open);
    toggle.setAttribute('aria-expanded', String(open));

    if (open) {
      // Inert everything outside the header so screen readers + tab order
      // can't reach behind the drawer.
      document.querySelectorAll('main, footer, .cta-strip').forEach((el) => {
        el.setAttribute('inert', '');
      });
      document.documentElement.style.overflow = 'hidden';
      const firstLink = panel.querySelector('a');
      if (firstLink) firstLink.focus();
    } else {
      document.querySelectorAll('[inert]').forEach((el) => el.removeAttribute('inert'));
      document.documentElement.style.overflow = '';
      toggle.focus();
    }
  };

  toggle.addEventListener('click', () => {
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    setOpen(open);
  });

  // Close when a menu link is clicked.
  panel.addEventListener('click', (e) => {
    if (e.target.closest('a')) setOpen(false);
  });

  // Close on Esc.
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.body.classList.contains('nav-is-open')) {
      setOpen(false);
    }
  });

  // Close when viewport widens past the desktop breakpoint.
  try {
    const mq = window.matchMedia('(min-width: 1024px)');
    mq.addEventListener('change', (ev) => { if (ev.matches) setOpen(false); });
  } catch (_) {
    // Older Safari uses the deprecated addListener API — ignore; the
    // breakpoint-close behavior is a nice-to-have, not load-bearing.
  }
}
