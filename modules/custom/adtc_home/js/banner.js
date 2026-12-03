(function () {
  document.querySelectorAll('[data-adtc-hero]').forEach(function (hero) {
    var slides = Array.prototype.slice.call(hero.querySelectorAll('.adtc-hero__slide'));
    if (!slides.length) {
      return;
    }
    var current = 0;
    var timer;

    function show(index) {
      current = (index + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        var active = i === current;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        slide.inert = !active;
      });
    }

    function arm() {
      window.clearInterval(timer);
      if (slides.length < 2) {
        return;
      }
      timer = window.setInterval(function () {
        show(current + 1);
      }, 7000);
    }

    show(0);
    var prev = hero.querySelector('[data-adtc-hero-prev]');
    var next = hero.querySelector('[data-adtc-hero-next]');
    if (prev) {
      prev.addEventListener('click', function () {
        show(current - 1);
        arm();
      });
    }
    if (next) {
      next.addEventListener('click', function () {
        show(current + 1);
        arm();
      });
    }
    arm();
  });
})();
