# Drupal Canvas Mega Menu & Contextual Navigation

Provides a contextual mega-menu drawer, customizable breadcrumbs bar, and a
3-level mobile accordion navigation component for Drupal Canvas and Drupal CMS
2.0 themes.

## Features

- **Desktop 2-Zone Mega-Menu**: Displays a root section overview on the left
  and a 2-level or 3-level column/card grid on the right with descriptions,
  Phosphor icons, and theme color tokens.
- **Contextual Breadcrumbs Bar**: Replaces standard breadcrumbs with
  interactive pills, chevron arrows, or a segmented bar, including direct
  child navigation links.
- **Mobile Accordion Drawer**: Replaces the default mobile menu toggle on
  viewports below 768px with a native 3-level vertical accordion.
- **Drupal Canvas Ready**: All display options (menu selection, breadcrumbs
  styles, icons, vertical spacing, top/bottom borders, and mobile drawer) are
  configurable directly in the Canvas visual editor.

## Requirements

- Drupal 11.x
- [Drupal Canvas](https://drupal.org)
- Any Drupal CMS 2.0 compatible theme (providing `--background`,
  `--foreground`, `--border`, and `--radius` CSS custom properties)

## Installation

1. Install as you would normally install a contributed Drupal module.
   See the [Installing Drupal Modules](https://drupal.org)
   guide for further information.
2. Enable the **Canvas Mega Menu** module.

## Configuration

1. Open the Drupal Canvas editor on a page or global page region.
2. Add the **Canvas Mega Menu & Contextual Navigation** block from the
   component library.
3. Configure the target menu, breadcrumbs design style (`Standard pills`,
   `Chevron arrows`, or `Segmented bar`), border visibility, and mobile menu
   settings in the block configuration panel.
