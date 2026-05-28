/**
 * Carousel track — one-card-at-a-time translateX pagination with a
 * matching "01 of N" counter and prev/next controls. Generic module
 * that powers every Estatein page-level carousel (Home featured /
 * testimonials / FAQ, About valued-clients, and any future
 * pagination-driven row).
 *
 * The number of cards that fit per viewport is computed live from the
 * DOM (first card width + column gap), so the same module covers
 * desktop / laptop / mobile without per-breakpoint branches.
 *
 * Markup contract:
 *   <section data-carousel-track>
 *     [section heading + arbitrary chrome]
 *     <div data-carousel-track-viewport>            <!-- overflow: hidden -->
 *       <div data-carousel-track-list>              <!-- flex track (translateX) -->
 *         <article>card</article>
 *         ...
 *       </div>
 *     </div>
 *     <nav>                                          <!-- pagination strip -->
 *       <strong data-carousel-track-counter>01</strong>
 *       of <span data-carousel-track-total>N</span>
 *       <button data-carousel-track-prev></button>
 *       <button data-carousel-track-next></button>
 *     </nav>
 *   </section>
 *
 * Counter = leftmost-visible card's 1-indexed position. Total = number
 * of pagination steps (so the counter reaches the total at the end).
 * Buttons disable at the bounds. Resize recomputes the step + clamps.
 */

const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

function initOne(section) {
  const viewport   = section.querySelector('[data-carousel-track-viewport]');
  const track      = section.querySelector('[data-carousel-track-list]');
  const counter    = section.querySelector('[data-carousel-track-counter]');
  const totalLabel = section.querySelector('[data-carousel-track-total]');
  const prev       = section.querySelector('[data-carousel-track-prev]');
  const next       = section.querySelector('[data-carousel-track-next]');
  if (!viewport || !track || !prev || !next) return;

  const cards = Array.from(track.children);
  const total = cards.length;
  if (total === 0) return;

  let index = 0;

  // How many cards fully fit in the viewport at the current width.
  // First card's rendered width + column-gap drives the step so the
  // math automatically tracks the responsive flex-basis cascade.
  function metrics() {
    const cardW = cards[0].getBoundingClientRect().width;
    const gap   = parseFloat(getComputedStyle(track).columnGap) || 0;
    const step  = cardW + gap;
    const fit   = Math.max(1, Math.min(total, Math.round((viewport.clientWidth + gap) / step)));
    const max   = Math.max(0, total - fit);
    return { step, max, fit };
  }

  function update(animate = true) {
    const { step, max } = metrics();
    if (index > max) index = max;
    if (index < 0)   index = 0;
    track.style.transition = animate && !motionQuery.matches
      ? 'transform 0.4s ease'
      : 'none';
    track.style.transform = `translateX(${-index * step}px)`;
    if (counter)    counter.textContent    = String(index + 1).padStart(2, '0');
    if (totalLabel) totalLabel.textContent = String(max + 1);
    prev.toggleAttribute('disabled', index === 0);
    next.toggleAttribute('disabled', index >= max);
  }

  prev.addEventListener('click', () => {
    if (index > 0) { index--; update(); }
  });
  next.addEventListener('click', () => {
    const { max } = metrics();
    if (index < max) { index++; update(); }
  });

  // Debounced resize: cancel-and-replay rapid events so the recompute
  // only fires once per frame.
  let resizeRaf = 0;
  window.addEventListener('resize', () => {
    if (resizeRaf) cancelAnimationFrame(resizeRaf);
    resizeRaf = requestAnimationFrame(() => update(false));
  });

  update(false);
}

export function init() {
  document.querySelectorAll('[data-carousel-track]').forEach(initOne);
}
