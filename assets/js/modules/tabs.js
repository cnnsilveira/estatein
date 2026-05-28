/**
 * Tabs — W3C tablist pattern.
 *
 * Markup contract:
 *   [data-js="tabs"]
 *     [role="tablist"]
 *       button[role="tab"][data-js-tab=<key>][aria-controls=panel-<key>]
 *     [data-js-panel=<key>][role="tabpanel"]
 *
 * Behaviour:
 *   - Click activates a tab.
 *   - Arrow keys (Left/Right/Up/Down) move + activate adjacent tabs (wrap).
 *   - Home/End jump to first/last.
 *   - Roving tabindex: active tab is the only one in tab order.
 */

export function init() {
  document.querySelectorAll('[data-js="tabs"]').forEach((root) => {
    const tabs   = Array.from(root.querySelectorAll('[data-js-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-js-panel]'));
    if (tabs.length === 0) return;

    const activate = (key) => {
      tabs.forEach((t) => {
        const isActive = t.dataset.jsTab === key;
        t.setAttribute('aria-selected', String(isActive));
        t.setAttribute('tabindex', isActive ? '0' : '-1');
      });
      panels.forEach((p) => p.classList.toggle('is-active', p.dataset.jsPanel === key));
    };

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        // Move focus to the activated tab so subsequent arrow-key
        // navigation works for mouse users (without this, focus stays on
        // body and keydown never fires on the tab).
        tab.focus();
        activate(tab.dataset.jsTab);
      });
      tab.addEventListener('keydown', (e) => {
        const i = tabs.indexOf(tab);
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
          e.preventDefault();
          const next = tabs[(i + 1) % tabs.length];
          next.focus(); activate(next.dataset.jsTab);
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
          e.preventDefault();
          const prev = tabs[(i - 1 + tabs.length) % tabs.length];
          prev.focus(); activate(prev.dataset.jsTab);
        } else if (e.key === 'Home') {
          e.preventDefault();
          tabs[0].focus(); activate(tabs[0].dataset.jsTab);
        } else if (e.key === 'End') {
          e.preventDefault();
          const last = tabs[tabs.length - 1];
          last.focus(); activate(last.dataset.jsTab);
        }
      });
    });
  });
}
