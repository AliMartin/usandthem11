<?php

namespace Drupal\usandthem_shows\EventSubscriber;

use Drupal\node\NodeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps individual shows off public routes while preserving listing access.
 */
final class ShowPageSubscriber implements EventSubscriberInterface {

  public static function getSubscribedEvents(): array {
    return [KernelEvents::REQUEST => ['onRequest', 0]];
  }

  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    $node = $request->attributes->get('node');
    if ($request->attributes->get('_route') === 'entity.node.canonical'
      && $node instanceof NodeInterface
      && $node->bundle() === 'show') {
      // Covers aliases and canonical JSON requests without affecting Views or
      // Drupal's permission checks on edit/delete routes.
      throw new NotFoundHttpException();
    }
  }

}
