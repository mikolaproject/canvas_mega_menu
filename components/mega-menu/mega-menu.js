((Drupal, once) => {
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

          // Index panels by their root item URL.
          const panelMap = new Map();
          panels.forEach((panel) => {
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
            const rootRect = root.getBoundingClientRect();
            const triggerRect = trigger.getBoundingClientRect();
            const drawerWidth = drawer.offsetWidth || 260;

            let left = triggerRect.left - rootRect.left;
            // Prevent overflowing the right viewport edge.
            if (triggerRect.left + drawerWidth > window.innerWidth - 16) {
              left = Math.max(
                16 - rootRect.left,
                window.innerWidth - drawerWidth - 16 - rootRect.left,
              );
            }

            // Anchor directly beneath the hovered header link (bridging the breadcrumbs bar).
            const top = triggerRect.bottom - rootRect.top + 6;

            drawer.style.left = `${Math.max(0, left)}px`;
            drawer.style.top = `${top}px`;
          };

          const openPanel = (url, trigger) => {
            cancelClose();
            const targetPanel = panelMap.get(url);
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

          // Bind header navigation links that have matching panels.
          const headerLinks = document.querySelectorAll(
            'header a[href], nav a[href]',
          );
          headerLinks.forEach((link) => {
            if (root.contains(link)) {
              return;
            }
            const href = link.getAttribute('href');
            if (panelMap.has(href)) {
              link.setAttribute('aria-expanded', 'false');
              link.setAttribute('aria-haspopup', 'true');

              link.addEventListener('mouseenter', () => {
                if (desktopMQ.matches) {
                  openPanel(href, link);
                }
              });

              link.addEventListener('mouseleave', () => {
                if (desktopMQ.matches) {
                  scheduleClose();
                }
              });

              link.addEventListener('focus', () => {
                if (desktopMQ.matches) {
                  openPanel(href, link);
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

          document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !drawer.hidden) {
              closeDrawer();
            }
          });

          document.addEventListener('click', (e) => {
            if (
              !drawer.hidden &&
              !root.contains(e.target) &&
              (!activeTrigger || !activeTrigger.contains(e.target))
            ) {
              closeDrawer();
            }
          });
        }

        // 2. Mobile accordion drawer (bound to native header hamburger button).
        const mobileDrawer = root.querySelector('[data-cmm-mobile]');
        const mobileCloseBtn = root.querySelector('[data-cmm-mobile-close]');
        const themeHamburger = document.querySelector(
          '.navbar--hamburger, [data-drupal-selector="mobile-menu-toggle"], header button[aria-controls*="nav"], header button[aria-controls*="menu"], .mobile-nav-toggle, .menu-toggle',
        );

        if (mobileDrawer) {
          let lastTrigger = themeHamburger;

          const openMobile = (trigger) => {
            if (trigger) {
              lastTrigger = trigger;
              trigger.setAttribute('aria-expanded', 'true');
            }
            document.documentElement.style.setProperty(
              '--navbar-scroll-top',
              `${window.scrollY}px`,
            );
            mobileDrawer.hidden = false;
            mobileDrawer.setAttribute('aria-hidden', 'false');
            document.documentElement.classList.add('navbar-modal-open');
          };

          const closeMobile = () => {
            mobileDrawer.hidden = true;
            mobileDrawer.setAttribute('aria-hidden', 'true');
            document.documentElement.classList.remove('navbar-modal-open');
            if (lastTrigger) {
              lastTrigger.setAttribute('aria-expanded', 'false');
              lastTrigger.focus();
            }
          };

          if (themeHamburger) {
            themeHamburger.addEventListener(
              'click',
              (e) => {
                e.preventDefault();
                e.stopImmediatePropagation();
                if (mobileDrawer.hidden) {
                  openMobile(themeHamburger);
                } else {
                  closeMobile();
                }
              },
              true,
            );
          }

          if (mobileCloseBtn) {
            mobileCloseBtn.addEventListener('click', closeMobile);
          }

          mobileDrawer.querySelectorAll('.cmm-acc__row').forEach((row) => {
            const toggle = row.querySelector('[data-cmm-acc-toggle]');
            if (!toggle) {
              return;
            }

            row.addEventListener('click', (e) => {
              // If user tapped directly on the text link, allow normal navigation.
              if (e.target.closest('a')) {
                return;
              }

              const expanded = toggle.getAttribute('aria-expanded') === 'true';
              const submenu = row.nextElementSibling;

              toggle.setAttribute('aria-expanded', String(!expanded));
              if (submenu) {
                submenu.hidden = expanded;
              }
            });
          });

          document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !mobileDrawer.hidden) {
              closeMobile();
            }
          });
        }
      });
    },
  };
})(Drupal, once);
