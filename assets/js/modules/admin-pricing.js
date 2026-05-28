/**
 * admin-pricing — wp-admin behaviour for the theme's CPT edit screens.
 *
 * Handles four UIs registered by Estatein\Theme\Meta\* classes:
 *   1. Generic repeater (`[data-js="repeater"]`) — features list etc.
 *   2. Pricing breakdown (`[data-js="pricing"]`) — 4 categories × N rows.
 *   3. Gallery picker (`[data-js="gallery-picker"]`) — WP media frame, multi.
 *   4. Single-image picker (`[data-js="image-picker"]`) — WP media frame,
 *      single attachment ID. Used by Testimonial / Service / Client metaboxes.
 */

const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const $  = (sel, root = document) => root.querySelector(sel);

export function init() {
  initRepeaters();
  initPricing();
  initGalleryPicker();
  initImagePickers();
}

// ──────────────────────────────────────────────────────────────────────
// Generic single-input repeater
// ──────────────────────────────────────────────────────────────────────

function initRepeaters() {
  $$('[data-js="repeater"]').forEach((root) => {
    const rows = $('[data-js-rows]', root);
    const addBtn = $('[data-js-add]', root);
    const tpl  = $('[data-js-template]', root);
    if (!rows || !addBtn) return;

    // Seed the row-index counter past any PHP-rendered rows so cloned rows
    // get unique numeric indices in their name attributes and PHP's $_POST
    // parser keeps each row's sub-fields together. Mirrors initPricing —
    // see Stage 5 + Stage 7 deviation notes in IMPLEMENTATION_STATUS.md.
    let nextIndex = rows.children.length;

    // Optional row cap. `data-js-max="N"` on the repeater root disables the
    // add button once N rows are present. Absent or 0 = unlimited.
    const max = parseInt(root.getAttribute('data-js-max') || '0', 10);
    const updateAddState = () => {
      if (max > 0) addBtn.disabled = rows.children.length >= max;
    };

    addBtn.addEventListener('click', () => {
      if (max > 0 && rows.children.length >= max) return;

      let node;
      if (tpl && tpl.content) {
        node = tpl.content.firstElementChild?.cloneNode(true);
      } else {
        // Legacy fallback for repeaters that haven't adopted the template
        // pattern yet. Clones the first rendered row and wipes values.
        const firstRow = $('[data-js-row]', rows);
        if (!firstRow) return;
        node = firstRow.cloneNode(true);
        node.querySelectorAll('input, textarea').forEach((i) => (i.value = ''));
      }
      if (!node) return;

      if (tpl) {
        const idx = String(nextIndex++);
        node.querySelectorAll('input, textarea').forEach((i) => {
          if (i.name) i.name = i.name.replace(/__INDEX__/g, idx);
        });
      }

      rows.appendChild(node);
      updateAddState();
      const focusTarget = node.querySelector('input, textarea');
      if (focusTarget) focusTarget.focus();
    });

    rows.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-js-remove]');
      if (!btn) return;
      const row = btn.closest('[data-js-row]');
      if (!row) return;
      if (rows.children.length <= 1) {
        row.querySelectorAll('input, textarea').forEach((i) => (i.value = ''));
      } else {
        row.remove();
      }
      updateAddState();
    });

    updateAddState();
  });
}

// ──────────────────────────────────────────────────────────────────────
// Pricing breakdown (per-category nested repeater)
// ──────────────────────────────────────────────────────────────────────

function initPricing() {
  $$('[data-js="pricing"]').forEach((root) => {
    $$('[data-js-category]', root).forEach((cat) => {
      const rows = $('[data-js-rows]', cat);
      const tpl  = $('[data-js-template]', cat);
      const add  = $('[data-js-add]', cat);
      const counter = $('[data-js-count]', cat);
      if (!rows || !tpl || !add) return;

      // Seed the row-index counter past any PHP-rendered rows so new
      // rows get unique indices and don't collide on submit.
      let nextIndex = rows.children.length;

      const refreshCount = () => {
        if (counter) counter.textContent = String(rows.children.length);
      };

      add.addEventListener('click', () => {
        const node = tpl.content.firstElementChild?.cloneNode(true);
        if (!node) return;
        const idx = String(nextIndex++);
        node.querySelectorAll('input').forEach((i) => {
          i.name = i.name.replace(/__INDEX__/g, idx);
          i.value = '';
        });
        rows.appendChild(node);
        refreshCount();
        const focusTarget = node.querySelector('input');
        if (focusTarget) focusTarget.focus();
      });

      rows.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-js-remove]');
        if (!btn) return;
        const row = btn.closest('[data-js-row]');
        if (!row) return;
        row.remove();
        refreshCount();
      });

      refreshCount();
    });
  });
}

// ──────────────────────────────────────────────────────────────────────
// Gallery picker (WP media frame)
// ──────────────────────────────────────────────────────────────────────

function initGalleryPicker() {
  if (typeof wp === 'undefined' || !wp.media) return;

  $$('[data-js="gallery-picker"]').forEach((root) => {
    const valueInput = $('[data-js-value]', root);
    const thumbs     = $('[data-js-thumbs]', root);
    const openBtn    = $('[data-js-open]', root);
    const clearBtn   = $('[data-js-clear]', root);
    if (!valueInput || !thumbs || !openBtn) return;

    const frame = wp.media({
      title: 'Select Property Images',
      button: { text: 'Use these images' },
      multiple: true,
      library: { type: 'image' },
    });

    // Pre-select existing IDs each time the frame opens. frame.state() is
    // undefined until then, so we can't reach .get('selection') any earlier.
    // wp.media.attachment(id) returns a Backbone model synchronously; pass
    // models (not Promises) to selection.reset and let fetch() populate them
    // in place — pre-checks appear once each request resolves.
    frame.on('open', () => {
      const currentIds = (valueInput.value || '')
        .split(',')
        .map((s) => parseInt(s, 10))
        .filter(Boolean);
      if (!currentIds.length) return;
      const selection = frame.state().get('selection');
      if (!selection) return;
      const models = currentIds.map((id) => wp.media.attachment(id));
      selection.reset(models);
      models.forEach((m) => m.fetch());
    });

    openBtn.addEventListener('click', (e) => {
      e.preventDefault();
      frame.open();
    });

    frame.on('select', () => {
      const ids = frame.state().get('selection').toJSON().map((a) => a.id);
      valueInput.value = ids.join(',');
      thumbs.innerHTML = '';
      frame.state().get('selection').toJSON().forEach((a) => {
        const wrap = document.createElement('div');
        wrap.className = 'estatein-gallery-picker__thumb';
        wrap.dataset.id = String(a.id);
        const img = document.createElement('img');
        img.src = a.sizes?.thumbnail?.url || a.url;
        img.alt = '';
        wrap.appendChild(img);
        thumbs.appendChild(wrap);
      });
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        valueInput.value = '';
        thumbs.innerHTML = '';
      });
    }
  });
}

// ──────────────────────────────────────────────────────────────────────
// Single-image picker (WP media frame)
// ──────────────────────────────────────────────────────────────────────

function initImagePickers() {
  if (typeof wp === 'undefined' || !wp.media) return;

  // wp.media frames are cached per picker root and built lazily on first
  // open. Document-level click delegation means pickers added dynamically
  // by the repeater "+ Add" button (PageMeta value / quick-jump-band rows)
  // work without any per-row re-init step.
  const frameByRoot = new WeakMap();

  const buildFrame = (root) => {
    const valueInput = $('[data-js-value]', root);
    const preview    = $('[data-js-preview]', root);
    if (!valueInput || !preview) return null;

    const frame = wp.media({
      title: 'Select image',
      button: { text: 'Use this image' },
      multiple: false,
      library: { type: 'image' },
    });

    // Pre-select the saved attachment each open so it's highlighted in the
    // library grid. Mirrors the multi-select gallery picker pattern.
    frame.on('open', () => {
      const currentId = parseInt(valueInput.value || '0', 10);
      if (!currentId) return;
      const selection = frame.state().get('selection');
      if (!selection) return;
      const model = wp.media.attachment(currentId);
      selection.reset([model]);
      model.fetch();
    });

    frame.on('select', () => {
      const a = frame.state().get('selection').first().toJSON();
      valueInput.value = String(a.id);
      preview.innerHTML = '';
      const img = document.createElement('img');
      img.src = a.sizes?.thumbnail?.url || a.url;
      img.alt = '';
      preview.appendChild(img);
    });

    return frame;
  };

  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('[data-js-open]');
    if (openBtn) {
      const root = openBtn.closest('[data-js="image-picker"]');
      if (!root) return;
      e.preventDefault();
      let frame = frameByRoot.get(root);
      if (!frame) {
        frame = buildFrame(root);
        if (!frame) return;
        frameByRoot.set(root, frame);
      }
      frame.open();
      return;
    }

    const clearBtn = e.target.closest('[data-js-clear]');
    if (clearBtn) {
      const root = clearBtn.closest('[data-js="image-picker"]');
      if (!root) return;
      e.preventDefault();
      const valueInput = $('[data-js-value]', root);
      const preview    = $('[data-js-preview]', root);
      if (valueInput) valueInput.value = '';
      if (preview) preview.innerHTML = '';
    }
  });
}
