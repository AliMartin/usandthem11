<?php

namespace Drupal\usandthem_site\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\webform\Entity\Webform;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Presents the booking webform within the site's content panel.
 */
final class ContactController extends ControllerBase {

  public function build(): array {
    $webform = Webform::load('booking_enquiry');
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    $access = $webform->access('submission_create', NULL, TRUE);
    if (!$access->isAllowed()) {
      throw new AccessDeniedHttpException();
    }
    $build = [
      '#theme' => 'usandthem_contact',
      '#form' => $webform->getSubmissionForm(),
      '#cache' => ['max-age' => 0],
    ];
    CacheableMetadata::createFromRenderArray($build)->addCacheableDependency($webform)
      ->addCacheableDependency($access)->applyTo($build);
    return $build;
  }

}
