(function (Drupal, once) {
  Drupal.behaviors.adtcHeader = {
    attach(context) {
      once('adtc-header', '.adtc-topo__toggle', context).forEach((button) => {
        const menu = document.getElementById(button.getAttribute('aria-controls'));
        if (!menu) {
          return;
        }
        button.addEventListener('click', () => {
          const open = menu.classList.toggle('is-open');
          button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      });
    },
  };
})(Drupal, once);
