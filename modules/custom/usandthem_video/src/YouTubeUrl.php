<?php

namespace Drupal\usandthem_video;

/**
 * Extracts a video identifier without making external requests.
 */
final class YouTubeUrl {
  public static function id(string $url): ?string {
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], TRUE)) {
      return NULL;
    }
    $host = strtolower($parts['host'] ?? '');
    $path = trim($parts['path'] ?? '', '/');
    $id = NULL;
    if (in_array($host, ['youtu.be', 'www.youtu.be'], TRUE)) {
      $id = explode('/', $path)[0];
    }
    elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], TRUE)) {
      if ($path === 'watch') {
        parse_str($parts['query'] ?? '', $query);
        $id = $query['v'] ?? NULL;
      }
      elseif (preg_match('@^(?:embed|shorts|live)/([^/]+)@', $path, $matches)) {
        $id = $matches[1];
      }
    }
    return is_string($id) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) ? $id : NULL;
  }
}
