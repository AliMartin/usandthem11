(function (Drupal, once) {
  Drupal.behaviors.frontVideo = {
    attach(context) {
      once('front-video', '[data-front-video]', context).forEach((wrapper) => {
        const video = wrapper.querySelector('video');
        const source = video.querySelector('source');
        const button = wrapper.querySelector('button');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const updateButton = () => {
          const label = video.paused
            ? Drupal.t('Play background video')
            : Drupal.t('Pause background video');
          button.textContent = '';
          button.setAttribute('aria-label', label);
          button.title = label;
          button.dataset.paused = String(video.paused);
        };
        const play = () => {
          if (!source.hasAttribute('src')) {
            source.src = source.dataset.src;
            video.load();
          }
          video.muted = true;
          video.play().catch(updateButton);
        };
        updateButton();
        button.hidden = false;
        button.addEventListener('click', () => {
          if (video.paused) play();
          else video.pause();
        });
        video.addEventListener('play', updateButton);
        video.addEventListener('pause', updateButton);
        reducedMotion.addEventListener('change', () => {
          if (reducedMotion.matches) video.pause();
        });
        if (!reducedMotion.matches && !navigator.connection?.saveData) play();
      });
    },
  };
})(Drupal, once);
