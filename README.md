# Canvas Mega Menu

Navigation module for Drupal 11 and Drupal Canvas built around the native
Single Directory Component `canvas_mega_menu:mega-menu`. It renders desktop
submenus, a contextual active-trail bar, and a responsive mobile accordion from
standard Drupal menu trees.

## Features

### Desktop Mega-Menu and Dropdown Modes

On viewports from `768px` upward, hovering or focusing top-level header links
opens an expandable drawer populated from the configured menu tree up to three
levels deep:

- **Full-width mega-menu (`mega`)**: Pairs a left overview panel (root icon,
  heading, arrow link, and description) with an adaptive right area. Menus with
  third-level items render as multi-column groups; two-level menus switch to
  description cards when child descriptions are set, or compact links when they
  are omitted.
- **Classic dropdown (`dropdown`)**: Anchors a narrow panel beneath the active
  header link and opens third-level items in side flyout lists on hover or focus.

### Contextual Active-Trail Bar

When enabled, the bar builds the chain from parent links to the current page
and optionally appends direct child links so visitors can move both upward and
deeper inside the current section. Turning child links off leaves a linear
breadcrumb chain. The bar supports `default` pills separated by slashes,
`chevron` arrows, and a `segmented` container, along with toggles for the home
link, Phosphor icons, vertical spacing, and top or bottom borders.

### Mobile Three-Level Accordion

For menus registered by the block, the module applies the
`menu--canvas-mega-menu.html.twig` template and loads up to three enabled
levels regardless of header block depth limits. Below `768px`, parent rows
expose expandable accordion buttons with `aria-expanded` state management.

### Phosphor Icons, Color Tokens, and Descriptions

During installation, `canvas_mega_menu_install()` adds two fields to
`menu_link_attributes.config`:

- **Phosphor Icon (`icon`)**: Stores an icon slug from
  [Phosphor Icons](https://phosphoricons.com) (such as `house`, `folder`, or
  `rocket-launch`), validated against `/^[a-z0-9-]+$/` and rendered in Twig via
  Drupal's `icon('phosphor', ...)` helper.
- **Accent Color (`color`)**: Maps each link to theme variables (`primary`,
  `secondary`, `accent`) or palette tokens (`blue`, `emerald`, `amber`,
  `purple`, `rose`, `slate`) applied through `cmm-color--*` classes.

Standard Drupal menu link descriptions appear beneath section overviews,
column headers, sub-links, and feature cards. When editing inside Drupal Canvas
or Experience Builder preview routes, the block populates a sample trail from
the first menu branch so the bar remains visible before a page trail exists.

## Requirements

- Drupal 11 (`^11`)
- Drupal Canvas (`drupal/canvas`)
- Menu Link Attributes (`drupal/menu_link_attributes`)
- Phosphor Icons provider supporting Twig `icon('phosphor', ...)` calls
- Theme CSS custom properties (`--background`, `--foreground`, `--border`,
  `--radius`), with built-in fallback variables when absent

Project releases and issue tracking live on the
[Canvas Mega Menu page](https://classic.drupal.org/project/canvas_mega_menu).

## Installation

1. Require the package with `composer require 'drupal/canvas_mega_menu:^1.0'`.
2. Enable the module via **Extend** (`/admin/modules`) or run
   `drush en canvas_mega_menu`.

## Configuration

1. Open **Structure > Menus** (`/admin/structure/menu`) and populate link
   descriptions, **Phosphor Icon** names, and **Accent Color** selections.
2. Place the **Mercury Contextual Mega Navigation** (`canvas_mega_menu_block`)
   block in Drupal Canvas or under **Structure > Block layout**
   (`/admin/structure/block`).
3. Choose the target menu, desktop mode (`mega` or `dropdown`), trail style
   (`default`, `chevron`, or `segmented`), border toggles, and mobile menu
   replacement option.
