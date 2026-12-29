/**
 * Accessible labels and focus management for the contributed image viewer.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.usandthemGallery = {
    attach(context) {
      once('usandthem-gallery', 'body.gallery-page', context).forEach(() => {
        let returnFocus;
        let dialog;

        window.addEventListener('splidebox:mounted', (event) => {
          returnFocus = document.activeElement;
          // The module emits mounted before setting its visible class.
          window.requestAnimationFrame(() => {
            dialog = event.detail.splidebox.root;
            if (!dialog) return;
            dialog.setAttribute('role', 'dialog');
            dialog.setAttribute('aria-modal', 'true');
            dialog.setAttribute('aria-label', Drupal.t('Gallery image viewer'));
            const labels = {
              '.splidebox__closer': Drupal.t('Close image viewer'),
              '.splidebox__fullscreen': Drupal.t('Toggle full screen'),
              '.splidebox__tn': Drupal.t('Show or hide thumbnails'),
            };
            Object.entries(labels).forEach(([selector, label]) => {
              const button = dialog.querySelector(selector);
              if (button) {
                button.removeAttribute('aria-hidden');
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
              }
            });
            // Focus only once the viewer has left its hidden mounting state.
            const focusViewer = () => {
              if (dialog?.classList.contains('is-sbox-mounted')) {
                const close = dialog.querySelector('.splidebox__closer');
                close?.focus({ preventScroll: true });
                if (document.activeElement === close) visibilityObserver.disconnect();
              }
            };
            const visibilityObserver = new MutationObserver(focusViewer);
            visibilityObserver.observe(dialog, { attributes: true, attributeFilter: ['class'] });
            focusViewer();
          });
        });

        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Tab' || !dialog?.isConnected) return;
          const controls = Array.from(dialog.querySelectorAll('button:not([disabled]), a[href], [tabindex="0"]'))
            .filter((element) => element.getClientRects().length && !element.closest('[aria-hidden="true"]'));
          if (!controls.length) return;
          const first = controls[0];
          const last = controls[controls.length - 1];
          if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
          }
          else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
          }
        });

        window.addEventListener('splidebox:detach', () => {
          dialog = null;
          if (returnFocus?.isConnected) returnFocus.focus({ preventScroll: true });
        });
      });
    },
  };
})(Drupal, once);
