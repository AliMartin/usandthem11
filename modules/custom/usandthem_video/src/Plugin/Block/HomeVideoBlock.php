<?php

namespace Drupal\usandthem_video\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides the decorative homepage video.
 */
#[Block(id: 'usandthem_home_video', admin_label: new TranslatableMarkup('Homepage background video'))]
final class HomeVideoBlock extends BlockBase {

  public function build(): array {
    return [
      '#type' => 'inline_template',
      '#template' => '<div class="front-video" data-front-video>
        <video class="front-video__media" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1">
          <source data-src="{{ source }}" type="video/mp4">
        </video>
        <button class="front-video__toggle" type="button" hidden>{{ play }}</button>
      </div>',
      '#context' => [
        'source' => base_path() . 'themes/custom/usandthem11/video/video-background.mp4',
        'play' => $this->t('Play background video'),
      ],
      '#attached' => ['library' => ['usandthem11/front-video']],
    ];
  }

}
