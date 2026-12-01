/* ==========================================================================
   CREATIVE GALLERY — category filter + image lightbox
   Progressive enhancement: without JS every item is still visible.
   ========================================================================== */
(function () {
  'use strict';

  var grid = document.querySelector('[data-gallery-grid]');
  if (!grid) return;

  /* ------------------------------ Filtering ------------------------------ */
  var filters = document.querySelectorAll('[data-gallery-filter]');
  var items = grid.querySelectorAll('[data-category]');

  filters.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cat = btn.getAttribute('data-gallery-filter');

      filters.forEach(function (b) {
        b.setAttribute('aria-pressed', String(b === btn));
      });

      items.forEach(function (item) {
        var match = cat === 'all' || item.getAttribute('data-category') === cat;
        item.hidden = !match;
      });
    });
  });

  /* ------------------------------- Lightbox ------------------------------ */
  var box = document.createElement('div');
  box.className = 'lightbox';
  box.setAttribute('role', 'dialog');
  box.setAttribute('aria-modal', 'true');
  box.setAttribute('aria-label', 'Image preview');
  box.innerHTML =
    '<button class="lightbox-close" type="button" aria-label="Close preview">&times;</button>' +
    '<img alt="" />';
  document.body.appendChild(box);

  var boxImg = box.querySelector('img');
  var closeBtn = box.querySelector('.lightbox-close');
  var lastFocus = null;

  function open(src, alt) {
    lastFocus = document.activeElement;
    boxImg.src = src;
    boxImg.alt = alt || '';
    box.classList.add('open');
    document.body.style.overflow = 'hidden';
    closeBtn.focus();
  }

  function close() {
    box.classList.remove('open');
    boxImg.src = '';
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  grid.querySelectorAll('[data-lightbox]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      open(link.getAttribute('href'), link.getAttribute('data-alt') || '');
    });
  });

  closeBtn.addEventListener('click', close);
  box.addEventListener('click', function (e) {
    if (e.target === box) close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && box.classList.contains('open')) close();
  });
})();
