/**
 * Estatein theme — frontend entry point.
 * Each module is responsible for its own DOM presence check.
 */

import { init as initNav }            from './modules/nav.js';
import { init as initBannerDismiss }  from './modules/banner-dismiss.js';
import { init as initAccordion }      from './modules/accordion.js';
import { init as initTabs }           from './modules/tabs.js';
import { init as initGallery }        from './modules/gallery.js';
import { init as initCarousel }       from './modules/carousel.js';
import { init as initCarouselTrack }  from './modules/carousel-track.js';
import { init as initFormEnhance }    from './modules/form-enhance.js';

const ready = (fn) =>
  document.readyState === 'loading'
    ? document.addEventListener('DOMContentLoaded', fn, { once: true })
    : fn();

ready(() => {
  initNav();
  initBannerDismiss();
  initAccordion();
  initTabs();
  initGallery();
  initCarousel();
  initCarouselTrack();
  initFormEnhance();
});
