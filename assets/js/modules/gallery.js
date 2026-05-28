/**
 * Property Detail gallery — N-up carousel with thumbnail jump.
 *
 * Contract (data attributes on `.property-gallery`):
 *   data-js="property-gallery"          — root
 *   data-count                          — total image count
 *   [data-js-viewport]                  — overflow-clipping wrapper
 *   [data-js-track]                     — flex track that is translateX'd
 *   [data-js-slot][data-index]          — one per image
 *   [data-js-thumbs] > [data-js-thumb][data-index]
 *   [data-js-prev] / [data-js-next]     — nav buttons
 *   [data-js-dots] > [data-js-dot][data-index]
 *
 * Behaviour: visible slot count is read from the live layout — 1-up at
 * mobile (slot is 100% wide), 2-up at laptop+ (slot is calc(50% - 15px)).
 * `active` is the index of the leftmost visible slot, range
 * [0, count - slotsVisible]. Each step shifts by 1 image.
 * Thumb `i` is .is-active iff active <= i < active + slotsVisible.
 * Dot `i` is .is-active iff i === active. Prev/next move active by ±1
 * and disable themselves at the bounds.
 */

const GAP_FALLBACK = 30;

function readGap(track) {
  const cs = getComputedStyle(track);
  const v = parseFloat(cs.columnGap || cs.gap || '0');
  return Number.isFinite(v) && v > 0 ? v : GAP_FALLBACK;
}

function setupGallery(root) {
  const count    = parseInt(root.dataset.count || '0', 10);
  const viewport = root.querySelector('[data-js-viewport]');
  const track    = root.querySelector('[data-js-track]');
  const slots    = root.querySelectorAll('[data-js-slot]');
  const thumbs   = root.querySelectorAll('[data-js-thumb]');
  const dots     = root.querySelectorAll('[data-js-dot]');
  const prevBtn  = root.querySelector('[data-js-prev]');
  const nextBtn  = root.querySelector('[data-js-next]');

  if (!track || slots.length === 0 || count < 2) return;

  let active = 0;

  // Read visible slot count from live layout. Mobile = 1, laptop+ = 2.
  const measureSlotsVisible = () => {
    const slotWidth = slots[0].offsetWidth;
    if (slotWidth <= 0) return 1;
    const ref = viewport ? viewport.offsetWidth : track.offsetWidth;
    const gap = readGap(track);
    return Math.max(1, Math.round((ref + gap) / (slotWidth + gap)));
  };

  const render = () => {
    const slotWidth = slots[0].offsetWidth;
    const gap = readGap(track);
    const slotsVisible = measureSlotsVisible();
    const maxActive = Math.max(0, count - slotsVisible);

    if (active > maxActive) active = maxActive;

    track.style.transform = `translateX(${-active * (slotWidth + gap)}px)`;

    thumbs.forEach((thumb) => {
      const i = parseInt(thumb.dataset.index || '0', 10);
      thumb.classList.toggle('is-active', i >= active && i < active + slotsVisible);
    });

    dots.forEach((dot) => {
      const i = parseInt(dot.dataset.index || '0', 10);
      dot.classList.toggle('is-active', i === active);
    });

    if (prevBtn) prevBtn.toggleAttribute('disabled', active === 0);
    if (nextBtn) nextBtn.toggleAttribute('disabled', active === maxActive);
  };

  const goTo = (i) => {
    const maxActive = Math.max(0, count - measureSlotsVisible());
    active = Math.max(0, Math.min(maxActive, i));
    render();
  };

  thumbs.forEach((thumb) => {
    thumb.addEventListener('click', () => {
      const i = parseInt(thumb.dataset.index || '0', 10);
      goTo(i);
    });
  });

  if (prevBtn) prevBtn.addEventListener('click', () => goTo(active - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => goTo(active + 1));

  dots.forEach((dot) => {
    dot.addEventListener('click', () => {
      const i = parseInt(dot.dataset.index || '0', 10);
      goTo(i);
    });
  });

  // Re-measure on resize so the translateX stays aligned to the slot width.
  let resizeTimer;
  window.addEventListener('resize', () => {
    window.clearTimeout(resizeTimer);
    resizeTimer = window.setTimeout(render, 120);
  });

  render();
}

export function init() {
  document.querySelectorAll('[data-js="property-gallery"]').forEach(setupGallery);
}
