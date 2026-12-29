<?php

namespace Drupal\usandthem_background\Plugin\Field\FieldFormatter;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\image\ImageDerivativeUtilities;
use Drupal\image\Plugin\Field\FieldFormatter\ImageFormatter;
use Drupal\responsive_bg_image_formatter\Plugin\Field\FieldFormatter\ResponsiveBgImageFormatter;
use Symfony\Component\HttpFoundation\Request;

/**
 * Supplies the core dependency missing in bg_image_formatter 1.18's constructor.
 *
 * Selected by hook_field_formatter_info_alter(), retaining the contrib plugin.
 * Remove this adapter when upstream supports Drupal 11.4+ ImageFormatter.
 */
final class CompatibleResponsiveBackgroundFormatter extends ResponsiveBgImageFormatter {

  public function __construct(
    $plugin_id,
    $plugin_definition,
    FieldDefinitionInterface $field_definition,
    array $settings,
    $label,
    $view_mode,
    array $third_party_settings,
    AccountInterface $current_user,
    EntityStorageInterface $image_style_storage,
    FileUrlGeneratorInterface $file_url_generator,
    RendererInterface $renderer,
    Request $request,
  ) {
    ImageFormatter::__construct(
      $plugin_id, $plugin_definition, $field_definition, $settings, $label,
      $view_mode, $third_party_settings, $current_user, $image_style_storage,
      $file_url_generator, \Drupal::service(ImageDerivativeUtilities::class),
    );
    $this->renderer = $renderer;
    $this->request = $request;
  }

}
