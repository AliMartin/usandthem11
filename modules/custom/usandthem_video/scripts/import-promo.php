<?php

/**
 * Register the supplied local MP4 without loading its contents into PHP memory.
 */
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\menu_link_content\Entity\MenuLinkContent;

$uri = 'public://videos/us-and-them-promo.mp4';
$files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
$file = $files ? reset($files) : File::create([
  'uri' => $uri, 'filename' => 'us-and-them-promo.mp4',
  'filemime' => 'video/mp4', 'filesize' => filesize($uri), 'uid' => 1, 'status' => 1,
]);
$file->save();
$existing = \Drupal::entityQuery('media')->accessCheck(FALSE)->condition('bundle', 'video')->condition('field_media_video_file.target_id', $file->id())->execute();
$media = $existing ? Media::load(reset($existing)) : Media::create([
  'bundle' => 'video', 'name' => 'Us and Them — main promo video',
  'uid' => 1, 'status' => 1, 'field_media_video_file' => ['target_id' => $file->id()],
]);
$violations = $media->validate();
if (count($violations)) {
  throw new RuntimeException((string) $violations);
}
$media->save();
\Drupal::configFactory()->getEditable('usandthem_video.promo')->set('promo_media', (int) $media->id())->save();
$links = \Drupal::entityQuery('menu_link_content')->accessCheck(FALSE)->condition('menu_name', 'main')->condition('link.uri', 'internal:/video')->execute();
if (!$links) {
  MenuLinkContent::create(['title' => 'Video', 'menu_name' => 'main', 'link' => ['uri' => 'internal:/video'], 'weight' => 2])->save();
}
echo 'Selected Video Media ' . $media->id() . ' for /video.' . PHP_EOL;
