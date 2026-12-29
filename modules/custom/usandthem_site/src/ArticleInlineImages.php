<?php

namespace Drupal\usandthem_site;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\filter\Entity\FilterFormat;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\MediaType;
use Drupal\responsive_image\Entity\ResponsiveImageStyle;

/**
 * Configures full-width inline images without altering the global Media display.
 */
final class ArticleInlineImages {

  public static function configure(): string {
    $source = MediaType::load('image')->getSource()->getConfiguration()['source_field'];
    foreach (['article_inline_small' => 480, 'article_inline' => 960, 'article_inline_retina' => 1920] as $id => $width) {
      if (!ImageStyle::load($id)) {
        $style = ImageStyle::create(['name' => $id, 'label' => 'Article inline (' . $width . 'px)']);
        $style->addImageEffect([
          'id' => 'image_scale', 'weight' => 0,
          'data' => ['width' => $width, 'height' => NULL, 'upscale' => FALSE],
        ]);
        $style->addImageEffect(['id' => 'image_convert_avif', 'weight' => 1, 'data' => ['extension' => 'webp']]);
        $style->save();
      }
    }
    if (!ResponsiveImageStyle::load('article_inline')) {
      ResponsiveImageStyle::create([
        'id' => 'article_inline', 'label' => 'Article inline images',
        'breakpoint_group' => 'responsive_image',
        'fallback_image_style' => 'article_inline',
        'image_style_mappings' => [[
          'breakpoint_id' => 'responsive_image.viewport_sizing',
          'multiplier' => '1x', 'image_mapping_type' => 'sizes',
          'image_mapping' => [
            'sizes' => '(min-width: 1200px) 928px, (min-width: 992px) 864px, (min-width: 768px) 624px, calc(100vw - 4rem)',
            'sizes_image_styles' => ['article_inline_small', 'article_inline', 'article_inline_retina'],
          ],
        ]],
      ])->save();
    }
    if (!EntityViewMode::load('media.article_inline_image')) {
      EntityViewMode::create([
        'id' => 'media.article_inline_image', 'targetEntityType' => 'media',
        'label' => 'Article inline image', 'status' => TRUE,
      ])->save();
    }
    $display = EntityViewDisplay::load('media.image.article_inline_image') ?? EntityViewDisplay::create([
      'targetEntityType' => 'media', 'bundle' => 'image', 'mode' => 'article_inline_image', 'status' => TRUE,
    ]);
    $display->setComponent($source, [
      'type' => 'responsive_image', 'label' => 'hidden', 'weight' => 0,
      'settings' => ['responsive_image_style' => 'article_inline', 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']],
    ]);
    foreach (['name', 'created', 'uid', 'thumbnail'] as $field) {
      $display->removeComponent($field);
    }
    $display->save();

    // Existing embeds without an explicit view mode inherit this automatically.
    // Keep the other filter settings and any existing explicit display choices.
    $format = FilterFormat::load('full_html');
    $filters = $format->get('filters');
    if (!empty($filters['media_embed']['status'])) {
      $filters['media_embed']['settings']['default_view_mode'] = 'article_inline_image';
      $allowed = $filters['media_embed']['settings']['allowed_view_modes'] ?? [];
      if ($allowed && !in_array('article_inline_image', $allowed, TRUE)) {
        $allowed['article_inline_image'] = 'article_inline_image';
        $filters['media_embed']['settings']['allowed_view_modes'] = $allowed;
      }
      $format->set('filters', $filters)->save();
    }
    return 'Configured responsive inline Image media for Full HTML embeds, preserving originals and existing hero/gallery displays.';
  }

}
