<?php

namespace Drupal\usandthem_video\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\usandthem_video\YouTubeUrl;

/**
 * Displays one selected Media entity as the site's main promo video.
 */
final class PromoVideoController extends ControllerBase {

  public function title(): string {
    return $this->config('usandthem_video.promo')->get('title');
  }

  public function build(): array {
    $config = $this->config('usandthem_video.promo');
    $cache = (new CacheableMetadata())->addCacheableDependency($config);
    $build = [
      '#theme' => 'usandthem_promo_video',
      '#title' => $config->get('title'),
      '#subtitle' => !empty($config->get('subtitle.value')) ? [
        '#type' => 'processed_text',
        '#text' => $config->get('subtitle.value'),
        '#format' => $config->get('subtitle.format') ?: 'basic_html',
      ] : NULL,
      '#source' => NULL, '#provider' => NULL, '#youtube_id' => NULL, '#poster' => NULL,
      '#attached' => ['library' => ['usandthem_video/promo']],
    ];
    if ($id = $config->get('promo_media')) {
      $media = $this->entityTypeManager()->getStorage('media')->load($id);
      if ($media) {
        $player = $this->player($media);
        $cache = $cache->merge(CacheableMetadata::createFromRenderArray($player));
        $build = $player + $build;
        $cache->addCacheableDependency($media);
      }
    }
    if ($id = $config->get('poster_media')) {
      $poster = $this->entityTypeManager()->getStorage('media')->load($id);
      if ($poster && $poster->bundle() === 'image') {
        $access = $poster->access('view', NULL, TRUE);
        $cache->addCacheableDependency($poster)->addCacheableDependency($access);
        $field = $poster->get($poster->getSource()->getConfiguration()['source_field']);
        $field_access = $field->access('view', NULL, TRUE);
        $cache->addCacheableDependency($field_access);
        if ($poster->isPublished() && $access->isAllowed() && $field_access->isAllowed() && $field->entity) {
          $file = $field->entity;
          $style = ImageStyle::load('promo_video_poster');
          $build['#poster'] = $style->buildUrl($file->getFileUri());
          $cache->addCacheableDependency($file)->addCacheableDependency($style);
        }
      }
    }
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Builds only accessible Media; does not fetch remote metadata or videos.
   */
  public function player(MediaInterface $media): array {
    $cache = (new CacheableMetadata())->addCacheableDependency($media);
    $access = $media->access('view', NULL, TRUE);
    $cache->addCacheableDependency($access);
    $build = [];
    $source = $media->getSource();
    $field = $media->get($source->getConfiguration()['source_field']);
    $field_access = $field->access('view', NULL, TRUE);
    $cache->addCacheableDependency($field_access);
    if ($media->isPublished() && $access->isAllowed() && $field_access->isAllowed() && !$field->isEmpty()) {
      if ($source->getPluginId() === 'video_file' && ($file = $field->entity)) {
        $build['#provider'] = 'html5';
        $build['#source'] = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        $build['#mime'] = $file->getMimeType();
        $cache->addCacheableDependency($file);
      }
      elseif ($source->getPluginId() === 'oembed:video' && ($id = YouTubeUrl::id($field->value))) {
        $build['#provider'] = 'youtube';
        $build['#youtube_id'] = $id;
      }
    }
    $cache->applyTo($build);
    return $build;
  }
}
