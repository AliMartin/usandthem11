<?php

/**
 * Read-only verification of Article SEO setup and analysis integration.
 */
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;

$mapping = \Drupal::service('entity_field.manager')->getFieldMapByFieldType('yoast_seo');
$bundles = $mapping['node']['field_yoast_seo']['bundles'] ?? [];
if (array_values($bundles) !== ['article']) {
  throw new RuntimeException('SEO field must be restricted to Article.');
}
$switcher = \Drupal::service('account_switcher');
$switcher->switchTo(User::load(1));
try {
  $ids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'article')->range(0, 1)->execute();
  $node = $ids ? Node::load(reset($ids)) : Node::create(['type' => 'article', 'title' => 'SEO verification']);
  $form = \Drupal::service('entity.form_builder')->getForm($node);
  foreach (['field_yoast_seo', 'field_metatag', 'path'] as $name) {
    if (!isset($form[$name])) {
      throw new RuntimeException('Missing Article widget: ' . $name);
    }
  }
  $node->set('field_yoast_seo', [
    'focus_keyword' => 'Pink Floyd tribute', 'status' => '0',
    'title' => 'Article SEO verification title',
    'description' => 'Article SEO verification description',
  ]);
  // Changes remain in memory: do not save the test title or metadata.
  $preview = \Drupal::service('yoast_seo.entity_analyser')->createEntityPreview($node, 'usandthem11', 'full');
  if (($preview['metaTitle'] ?? '') !== 'Article SEO verification title'
    || ($preview['meta'] ?? '') !== 'Article SEO verification description') {
    throw new RuntimeException('Custom SEO title/description not applied to analysis preview.');
  }
  if (empty($preview['text'])) {
    throw new RuntimeException('Article analysis preview has no rendered content.');
  }
  foreach (['libraries/rtseo.js/dist/rtseo.js', 'libraries/rtseo.js/dist/rtseo.min.css'] as $path) {
    if (!is_file(DRUPAL_ROOT . '/' . $path)) {
      throw new RuntimeException('Missing analysis asset: ' . $path);
    }
  }
  echo "Passed: Article-only SEO field, Article widgets, analysis preview, custom metadata and analysis assets.\n";
}
finally {
  $switcher->switchBack();
}
