<?php

use Drupal\Core\Form\FormStateInterface;
use Drupal\media\Entity\Media;

/**
 * Implements hook_form_system_theme_settings_alter().
 */
function usandthem11_form_system_theme_settings_alter(array &$form, FormStateInterface $form_state): void {
  $form['gallery'] = [
    '#type' => 'details',
    '#title' => t('Gallery background'),
    '#open' => TRUE,
  ];
  $id = theme_get_setting('gallery_background_media', 'usandthem11');
  $form['gallery']['gallery_background_media'] = [
    '#type' => 'entity_autocomplete',
    '#title' => t('Background image'),
    '#target_type' => 'media',
    '#selection_settings' => ['target_bundles' => ['image']],
    '#default_value' => $id ? Media::load($id) : NULL,
    '#description' => t('Choose an Image media item for the fixed background on Gallery pages. Other pages continue to use their usual background selection.'),
    '#required' => TRUE,
  ];
}
