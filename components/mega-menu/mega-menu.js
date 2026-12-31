((Drupal, once) => {
  const activeInstances = new Set();
  let globalListenersBound = false;

  const ensureGlobalListeners = () => {
    if (globalListenersBound) {
      return;
    }
    globalListenersBound = true;

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        activeInstances.forEach((instance) => {
          if (!instance.drawer.hidden) {
            instance.closeDrawer();
          }
        });
      }
    });

    document.addEventListener('click', (e) => {
      activeInstances.forEach((instance) => {
        instance.handleOutsideClick(e.target);
      });
    });
  };

  Drupal.behaviors.canvasMegaMenu = {
    attach(context) {
      once('canvas-mega-menu', '[data-cmm-root]', context).forEach((root) => {
        // 1. Desktop Mega-Menu / Classic Dropdown drawer (hover + keyboard).
        const drawer = root.querySelector('[data-cmm-drawer]');
        const panels = Array.from(root.querySelectorAll('[data-cmm-panel]'));
        const closeBtn = root.querySelectorAll('[data-cmm-close]');

        if (drawer && panels.length) {
          const isDropdown = drawer.dataset.cmmMenuStyle === 'dropdown';
          const desktopMQ = window.matchMedia('(min-width: 768px)');

          // Index panels by plugin ID first, with URL fallback for custom theme templates.
          const panelById = new Map();
          const panelMap = new Map();
          panels.forEach((panel) => {
            if (panel.dataset.cmmPanelId) {
              panelById.set(panel.dataset.cmmPanelId, panel);
            }
            panelMap.set(panel.dataset.cmmPanel, panel);
          });

          let activeTrigger = null;
          let closeTimer = null;

          const cancelClose = () => {
            if (closeTimer) {
              clearTimeout(closeTimer);
              closeTimer = null;
            }
          };

          const closeDrawer = () => {
            cancelClose();
            drawer.hidden = true;
            panels.forEach((p) => {
              p.hidden = true;
            });
            if (activeTrigger) {
              activeTrigger.setAttribute('aria-expanded', 'false');
              activeTrigger = null;
            }
          };

          const scheduleClose = () => {
            cancelClose();
            closeTimer = setTimeout(closeDrawer, 200);
          };

          const positionDropdown = (trigger) => {
            if (!isDropdown || !trigger) {
              return;
            }
            const viewportWidth = document.documentElement.clientWidth;
            const rootRect = root.getBoundingClientRect();
            const triggerRect = trigger.getBoundingClientRect();
            const drawerWidth = drawer.offsetWidth || 260;

            const minLeft = 16 - rootRect.left;
            const maxLeft = viewportWidth - drawerWidth - 16 - rootRect.left;
            const desiredLeft = triggerRect.left - rootRect.left;
            const left = Math.max(minLeft, Math.min(desiredLeft, maxLeft));

            const drawerLeftEdge = rootRect.left + left;
            const drawerRightEdge = drawerLeftEdge + drawerWidth;
            const rightSpace = viewportWidth - drawerRightEdge;
            const leftSpace = drawerLeftEdge;
            drawer.classList.toggle(
              'cmm-drawer--flip-sub',
              rightSpace < 310 && leftSpace > rightSpace,
            );

            // Anchor directly beneath the hovered header link (bridging the breadcrumbs bar).
            const top = triggerRect.bottom - rootRect.top + 6;

            drawer.style.left = `${left}px`;
            drawer.style.top = `${top}px`;
          };

          const openPanel = (key, trigger, itemId = '') => {
            cancelClose();
            const targetPanel =
              (itemId && panelById.get(itemId)) || panelMap.get(key);
            if (!targetPanel) {
              return false;
            }

            panels.forEach((p) => {
              p.hidden = true;
            });
            if (activeTrigger && activeTrigger !== trigger) {
              activeTrigger.setAttribute('aria-expanded', 'false');
            }

            targetPanel.hidden = false;
            drawer.hidden = false;
            positionDropdown(trigger);
            trigger.setAttribute('aria-expanded', 'true');
            activeTrigger = trigger;
            return true;
          };

          // Bind only top-level links of this menu inside <header>.
          const targetMenu =
            root.dataset.cmmMenu ||
            root.closest('[data-cmm-menu]')?.dataset.cmmMenu ||
            '';
          const scopedSelector = targetMenu
            ? `header [data-cmm-menu="${CSS.escape(targetMenu)}"] > .cmm-nav-item > .cmm-nav-row > a[href]`
            : 'header nav a[href]';
          let headerLinks = document.querySelectorAll(scopedSelector);
          if (!headerLinks.length && targetMenu) {
            headerLinks = document.querySelectorAll(
              `header nav[class*="${CSS.escape(targetMenu)}"] > ul > li > a[href], header [data-block-plugin-id="system_menu_block:${CSS.escape(targetMenu)}"] > ul > li > a[href]`,
            );
          }
          headerLinks.forEach((link) => {
            if (
              root.contains(link) ||
              link.closest(
                'footer, main, article, aside, .cmm-trail, .cmm-drawer',
              )
            ) {
              return;
            }
            const href = link.getAttribute('href');
            const itemId = link.dataset.cmmId || '';
            const hasPanel = itemId
              ? panelById.has(itemId)
              : panelMap.has(href);
            if (hasPanel) {
              link.setAttribute('aria-expanded', 'false');
              link.setAttribute('aria-haspopup', 'true');

              link.addEventListener('mouseenter', () => {
                if (desktopMQ.matches) {
                  openPanel(href, link, itemId);
                }
              });

              link.addEventListener('mouseleave', () => {
                if (desktopMQ.matches) {
                  scheduleClose();
                }
              });

              link.addEventListener('focus', () => {
                if (desktopMQ.matches) {
                  openPanel(href, link, itemId);
                }
              });
            }
          });

          // Keep drawer open while cursor is inside the drawer or crossing the breadcrumbs bar.
          drawer.addEventListener('mouseenter', cancelClose);
          drawer.addEventListener('mouseleave', () => {
            if (desktopMQ.matches) {
              scheduleClose();
            }
          });

          root.addEventListener('mouseenter', () => {
            if (desktopMQ.matches && !drawer.hidden) {
              cancelClose();
            }
          });
          root.addEventListener('mouseleave', () => {
            if (desktopMQ.matches && !drawer.hidden) {
              scheduleClose();
            }
          });

          closeBtn.forEach((btn) => btn.addEventListener('click', closeDrawer));

          ensureGlobalListeners();
          activeInstances.add({
            drawer,
            closeDrawer,
            handleOutsideClick(target) {
              if (
                !drawer.hidden &&
                !root.contains(target) &&
                (!activeTrigger || !activeTrigger.contains(target))
              ) {
                closeDrawer();
              }
            },
          });
        }
      });
    },
  };

  // 2. Mobile 3-level accordion toggles inside the native menu.
  Drupal.behaviors.canvasMegaMenuAccordion = {
    attach(context) {
      once('cmm-acc-toggle', '[data-cmm-acc-toggle]', context).forEach(
        (toggle) => {
          toggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const item = toggle.closest('.cmm-nav-item');
            const subList = item
              ? item.querySelector(':scope > .cmm-nav-list')
              : null;
            if (!subList) {
              return;
            }
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isExpanded));
            subList.hidden = isExpanded;
          });
        },
      );

      once('cmm-acc-row', '.cmm-nav-row', context).forEach((row) => {
        const toggle = row.querySelector('[data-cmm-acc-toggle]');
        if (!toggle) {
          return;
        }
        row.addEventListener('click', (e) => {
          if (
            e.target.closest('a') ||
            e.target.closest('[data-cmm-acc-toggle]')
          ) {
            return;
          }
          toggle.click();
        });
      });
    },
  };
})(Drupal, once);
