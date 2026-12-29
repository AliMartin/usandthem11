<?php

namespace Drupal\usandthem_site\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Provides publicly accessible content for Drupal's error-page subrequests.
 */
final class ErrorPageController extends ControllerBase {

  public function notFound(): array {
    return $this->buildPage('404', $this->t('Page not found'), $this->t('We couldn’t find the page you’re looking for. It may have moved, or the link may be out of date.'));
  }

  public function accessDenied(): array {
    return $this->buildPage('403', $this->t('Access denied'), $this->t('You don’t have permission to view this page. If you need access, please sign in with the appropriate account.'));
  }

  private function buildPage(string $code, $heading, $message): array {
    return [
      '#theme' => 'usandthem_error_page',
      '#code' => $code,
      '#heading' => $heading,
      '#message' => $message,
      '#logged_in' => $this->currentUser()->isAuthenticated(),
      '#cache' => ['max-age' => 0],
    ];
  }

}
