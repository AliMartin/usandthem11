<?php

/**
 * @file
 * Apply the reviewed home introduction and reduce overlapping biography copy.
 *
 * Run with: ddev drush php:script content/copy/update-home-introduction.php
 */

use Drupal\node\Entity\Node;

$home = Node::load(3);
$durga = Node::load(4);
if (!$home || !$durga || $home->get('body')->isEmpty() || $durga->get('body')->isEmpty()) {
  throw new RuntimeException('Expected home and Durga body fields were not found.');
}
$copy = trim(file_get_contents(__DIR__ . '/home-introduction.html'));
if ($home->body->value !== $copy || $home->body->format !== 'full_html') {
  $home->setNewRevision(TRUE);
  $home->setRevisionLogMessage('Expand home introduction for promoters with a show overview and promo/booking links.');
  $home->body->value = $copy;
  $home->body->format = 'full_html';
  $home->save();
  print "Updated home introduction as a new revision.\n";
}

$body = $durga->body->value;
$start = strpos($body, '<h2>Us and Them</h2>');
$end = strpos($body, '<p><a class="btn btn-primary" href="/shows">', $start === FALSE ? 0 : $start);
if ($start === FALSE || $end === FALSE) {
  throw new RuntimeException('Durga overview boundaries changed; review that section manually.');
}
$overview = '<h2>Us and Them</h2><p>With <strong>Us and Them</strong>, Durga takes the lead vocal role in an international band celebrating the music of Pink Floyd. Her experience of performing these songs with Pink Floyd brings a personal connection to this chapter of her career.</p><p><a href="/">Explore Us and Them and the live show</a>, or browse the upcoming dates below.</p>';
$updated = substr($body, 0, $start) . $overview . substr($body, $end);
if ($updated !== $body) {
  $durga->setNewRevision(TRUE);
  $durga->setRevisionLogMessage('Shorten the band overview to complement the expanded home introduction; retain biography, media and interview.');
  $durga->body->value = $updated;
  $durga->save();
  print "Updated Durga overview as a new revision.\n";
}
