<?php

namespace Drupal\usandthem_site;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\Core\Field\FieldPurger;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;

/**
 * One-time migration preserving node revision IDs, languages and image metadata.
 */
final class ArticleImageMediaMigration {

  public static function run(): string {
    $database = \Drupal::database();
    $state = \Drupal::state();
    $key = 'usandthem_site.article_image_migration';
    $backup = $state->get($key);
    $storage = FieldStorageConfig::load('node.field_image');
    if (!$backup && $storage?->getType() === 'entity_reference') {
      return 'Article field_image already references Media.';
    }
    if (!MediaType::load('image')) {
      throw new \RuntimeException('The Image media bundle must exist before migrating.');
    }
    if (!$backup) {
      if (!$storage || $storage->getType() !== 'image' || array_values($storage->getBundles()) !== ['article']) {
        throw new \RuntimeException('Expected an Image field used only by Article.');
      }
      $backup = [
        'field' => FieldConfig::load('node.article.field_image')->toArray(),
        'storage' => $storage->toArray(),
        'storage_uuid' => $storage->getUniqueStorageIdentifier(),
        'tables' => [], 'displays' => [], 'media' => [],
      ];
      foreach (['node__field_image', 'node_revision__field_image'] as $table) {
        $backup['tables'][$table] = $database->select($table, 'i')->fields('i')->execute()->fetchAll(\PDO::FETCH_ASSOC);
      }
      foreach (['entity_form_display', 'entity_view_display'] as $entity_type) {
        foreach (\Drupal::entityTypeManager()->getStorage($entity_type)->loadByProperties(['targetEntityType' => 'node', 'bundle' => 'article']) as $display) {
          if ($component = $display->getComponent('field_image')) {
            $backup['displays'][$entity_type][$display->id()] = $component;
          }
        }
      }
      $state->set($key, $backup);
    }

    $source_field = MediaType::load('image')->getSource()->getConfiguration()['source_field'];
    // Establish media/file usage before purging the old file-reference field.
    foreach ($backup['tables'] as $rows) {
      foreach ($rows as $row) {
        $image = [];
        foreach (['target_id', 'alt', 'title', 'width', 'height'] as $property) {
          $image[$property] = $row['field_image_' . $property];
        }
        $identity = hash('sha256', serialize([$row['langcode'], $image]));
        if (!isset($backup['media'][$identity])) {
          if (!\Drupal::entityTypeManager()->getStorage('file')->load($image['target_id'])) {
            throw new \RuntimeException('An existing article image file is missing; migration stopped.');
          }
          $media = Media::create([
            'bundle' => 'image', 'langcode' => $row['langcode'], 'status' => 1,
            $source_field => $image,
          ]);
          $media->save();
          $backup['media'][$identity] = $media->id();
          $state->set($key, $backup);
        }
      }
    }

    if ($storage?->getType() === 'image') {
      $storage->delete();
    }
    if (!FieldStorageConfig::load('node.field_image')) {
      // Purge ONLY the old field's UUID. Never purge unrelated deleted fields.
      $purger = \Drupal::service(FieldPurger::class);
      $purger->purgeBatch(10000, $backup['storage_uuid']);
      $deleted = \Drupal::service('entity_field.deleted_fields_repository')->getFieldStorageDefinitions();
      if (isset($deleted[$backup['storage_uuid']])) {
        throw new \RuntimeException('Old image storage still has data to purge; retry the update.');
      }
      FieldStorageConfig::create([
        'field_name' => 'field_image', 'entity_type' => 'node',
        'type' => 'entity_reference', 'settings' => ['target_type' => 'media'],
        'cardinality' => $backup['storage']['cardinality'],
        'translatable' => $backup['storage']['translatable'],
      ])->save();
    }
    if (!FieldConfig::load('node.article.field_image')) {
      FieldConfig::create([
        'field_name' => 'field_image', 'entity_type' => 'node', 'bundle' => 'article',
        'label' => $backup['field']['label'], 'description' => 'Select or upload an image using the Media Library.',
        'required' => $backup['field']['required'], 'translatable' => $backup['field']['translatable'],
        'settings' => ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image'], 'auto_create' => FALSE]],
      ])->save();
    }

    // Restore current and historical rows directly: saving nodes here would
    // change revision metadata and could overwrite translation history.
    $transaction = $database->startTransaction();
    foreach ($backup['tables'] as $table => $rows) {
      $database->delete($table)->execute();
      foreach ($rows as $row) {
        $image = [];
        foreach (['target_id', 'alt', 'title', 'width', 'height'] as $property) {
          $image[$property] = $row['field_image_' . $property];
        }
        $identity = hash('sha256', serialize([$row['langcode'], $image]));
        $new_row = array_intersect_key($row, array_flip(['bundle', 'deleted', 'entity_id', 'revision_id', 'langcode', 'delta']));
        $new_row['field_image_target_id'] = $backup['media'][$identity];
        $database->insert($table)->fields($new_row)->execute();
      }
    }
    unset($transaction);

    foreach ($backup['displays']['entity_form_display'] ?? [] as $id => $component) {
      $display = \Drupal::entityTypeManager()->getStorage('entity_form_display')->load($id);
      $component['type'] = 'media_library_widget';
      $component['settings'] = ['media_types' => ['image']];
      $display->setComponent('field_image', $component)->save();
    }
    foreach ($backup['displays']['entity_view_display'] ?? [] as $id => $component) {
      $display = \Drupal::entityTypeManager()->getStorage('entity_view_display')->load($id);
      $mode = $display->getMode() === 'teaser' ? 'article_teaser_image' : 'article_image';
      if (!EntityViewMode::load('media.' . $mode)) {
        EntityViewMode::create(['id' => 'media.' . $mode, 'targetEntityType' => 'media', 'label' => ucwords(str_replace('_', ' ', $mode)), 'status' => TRUE])->save();
      }
      $media_display = EntityViewDisplay::load('media.image.' . $mode) ?? EntityViewDisplay::create([
        'targetEntityType' => 'media', 'bundle' => 'image', 'mode' => $mode, 'status' => TRUE,
      ]);
      $image_settings = $component['settings'];
      $image_settings['image_link'] = '';
      $media_display->setComponent($source_field, ['type' => 'image', 'label' => 'hidden', 'settings' => $image_settings]);
      foreach (['name', 'created', 'uid', 'thumbnail'] as $hidden) {
        $media_display->removeComponent($hidden);
      }
      $media_display->save();
      $component['type'] = 'entity_reference_entity_view';
      $component['settings'] = ['view_mode' => $mode, 'link' => FALSE];
      $display->setComponent('field_image', $component)->save();
    }
    \Drupal::entityTypeManager()->getStorage('node')->resetCache();
    \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
    $state->delete($key);
    return 'Article field_image now uses Media Library; migrated ' . count($backup['media']) . ' image(s), preserving current and revision references.';
  }

}
