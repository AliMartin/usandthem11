<?php

namespace Drupal\usandthem_site;

use Drupal\Core\Serialization\Yaml;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\webform\Entity\Webform;

/**
 * Installs the booking form without replacing existing forms or submissions.
 */
final class BookingEnquiry {

  public static function configure(): string {
    if (!Webform::load('booking_enquiry')) {
      $path = \Drupal::service('extension.list.module')->getPath('usandthem_site');
      $values = Yaml::decode(file_get_contents($path . '/config/optional/webform.webform.booking_enquiry.yml'));
      Webform::create($values)->save();
    }
    $links = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties([
      'menu_name' => 'main', 'link.uri' => 'internal:/contact',
    ]);
    if (!$links) {
      MenuLinkContent::create([
        'title' => 'Contact', 'link' => ['uri' => 'internal:/contact'],
        'menu_name' => 'main', 'weight' => 4, 'enabled' => TRUE,
      ])->save();
    }
    return 'Created the booking enquiry webform with Honeypot protection and a Contact menu link.';
  }

}
