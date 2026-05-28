/**
 * Estatein theme — wp-admin entry point.
 * Loaded only on screens that need it (see Assets::enqueue_admin).
 */

import { init as initAdminPricing } from './modules/admin-pricing.js';

const ready = (fn) =>
  document.readyState === 'loading'
    ? document.addEventListener('DOMContentLoaded', fn, { once: true })
    : fn();

ready(() => {
  initAdminPricing();
});
