<?php

namespace Drupal\usandthem_video\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\media\Entity\Media;
use Drupal\usandthem_video\YouTubeUrl;

/**
 * Selects the reusable Media entity shown at /video.
 */
final class PromoVideoSettingsForm extends ConfigFormBase {
  public function getFormId(): string {
    return 'usandthem_promo_video_settings';
  }

  protected function getEditableConfigNames(): array {
    return ['usandthem_video.promo'];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('usandthem_video.promo');
    $form['title'] = ['#type' => 'textfield', '#title' => $this->t('Page title'), '#default_value' => $config->get('title'), '#required' => TRUE];
    $subtitle = $config->get('subtitle') ?? ['value' => '', 'format' => 'basic_html'];
    $form['subtitle'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Subtitle'),
      '#default_value' => $subtitle['value'],
      '#format' => $subtitle['format'],
      '#rows' => 3,
    ];
    foreach ([
      'promo_media' => ['Promo video', ['video', 'remote_video'], 'Select a Video media item containing an MP4, or a Remote video media item containing a YouTube URL.'],
      'poster_media' => ['Poster image', ['image'], 'Optional image shown before playback.'],
      'background_media' => ['Page background', ['image'], 'Optional fixed photograph behind the tinted glass panel.'],
    ] as $key => [$label, $bundles, $description]) {
      $id = $config->get($key);
      $form[$key] = [
        '#type' => 'entity_autocomplete', '#title' => $this->t($label),
        '#target_type' => 'media', '#selection_settings' => ['target_bundles' => $bundles],
        '#default_value' => $id ? Media::load($id) : NULL,
        '#description' => $this->t($description),
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    if ($id = $form_state->getValue('promo_media')) {
      $media = Media::load($id);
      if ($media?->bundle() === 'remote_video') {
        $field = $media->getSource()->getConfiguration()['source_field'];
        if (!YouTubeUrl::id($media->get($field)->value)) {
          $form_state->setErrorByName('promo_media', $this->t('Choose a YouTube video for the remote promo source.'));
        }
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('usandthem_video.promo')->set('title', $form_state->getValue('title'));
    foreach (['promo_media', 'poster_media', 'background_media'] as $key) {
      $config->set($key, $form_state->getValue($key) ? (int) $form_state->getValue($key) : NULL);
    }
    $subtitle = $form_state->getValue('subtitle');
    $config->set('subtitle', ['value' => $subtitle['value'], 'format' => $subtitle['format']]);
    $config->save();
    parent::submitForm($form, $form_state);
  }
}
