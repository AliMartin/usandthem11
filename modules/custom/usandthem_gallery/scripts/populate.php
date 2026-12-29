<?php

/**
 * Populate the initial review gallery from existing site photographs.
 * Existing files are reused; no originals or background nodes are altered.
 */
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

$path = \Drupal::service('path_alias.manager')->getPathByAlias('/gallery');
$gallery = Node::load(basename($path));
if (!$gallery || $gallery->bundle() !== 'gallery' || !$gallery->get('field_gallery_images')->isEmpty()) {
  throw new RuntimeException('Expected an empty Gallery at /gallery; no content was changed.');
}
$ids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'background_image')->sort('nid')->execute();
$references = [];
foreach (Node::loadMultiple($ids) as $i => $background) {
  $image = $background->get('field_background_image')->first()->getValue();
  $existing = \Drupal::entityQuery('media')->accessCheck(FALSE)->condition('bundle', 'image')->condition('field_media_image.target_id', $image['target_id'])->range(0, 1)->execute();
  if ($existing) {
    $id = reset($existing);
  }
  else {
    $number = count($references) + 1;
    $image['alt'] = 'Us and Them live in concert — photograph ' . $number;
    $media = Media::create([
      'bundle' => 'image', 'name' => 'Us and Them live — ' . $number,
      'status' => 1, 'uid' => 1, 'field_media_image' => $image,
    ]);
    $media->save();
    $id = $media->id();
  }
  $references[] = ['target_id' => $id];
}
$gallery->set('field_gallery_images', $references);
$gallery->set('body', ['value' => '<p>On stage with Us and Them featuring Durga McBroom.</p>', 'format' => 'basic_html']);
$gallery->save();
echo 'Gallery node ' . $gallery->id() . ' populated with ' . count($references) . ' existing photographs.' . PHP_EOL;
