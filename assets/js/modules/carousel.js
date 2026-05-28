/**
 * Carousel — snap-scroll track + prev/next button enhancement
 * + optional pagination dots (opt-in via [data-js-dots] host).
 *
 * The track itself works without JS (CSS scroll-snap drives the
 * touch/trackpad UX). This module adds keyboard/mouse buttons and
 * disables them when the track is at either edge.
 *
 * Markup contract:
 *   [data-js="carousel"]
 *     [data-js-prev]   — previous button
 *     [data-js-next]   — next button
 *     [data-js-track]  — the scrolling row
 *       > <card>...   — first child's width drives the scroll step
 *     [data-js-dots]   — OPTIONAL dots host (button per card auto-inserted)
 *
 * Localized strings for dynamically-created elements (dot aria-labels) come
 * from `window.EstateinL10n` — set by PHP via `wp_localize_script`. Falls
 * back to English if not provided.
 */

// Respect user's reduced-motion preference for programmatic scrolls.
const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const scrollBehavior = () => (motionQuery.matches ? 'auto' : 'smooth');

// L10n string lookup with English fallback.
const t = (key, fallback) => {
  const l10n = (typeof window !== 'undefined' && window.EstateinL10n) || {};
  return (l10n[key] !== undefined ? l10n[key] : fallback);
};

export function init() {
  document.querySelectorAll('[data-js="carousel"]').forEach((root) => {
    const track = root.querySelector('[data-js-track]');
    const prev  = root.querySelector('[data-js-prev]');
    const next  = root.querySelector('[data-js-next]');
    const dots  = root.querySelector('[data-js-dots]');
    if (!track || !prev || !next) return;

    // Scroll by one card width + the column-gap so each click lands on
    // the next snap point regardless of how many cards fit per viewport.
    const scrollByCard = (dir) => {
      const first = track.firstElementChild;
      if (!first) return;
      // `column-gap` can resolve to the literal string `'normal'` on flex
      // containers where no gap is computed as a length; parseInt('normal')
      // is NaN, so guard with Number.isFinite before using the step.
      const rawGap = parseInt(getComputedStyle(track).columnGap, 10);
      const gap    = Number.isFinite(rawGap) ? rawGap : 20;
      const step   = first.getBoundingClientRect().width + gap;
      track.scrollBy({ left: dir * step, behavior: scrollBehavior() });
    };

    // ±4px tolerance because scroll-snap can leave fractional positions.
    const updateButtons = () => {
      const atStart = track.scrollLeft <= 4;
      const atEnd   = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      prev.toggleAttribute('disabled', atStart);
      next.toggleAttribute('disabled', atEnd);
    };

    prev.addEventListener('click', () => scrollByCard(-1));
    next.addEventListener('click', () => scrollByCard(1));
    track.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons);
    updateButtons();

    // Optional dots — only if the host exists.
    if (dots) {
      const cards = Array.from(track.children);
      dots.innerHTML = '';
      const dotLabelTpl = t('goToItem', 'Go to item %d');   // PHP supplies translated template
      cards.forEach((card, i) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'carousel__dot';
        btn.setAttribute('aria-label', dotLabelTpl.replace('%d', i + 1));
        if (i === 0) btn.setAttribute('aria-current', 'true');
        btn.addEventListener('click', () => {
          card.scrollIntoView({ behavior: scrollBehavior(), inline: 'start', block: 'nearest' });
        });
        dots.appendChild(btn);
      });

      // Active-dot sync via IntersectionObserver. Multiple cards can be
      // visible at once (3-up grids etc.) so sort the firing entries by
      // intersectionRatio and mark the most-visible card's dot — avoids
      // flicker between adjacent dots during mid-scroll.
      const io = new IntersectionObserver((entries) => {
        const winner = entries
          .filter((e) => e.isIntersecting)
          .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (!winner) return;
        const idx = cards.indexOf(winner.target);
        if (idx < 0) return;
        // Iterate dots.children live rather than snapshotting — single source of truth.
        for (let i = 0; i < dots.children.length; i++) {
          if (i === idx) dots.children[i].setAttribute('aria-current', 'true');
          else dots.children[i].removeAttribute('aria-current');
        }
      }, { root: track, threshold: [0.25, 0.5, 0.75, 1] });
      cards.forEach((c) => io.observe(c));
    }
  });
}
