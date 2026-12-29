<?php

namespace Drupal\usandthem_site\EventSubscriber;

use Drupal\node\NodeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps decorative nodes out of public pages without denying formatter access.
 */
final class SitePageSubscriber implements EventSubscriberInterface {

  public static function getSubscribedEvents(): array {
    return [
      // After routing and parameter conversion, before controller rendering.
      KernelEvents::REQUEST => ['onRequest', 0],
      KernelEvents::RESPONSE => ['onResponse', 0],
    ];
  }

  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    $node = $request->attributes->get('node');
    if ($request->attributes->get('_route') === 'entity.node.canonical'
      && $node instanceof NodeInterface
      && $node->bundle() === 'background_image') {
      // This also covers URL aliases and canonical JSON requests. Entity and
      // field access stay intact for the random view and admin edit routes.
      throw new NotFoundHttpException();
    }
  }

  public function onResponse(ResponseEvent $event): void {
    $code = match ($event->getRequest()->attributes->get('_route')) {
      'usandthem_site.not_found' => 404,
      'usandthem_site.access_denied' => 403,
      default => NULL,
    };
    if ($code !== NULL) {
      $event->getResponse()->setStatusCode($code);
      $event->getResponse()->headers->set('X-Robots-Tag', 'noindex');
    }
  }

}
