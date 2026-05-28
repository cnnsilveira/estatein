/**
 * CF7 form progressive enhancements:
 *   - Pre-fill hidden property-id / property-title fields on Property Detail.
 *   - Contact-method pill toggle visual state.
 *   - Scroll to first invalid field on validation failure.
 */

export function init() {
  prefillPropertyFields();
  initContactMethodToggle();
  initValidationFocus();
}

function prefillPropertyFields() {
  // Scope to the inquiry wrapper specifically — `[data-property-id]` alone
  // would also match property cards or future widgets that expose the same
  // attribute for unrelated reasons.
  document.querySelectorAll('.property__inquire[data-property-id]').forEach((wrap) => {
    const id    = wrap.dataset.propertyId;
    const title = wrap.dataset.propertyTitle;
    const idField    = wrap.querySelector('input[name="property-id"]');
    const titleField = wrap.querySelector('input[name="property-title"]');
    if (idField && id) idField.value = id;
    if (titleField && title) titleField.value = title;
  });
}

function initContactMethodToggle() {
  document.querySelectorAll('[data-js="contact-method"]').forEach((root) => {
    const labels = root.querySelectorAll('.estatein-contact-method__option');
    labels.forEach((label) => {
      const input = label.querySelector('input[type="radio"]');
      if (!input) return;
      input.addEventListener('change', () => {
        labels.forEach((l) => l.classList.toggle('is-active', l === label));
      });
    });
  });
}

function initValidationFocus() {
  document.addEventListener('wpcf7invalid', (e) => {
    const form = e.target;
    const firstInvalid = form.querySelector('[aria-invalid="true"]');
    if (firstInvalid) {
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      firstInvalid.focus({ preventScroll: true });
    }
  });
}
