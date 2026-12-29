/**
 * One accessible player UI for uploaded MP4s and consent-gated YouTube Media.
 */
(function (Drupal, once) {
  'use strict';

  const options = {
    autoplay: false,
    loadSprite: true,
    iconUrl: Drupal.url('libraries/plyr/dist/plyr.svg'),
    storage: { enabled: false },
    keyboard: { focused: true, global: false },
    controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'mute', 'volume', 'captions', 'settings', 'pip', 'fullscreen'],
    youtube: { noCookie: true, rel: 0, modestbranding: 1 },
  };

  Drupal.behaviors.usandthemPromoVideo = {
    attach(context) {
      once('usandthem-promo-video', '[data-promo-player]', context).forEach((wrapper) => {
        if (typeof Plyr === 'undefined') return;
        if (wrapper.dataset.provider === 'html5') {
          wrapper.promoPlayer = new Plyr(wrapper.querySelector('video'), options);
          return;
        }

        const notice = wrapper.querySelector('[data-promo-consent]');
        const mount = wrapper.querySelector('[data-promo-youtube]');
        let manager;
        let player;
        let initializing = false;
        const update = () => {
          // A selected checkbox alone is insufficient; require saved consent.
          const allowed = manager?.confirmed && manager?.savedConsents?.youtube === true;
          notice.hidden = allowed;
          mount.hidden = !allowed;
          if (allowed && !player) {
            const element = document.createElement('div');
            element.dataset.plyrProvider = 'youtube';
            element.dataset.plyrEmbedId = wrapper.dataset.videoId;
            element.setAttribute('title', wrapper.dataset.title);
            mount.replaceChildren(element);
            player = new Plyr(element, options);
            wrapper.promoPlayer = player;
          }
          else if (!allowed && player) {
            const oldPlayer = player;
            player = null;
            wrapper.promoPlayer = null;
            oldPlayer.destroy(() => mount.replaceChildren());
          }
        };
        const observer = { update: () => update() };
        const connect = () => {
          if (initializing) return;
          manager = Drupal.behaviors.klaro?.manager;
          if (!manager) return;
          initializing = true;
          manager.watch(observer);
          update();
        };
        connect();
        // Klaro's deferred library may initialize after Drupal behaviors.
        window.addEventListener('load', connect, { once: true });
        document.getElementById('klaro-js')?.addEventListener('load', () => window.setTimeout(connect, 0), { once: true });
        wrapper.promoCleanup = () => {
          manager?.unwatch(observer);
          player?.destroy();
        };
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') return;
      once.remove('usandthem-promo-video', '[data-promo-player]', context).forEach((wrapper) => {
        if (wrapper.promoCleanup) wrapper.promoCleanup();
        else wrapper.promoPlayer?.destroy();
      });
    },
  };
})(Drupal, once);
