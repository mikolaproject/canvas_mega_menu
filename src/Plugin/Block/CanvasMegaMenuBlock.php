<?php

declare(strict_types=1);

namespace Drupal\canvas_mega_menu\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\canvas_mega_menu\MenuTreeBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a Mercury Contextual Mega Navigation block.
 */
#[Block(
  id: 'canvas_mega_menu_block',
  admin_label: new TranslatableMarkup('Mercury Contextual Mega Navigation'),
  category: new TranslatableMarkup('Navigation'),
)]
final class CanvasMegaMenuBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs a CanvasMegaMenuBlock instance.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected MenuTreeBuilder $treeBuilder,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected PathMatcherInterface $pathMatcher,
    protected RouteMatchInterface $routeMatch,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    /** @var \Drupal\canvas_mega_menu\MenuTreeBuilder $tree_builder */
    $tree_builder = $container->get('canvas_mega_menu.tree_builder');
    /** @var \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager */
    $entity_type_manager = $container->get('entity_type.manager');
    /** @var \Drupal\Core\Path\PathMatcherInterface $path_matcher */
    $path_matcher = $container->get('path.matcher');
    /** @var \Drupal\Core\Routing\RouteMatchInterface $route_match */
    $route_match = $container->get('current_route_match');

    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $tree_builder,
      $entity_type_manager,
      $path_matcher,
      $route_match,
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'menu_name' => 'main',
      'enable_mega_menu' => TRUE,
      'mega_menu_style' => 'mega',
      'enable_breadcrumbs' => TRUE,
      'vertical_spacing' => TRUE,
      'show_trail_children' => TRUE,
      'show_home' => TRUE,
      'show_trail_icons' => TRUE,
      'breadcrumbs_style' => 'default',
      'show_top_border' => FALSE,
      'show_bottom_border' => TRUE,
      'enable_mobile_menu' => TRUE,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $menus = $this->entityTypeManager->getStorage('menu')->loadMultiple();
    $options = [];
    foreach ($menus as $menu) {
      $options[$menu->id()] = $menu->label();
    }

    $form['menu_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Menu'),
      '#options' => $options,
      '#default_value' => $this->configuration['menu_name'],
      '#required' => TRUE,
    ];

    $form['enable_mega_menu'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable desktop dropdown / mega-menu'),
      '#default_value' => $this->configuration['enable_mega_menu'],
    ];

    $form['mega_menu_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Desktop menu design style'),
      '#options' => [
        'mega' => $this->t('Full-width mega-menu (2-zone layout)'),
        'dropdown' => $this->t('Classic dropdown list'),
      ],
      '#default_value' => $this->configuration['mega_menu_style'] ?? 'mega',
      '#states' => [
        'visible' => [
          ':input[name="settings[enable_mega_menu]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['enable_breadcrumbs'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable breadcrumbs bar'),
      '#default_value' => $this->configuration['enable_breadcrumbs'],
    ];

    $form['vertical_spacing'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add vertical spacing (like native breadcrumbs)'),
      '#description' => $this->t('Applies standard top and bottom margins to match native theme breadcrumbs.'),
      '#default_value' => $this->configuration['vertical_spacing'] ?? TRUE,
    ];

    $form['show_trail_children'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show child navigation items'),
      '#description' => $this->t('When disabled, renders standard linear breadcrumbs up to the current page.'),
      '#default_value' => $this->configuration['show_trail_children'],
    ];

    $form['show_home'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Home icon link'),
      '#default_value' => $this->configuration['show_home'],
    ];

    $form['show_trail_icons'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show icons in breadcrumbs'),
      '#default_value' => $this->configuration['show_trail_icons'] ?? TRUE,
    ];

    $form['breadcrumbs_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Breadcrumbs design style'),
      '#options' => [
        'default' => $this->t('Standard pills (Default)'),
        'chevron' => $this->t('Chevron arrows'),
        'segmented' => $this->t('Segmented bar'),
      ],
      '#default_value' => $this->configuration['breadcrumbs_style'] ?? 'default',
    ];

    $form['show_top_border'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show top border'),
      '#default_value' => $this->configuration['show_top_border'] ?? FALSE,
    ];

    $form['show_bottom_border'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show bottom border'),
      '#default_value' => $this->configuration['show_bottom_border'] ?? TRUE,
    ];

    $form['enable_mobile_menu'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Replace default mobile menu'),
      '#description' => $this->t('Replaces the default theme menu on mobile viewports (< 768px) with a 3-level expandable accordion while keeping language switchers, theme toggles, and header buttons intact.'),
      '#default_value' => $this->configuration['enable_mobile_menu'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['menu_name'] = $form_state->getValue('menu_name');
    $this->configuration['enable_mega_menu'] = (bool) $form_state->getValue('enable_mega_menu');
    $this->configuration['mega_menu_style'] = (string) $form_state->getValue('mega_menu_style');
    $this->configuration['enable_breadcrumbs'] = (bool) $form_state->getValue('enable_breadcrumbs');
    $show_top_border = (bool) $form_state->getValue('show_top_border');
    $show_bottom_border = (bool) $form_state->getValue('show_bottom_border');
    $vertical_spacing = (bool) $form_state->getValue('vertical_spacing') || $show_top_border || $show_bottom_border;
    $this->configuration['vertical_spacing'] = $vertical_spacing;
    $this->configuration['show_trail_children'] = (bool) $form_state->getValue('show_trail_children');
    $this->configuration['show_home'] = (bool) $form_state->getValue('show_home');
    $this->configuration['show_trail_icons'] = (bool) $form_state->getValue('show_trail_icons');
    $this->configuration['breadcrumbs_style'] = $form_state->getValue('breadcrumbs_style');
    $this->configuration['show_top_border'] = $show_top_border;
    $this->configuration['show_bottom_border'] = $show_bottom_border;
    $this->configuration['enable_mobile_menu'] = (bool) $form_state->getValue('enable_mobile_menu');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $menu_name = $this->configuration['menu_name'] ?? 'main';
    $enable_mega_menu = (bool) ($this->configuration['enable_mega_menu'] ?? TRUE);
    $enable_breadcrumbs = (bool) ($this->configuration['enable_breadcrumbs'] ?? TRUE);
    $show_top_border = (bool) ($this->configuration['show_top_border'] ?? FALSE);
    $show_bottom_border = (bool) ($this->configuration['show_bottom_border'] ?? TRUE);
    $vertical_spacing = (bool) ($this->configuration['vertical_spacing'] ?? TRUE) || $show_top_border || $show_bottom_border;
    $show_trail_children = (bool) ($this->configuration['show_trail_children'] ?? TRUE);
    $is_front = $this->pathMatcher->isFrontPage();

    $enable_mobile_menu = (bool) ($this->configuration['enable_mobile_menu'] ?? TRUE);

    if ($enable_mobile_menu && $menu_name !== '') {
      canvas_mega_menu_register_mobile_menu($menu_name);
    }

    if (!$enable_mega_menu && !$enable_mobile_menu && (!$enable_breadcrumbs || $is_front)) {
      return [];
    }

    $data = $this->treeBuilder->build($menu_name, $show_trail_children);
    $route_name = $this->routeMatch->getRouteName() ?? '';
    $is_canvas_preview = str_starts_with($route_name, 'canvas.') || str_starts_with($route_name, 'experience_builder.');

    $trail_chain = ($enable_breadcrumbs && !$is_front) ? $data['trail_chain'] : [];

    // Provide a live preview chain inside the Canvas so the block is visible.
    if ($is_canvas_preview && $enable_breadcrumbs && empty($trail_chain) && !empty($data['tree'])) {
      $first = $data['tree'][0];
      $first['role'] = 'current';
      $trail_chain[] = $first;
      if ($show_trail_children && !empty($first['children'])) {
        foreach ($first['children'] as $child) {
          $child['role'] = 'child';
          $trail_chain[] = $child;
        }
      }
    }

    return [
      '#type' => 'container',
      '#attributes' => [
        'data-cmm-menu' => $menu_name,
      ],
      'component' => [
        '#type' => 'component',
        '#component' => 'canvas_mega_menu:mega-menu',
        '#props' => [
          'menu_tree' => ($enable_mega_menu || $enable_mobile_menu) ? $data['tree'] : [],
          'trail_chain' => $trail_chain,
          'enable_mega_menu' => $enable_mega_menu,
          'mega_menu_style' => $this->configuration['mega_menu_style'] ?? 'mega',
          'enable_breadcrumbs' => $enable_breadcrumbs && (!$is_front || $is_canvas_preview),
          'enable_mobile_menu' => $enable_mobile_menu,
          'vertical_spacing' => $vertical_spacing,
          'show_trail_icons' => (bool) ($this->configuration['show_trail_icons'] ?? TRUE),
          'breadcrumbs_style' => $this->configuration['breadcrumbs_style'] ?? 'default',
          'show_home' => (bool) ($this->configuration['show_home'] ?? TRUE),
          'show_top_border' => $show_top_border,
          'show_bottom_border' => $show_bottom_border,
        ],
      ],
      '#cache' => [
        'contexts' => [
          'route',
          'route.name',
          'url.path',
          'url.path.is_front',
          'languages:language_interface',
          'user.permissions',
        ],
        'tags' => ['config:system.menu.' . $menu_name],
      ],
    ];
  }

}
