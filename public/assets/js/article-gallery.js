(function () {
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function cardStep(track) {
    var card = track.querySelector('.rich-gallery__card');
    if (!card) {
      return track.clientWidth;
    }
    var styles = window.getComputedStyle(track);
    var gap = parseFloat(styles.columnGap || styles.gap || '0') || 0;

    return card.getBoundingClientRect().width + gap;
  }

  function sync(root) {
    var track = root.querySelector('.rich-gallery__track');
    var previous = root.querySelector('[data-gallery-prev]');
    var next = root.querySelector('[data-gallery-next]');
    if (!track || !previous || !next) {
      return;
    }
    var max = track.scrollWidth - track.clientWidth;
    previous.disabled = track.scrollLeft <= 1;
    next.disabled = track.scrollLeft >= max - 1;
  }

  function bind(root) {
    var track = root.querySelector('.rich-gallery__track');
    var previous = root.querySelector('[data-gallery-prev]');
    var next = root.querySelector('[data-gallery-next]');
    if (!track || !previous || !next || root.getAttribute('data-gallery-ready') === 'true') {
      return;
    }
    root.setAttribute('data-gallery-ready', 'true');

    function move(direction) {
      track.scrollBy({
        left: direction * cardStep(track),
        behavior: reduceMotion ? 'auto' : 'smooth',
      });
    }

    previous.addEventListener('click', function () {
      move(-1);
    });
    next.addEventListener('click', function () {
      move(1);
    });
    track.addEventListener('scroll', function () {
      sync(root);
    }, { passive: true });
    window.addEventListener('resize', function () {
      sync(root);
    });
    sync(root);
  }

  function start() {
    document.querySelectorAll('.rich-gallery.is-carousel').forEach(bind);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
}());
