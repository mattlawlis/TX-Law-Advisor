/* TX Law Advisor — theme JS (no dependencies) */

(() => {
  const header = document.querySelector('[data-tx-header]');
  const toggle = document.querySelector('[data-tx-nav-toggle]');
  const nav = document.getElementById('tx-primary-nav');

  // Mobile nav toggle
  if (toggle && header && nav) {
    toggle.addEventListener('click', () => {
      const isOpen = header.classList.toggle('is-nav-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });

    // Close on outside click + escape
    document.addEventListener('click', (event) => {
      if (!header.classList.contains('is-nav-open')) return;
      if (header.contains(event.target)) return;
      header.classList.remove('is-nav-open');
      toggle.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && header.classList.contains('is-nav-open')) {
        header.classList.remove('is-nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  // Compact header on scroll
  if (header) {
    let lastY = window.scrollY;
    const onScroll = () => {
      const y = window.scrollY;
      header.classList.toggle('is-scrolled', y > 12);
      lastY = y;
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Hero video — guarantee mobile autoplay. iOS/Android Chrome will only
  // autoplay if the video is muted + playsinline AND already loaded; some
  // browsers also block the initial `autoplay` attribute when the document
  // is restored from BFCache. We re-trigger play() once the metadata has
  // loaded and again on visibility change so the loop never stays paused.
  document.querySelectorAll('video.tx-hero__video').forEach((video) => {
    video.muted = true;
    video.defaultMuted = true;
    video.setAttribute('muted', '');
    video.playsInline = true;

    const tryPlay = () => {
      const p = video.play();
      if (p && typeof p.catch === 'function') {
        p.catch(() => {
          // Final retry on the first user interaction (covers strict autoplay policies).
          const onceKick = () => {
            video.play().catch(() => {});
            window.removeEventListener('touchstart', onceKick);
            window.removeEventListener('click', onceKick);
            window.removeEventListener('scroll', onceKick);
          };
          window.addEventListener('touchstart', onceKick, { once: true, passive: true });
          window.addEventListener('click', onceKick, { once: true });
          window.addEventListener('scroll', onceKick, { once: true, passive: true });
        });
      }
    };

    if (video.readyState >= 2) {
      tryPlay();
    } else {
      video.addEventListener('loadeddata', tryPlay, { once: true });
      video.addEventListener('canplay', tryPlay, { once: true });
    }

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden && video.paused) tryPlay();
    });
  });

  // Mega-menu open/close (Legal Topics & Q&A, Legal Insights).
  //
  // Two trigger shapes are supported:
  //  - Standalone `<button class="tx-megamenu__trigger">` (rendered when the
  //    user hasn't added a matching item to their Primary menu).
  //  - First `<a>` of a primary-menu `<li class="tx-megamenu">` (when we've
  //    attached a panel to the user's existing menu item via filters).
  //
  // Desktop hover: open on mouseenter with a small intent-delay before closing
  //                so the cursor can travel trigger → panel without losing
  //                hover. Click on an anchor trigger NAVIGATES (default link).
  // Touch / no-hover: click toggles the panel; default link nav prevented so
  //                   the user can browse sub-items before going to the page.
  // Keyboard: Escape closes; trigger click toggles when no hover support.
  const HOVER_CLOSE_DELAY = 180;
  const hoverCapable = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  // Mega-menus are desktop only. On the mobile hamburger drawer the panel is
  // hidden via CSS, the chevron is hidden, and anchor triggers degrade to
  // plain navigation links. We detect "mobile drawer mode" the same way the
  // CSS does — at the 960px breakpoint — and bail out before binding any
  // hover/click handlers so the anchor's default href takes over.
  const mobileDrawer = window.matchMedia('(max-width: 960px)');
  const inMobileDrawer = () => mobileDrawer.matches;

  document.querySelectorAll('.tx-megamenu').forEach((menu) => {
    const trigger = menu.querySelector(':scope > .tx-megamenu__trigger')
      || menu.querySelector(':scope > a');
    const panel = menu.querySelector(':scope > .tx-megamenu__panel');
    if (!trigger || !panel) return;

    if (inMobileDrawer()) {
      // Hard reset any open state from a prior desktop session in case the
      // user resized the window down. The CSS already hides the panel; we
      // also strip aria-expanded so screen readers don't announce a stale
      // "expanded" trigger.
      panel.classList.remove('is-open');
      menu.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      return;
    }

    let closeTimer = null;
    const cancelClose = () => {
      if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
      }
    };

    const close = () => {
      cancelClose();
      panel.classList.remove('is-open');
      menu.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    };
    const open = () => {
      cancelClose();
      document.querySelectorAll('.tx-megamenu.is-open, .tx-megamenu__panel.is-open').forEach((node) => {
        const otherMenu = node.classList.contains('tx-megamenu') ? node : node.parentElement;
        if (otherMenu === menu) return;
        if (otherMenu) otherMenu.classList.remove('is-open');
        const otherPanel = otherMenu && otherMenu.querySelector(':scope > .tx-megamenu__panel');
        if (otherPanel) otherPanel.classList.remove('is-open');
        const otherTrigger = otherMenu && (
          otherMenu.querySelector(':scope > .tx-megamenu__trigger')
          || otherMenu.querySelector(':scope > a')
        );
        if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
      });
      panel.classList.add('is-open');
      menu.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
    };
    const scheduleClose = () => {
      cancelClose();
      closeTimer = setTimeout(close, HOVER_CLOSE_DELAY);
    };

    if (hoverCapable) {
      menu.addEventListener('mouseenter', open);
      menu.addEventListener('mouseleave', scheduleClose);
      panel.addEventListener('mouseenter', cancelClose);
      panel.addEventListener('mouseleave', scheduleClose);
    }

    const isAnchorTrigger = trigger.tagName === 'A';

    trigger.addEventListener('click', (event) => {
      // On hover-capable devices, anchor triggers should navigate normally —
      // the panel is reachable by hovering. Buttons always toggle.
      if (isAnchorTrigger && hoverCapable) {
        return;
      }
      event.preventDefault();
      if (panel.classList.contains('is-open')) close();
      else open();
    });

    // Mirror open state via aria-expanded so screen readers track it.
    trigger.setAttribute('aria-haspopup', 'true');
    trigger.setAttribute('aria-expanded', 'false');

    document.addEventListener('click', (event) => {
      if (!panel.classList.contains('is-open')) return;
      if (menu.contains(event.target)) return;
      close();
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && panel.classList.contains('is-open')) {
        close();
        trigger.focus();
      }
    });
  });

  // Smooth in-page anchor scrolling honoring the sticky header height
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="#"]');
    if (!link) return;
    const id = link.getAttribute('href');
    if (!id || id === '#' || id.length < 2) return;

    const target = document.querySelector(id);
    if (!target) return;

    event.preventDefault();
    const headerH = header ? header.offsetHeight : 0;
    const top = target.getBoundingClientRect().top + window.scrollY - headerH - 12;
    window.scrollTo({ top, behavior: 'smooth' });
    target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
  });
})();
