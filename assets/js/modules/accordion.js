/**
 * Accordion — single-open behavior layered on top of native <details>.
 *
 * Each `<details>` already manages its own open state; this module only
 * adds "close the others when one opens" within a `[data-js="accordion"]`
 * group. Groups are scoped per element so multiple accordions on a page
 * stay independent.
 *
 * Markup contract:
 *   [data-js="accordion"]
 *     details.accordion__item
 *       summary.accordion__trigger
 *       div.accordion__panel
 */

export function init() {
  document.querySelectorAll('[data-js="accordion"]').forEach((group) => {
    const items = group.querySelectorAll('details.accordion__item');
    items.forEach((item) => {
      item.addEventListener('toggle', () => {
        if (!item.open) return;
        items.forEach((other) => {
          if (other !== item && other.open) other.open = false;
        });
      });
    });
  });
}
