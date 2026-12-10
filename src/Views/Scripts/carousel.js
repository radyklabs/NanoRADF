/* NanoRADF — carousel. Previous/next over [carousel__slide]. Auto-inits
 * [data-carousel]. (Autoplay is a ponytail: upgrade — not added for now.) */
(function () {
  'use strict';

  document.querySelectorAll('[data-carousel]').forEach(function (root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll('.carousel__slide'));
    if (slides.length < 2) { return; }
    var index = 0;

    function show (i) {
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle('carousel__slide--hidden', n !== index); });
    }

    var prev = root.querySelector('[data-carousel-prev]');
    var next = root.querySelector('[data-carousel-next]');
    if (prev) { prev.addEventListener('click', function () { show (index - 1); }); }
    if (next) { next.addEventListener('click', function () { show (index + 1); }); }
  });
})();