<?php

declare(strict_types=1);

namespace Drupal\canvas_mega_menu;

use Drupal\Core\Menu\MenuActiveTrailInterface;
use Drupal\Core\Menu\MenuLinkTreeInterface;
use Drupal\Core\Menu\MenuTreeParameters;

/**
 * Builds structured menu trees and active trail chains for the SDC component.
 */
final class MenuTreeBuilder {

  public const ALLOWED_COLORS = [
    'primary',
    'secondary',
    'accent',
    'blue',
    'emerald',
    'amber',
    'purple',
    'rose',
    'slate',
  ];

  public function __construct(
    private readonly MenuLinkTreeInterface $menuTree,
    private readonly MenuActiveTrailInterface $activeTrail,
  ) {}

  /**
   * Builds structured menu data for the mega-nav SDC component.
   */
  public function build(string $menu_name = 'main', bool $include_children = TRUE): array {
    $parameters = new MenuTreeParameters();
    $parameters->onlyEnabledLinks();
    $parameters->setMaxDepth(3);

    $active_trail_ids = $this->activeTrail->getActiveTrailIds($menu_name);
    $parameters->setActiveTrail($active_trail_ids);

    $tree = $this->menuTree->load($menu_name, $parameters);
    $manipulators = [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ];
    $tree = $this->menuTree->transform($tree, $manipulators);

    $active_link = $this->activeTrail->getActiveLink($menu_name);
    $active_plugin_id = $active_link ? $active_link->getPluginId() : NULL;

    $normalized_tree = $this->normalizeBranch($tree, $active_plugin_id);
    $trail_chain = $this->extractActiveChain($normalized_tree, $include_children);

    return [
      'tree' => $normalized_tree,
      'trail_chain' => $trail_chain,
    ];
  }

  /**
   * Recursively normalizes menu elements with link attributes.
   */
  private function normalizeBranch(array $elements, ?string $active_plugin_id): array {
    $items = [];

    foreach ($elements as $element) {
      $link = $element->link;
      $url_obj = $link->getUrlObject();
      $options = $url_obj->getOptions();
      $attributes = $options['attributes'] ?? [];

      $plugin_id = $link->getPluginId();
      $children = !empty($element->subtree)
        ? $this->normalizeBranch($element->subtree, $active_plugin_id)
        : [];

      // Check if child items have nested children (columns vs. cards layout).
      $has_grandchildren = FALSE;
      foreach ($children as $child) {
        if (!empty($child['children'])) {
          $has_grandchildren = TRUE;
          break;
        }
      }

      $raw_icon = is_string($attributes['icon'] ?? NULL) ? trim($attributes['icon']) : '';
      $icon = ($raw_icon !== '' && preg_match('/^[a-z0-9_-]+$/', $raw_icon) === 1)
        ? $raw_icon
        : 'folder';

      $raw_color = is_string($attributes['color'] ?? NULL) ? trim($attributes['color']) : '';
      $color = in_array($raw_color, self::ALLOWED_COLORS, TRUE) ? $raw_color : 'primary';

      $items[] = [
        'id' => $plugin_id,
        'title' => (string) $link->getTitle(),
        'description' => (string) $link->getDescription(),
        'url' => $url_obj->toString(),
        'icon' => $icon,
        'color' => $color,
        'in_active_trail' => (bool) $element->inActiveTrail,
        'is_current' => $plugin_id === $active_plugin_id,
        'has_grandchildren' => $has_grandchildren,
        'children' => $children,
      ];
    }

    return $items;
  }

  /**
   * Extracts strict chain: [All Parents] -> [Current] -> [Direct Children].
   */
  private function extractActiveChain(array $tree, bool $include_children = TRUE): array {
    $chain = [];
    $current_level = $tree;

    while (!empty($current_level)) {
      $found_active = NULL;

      foreach ($current_level as $item) {
        if ($item['in_active_trail']) {
          $found_active = $item;
          break;
        }
      }

      if (!$found_active) {
        break;
      }

      if ($found_active['is_current']) {
        $found_active['role'] = 'current';
        $chain[] = $found_active;

        if ($include_children && !empty($found_active['children'])) {
          foreach ($found_active['children'] as $child) {
            $child['role'] = 'child';
            $chain[] = $child;
          }
        }
        break;
      }

      // Parent item along the active trail.
      $found_active['role'] = 'parent';
      $chain[] = $found_active;
      $current_level = $found_active['children'];
    }

    return $chain;
  }

}
