<?php

declare(strict_types=1);

namespace Drupal\canvas_mega_menu\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Provides a JSON decode Twig filter for the mega-nav SDC component.
 */
final class CanvasMegaMenuTwigExtension extends AbstractExtension {

  /**
   * {@inheritdoc}
   */
  public function getFilters(): array {
    return [
      new TwigFilter('cmm_json_decode', [$this, 'jsonDecode']),
    ];
  }

  /**
   * Decodes a JSON string into an associative array.
   */
  public function jsonDecode(?string $json): array {
    if (empty($json)) {
      return [];
    }
    $decoded = json_decode($json, TRUE);
    return is_array($decoded) ? $decoded : [];
  }

}
