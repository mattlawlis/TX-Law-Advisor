(() => {
  const config = window.txlaConfig || {};

  // ---------------------------------------------------------------------------
  // Cloudflare Turnstile — lazily render a widget into a host element and
  // resolve with the response token when the user completes the challenge.
  // The Turnstile script is enqueued by PHP only when the feature is enabled.
  // We poll briefly for window.turnstile in case our bundle runs first.
  // ---------------------------------------------------------------------------
  const ensureTurnstile = (timeoutMs = 8000) => {
    if (!config.turnstileEnabled || !config.turnstileSiteKey) {
      return Promise.resolve(null);
    }
    if (window.turnstile && typeof window.turnstile.render === 'function') {
      return Promise.resolve(window.turnstile);
    }
    return new Promise((resolve) => {
      const start = Date.now();
      const tick = () => {
        if (window.turnstile && typeof window.turnstile.render === 'function') {
          resolve(window.turnstile);
          return;
        }
        if (Date.now() - start > timeoutMs) {
          resolve(null);
          return;
        }
        setTimeout(tick, 120);
      };
      tick();
    });
  };

  /**
   * Renders a Turnstile widget into the given form (creating its host node if
   * needed) and exposes a `getToken()` async helper on the returned object.
   * Returns null when Turnstile is disabled, so call sites can no-op cleanly.
   */
  const attachTurnstile = async (form) => {
    const turnstile = await ensureTurnstile();
    if (!turnstile) return null;

    let host = form.querySelector('[data-txla-turnstile]');
    if (!host) {
      host = document.createElement('div');
      host.className = 'txla-turnstile';
      host.setAttribute('data-txla-turnstile', '');
      // Render the widget INSIDE the form so it can't escape into a sibling
      // grid/flex column. Anchor it just above the submit actions/button when
      // we can find one; otherwise append to the end of the form.
      const anchor = form.querySelector('.txla-auth-actions')
        || form.querySelector('button[type="submit"]')
        || form.querySelector('[type="submit"]');
      if (anchor && anchor.parentNode && form.contains(anchor)) {
        anchor.parentNode.insertBefore(host, anchor);
      } else {
        form.appendChild(host);
      }
    }

    let lastToken = '';
    let widgetId = null;
    try {
      widgetId = turnstile.render(host, {
        sitekey: config.turnstileSiteKey,
        theme: 'light',
        callback: (token) => {
          lastToken = String(token || '');
        },
        'error-callback': () => { lastToken = ''; },
        'expired-callback': () => { lastToken = ''; },
      });
    } catch (e) {
      // Already rendered or invalid container — ignore.
    }

    return {
      getToken: () => lastToken,
      reset: () => {
        try { turnstile.reset(widgetId); } catch (e) {}
        lastToken = '';
      },
    };
  };

  // ---------------------------------------------------------------------------
  // Google Maps loader — lazy, single-flight, uses the bootstrap pattern so
  // we only fetch the JS API the first time a map renders on the page.
  // ---------------------------------------------------------------------------
  let gmapsLoadPromise = null;
  const ensureGoogleMaps = () => {
    if (window.google && window.google.maps && window.google.maps.Map) {
      return Promise.resolve(window.google);
    }
    if (gmapsLoadPromise) return gmapsLoadPromise;
    if (!config.gmapsApiKey) {
      gmapsLoadPromise = Promise.reject(new Error('Google Maps API key is missing.'));
      return gmapsLoadPromise;
    }
    gmapsLoadPromise = new Promise((resolve, reject) => {
      const cb = `__txlaGmapsReady_${Date.now()}_${Math.floor(Math.random() * 1e6)}`;
      window[cb] = () => {
        delete window[cb];
        resolve(window.google);
      };
      const script = document.createElement('script');
      const params = new URLSearchParams({
        key: config.gmapsApiKey,
        v: 'weekly',
        callback: cb,
      });
      script.src = `https://maps.googleapis.com/maps/api/js?${params.toString()}`;
      script.async = true;
      script.defer = true;
      script.onerror = () => {
        delete window[cb];
        reject(new Error('Failed to load Google Maps.'));
      };
      document.head.appendChild(script);
    });
    return gmapsLoadPromise;
  };

  // Brand map-pin PNG with a numeric label overlaid. Uses the same uniform
  // 40×50 footprint as individual attorney pins so cluster pins blend with
  // the rest of the map. The number label scales slightly for triple-digit
  // counts so it still fits inside the pin.
  const TXLA_PIN_W = 40;
  const TXLA_PIN_H = 50;

  const buildClusterIcon = (count) => {
    const url = config.gmapsClusterIconUrl || '';
    if (!url || !window.google || !window.google.maps) return null;
    return {
      icon: {
        url,
        scaledSize: new window.google.maps.Size(TXLA_PIN_W, TXLA_PIN_H),
        anchor: new window.google.maps.Point(TXLA_PIN_W / 2, TXLA_PIN_H),
        labelOrigin: new window.google.maps.Point(TXLA_PIN_W / 2, TXLA_PIN_H * 0.38),
      },
      labelSize: count >= 100 ? '11px' : '12px',
    };
  };

  const api = async (path, options = {}) => {
    const response = await fetch(`${config.restBase}${path}`, {
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': config.nonce,
        ...(options.headers || {}),
      },
      ...options,
    });

    let data = {};
    try {
      data = await response.json();
    } catch (e) {
      data = {};
    }

    if (!response.ok) {
      const err = new Error(data.message || 'Request failed.');
      err.code = data.code || '';
      err.data = data.data || {};
      err.status = response.status;
      throw err;
    }

    return data;
  };

  const setMessage = (node, text, state = '') => {
    if (!node) return;
    node.classList.remove('is-error', 'is-success');
    if (state === 'error') node.classList.add('is-error');
    if (state === 'success') node.classList.add('is-success');
    node.textContent = text;
  };

  const escapeHtml = (value) =>
    String(value ?? '').replace(/[&<>"']/g, (char) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[char]));

  const renderStars = (value = 0) => {
    const rating = Math.max(0, Math.min(5, Number(value) || 0));
    const full = Math.floor(rating);
    const half = rating - full >= 0.25 && rating - full < 0.75 ? 1 : 0;
    const filledExtra = rating - full >= 0.75 ? 1 : 0;
    const totalFull = full + filledExtra;
    const empty = 5 - totalFull - half;

    return `<span class="txla-stars" aria-label="${rating.toFixed(1)} out of 5 stars">${
      '★'.repeat(totalFull)
    }${half ? '☆' : ''}${'☆'.repeat(empty)}</span>`;
  };

  const formatRating = (rating = {}) => {
    const stars = Number(rating.sort_rating || 0);
    const count = Number(rating.sort_reviews || 0);
    return `${renderStars(stars)} <span class="txla-rating-meta">${stars.toFixed(1)} · ${count} ${
      count === 1 ? 'review' : 'reviews'
    }</span>`;
  };

  const attorneyCardMarkup = (item) => {
    const badges = [];
    if (item.is_pro) badges.push('<span class="txla-badge txla-badge--pro">Pro</span>');
    else if (item.featured) badges.push('<span class="txla-badge">Featured</span>');
    if (item.is_verified) badges.push('<span class="txla-badge txla-badge--verified">Verified</span>');
    if (item.is_board_certified) badges.push('<span class="txla-badge txla-badge--board" title="Texas Board of Legal Specialization">Board Certified</span>');

    const flagChips = [];
    const flags = item.flags || {};
    if (flags.free_consultation) flagChips.push('Free Consultation');
    if (flags.spanish) flagChips.push('Habla Español');
    if (flags.online_booking) flagChips.push('Online Booking');

    const thumb = item.listing_photo_url || item.logo_url;
    const practice = Array.isArray(item.practice_areas) ? item.practice_areas.filter(Boolean) : [];

    return `
    <article class="txla-card${item.is_pro ? ' is-pro' : ''}">
      ${badges.length ? `<div class="txla-card__badges">${badges.join('')}</div>` : ''}
      <div class="txla-card-head">
        ${
          thumb
            ? `<img class="txla-card-logo" src="${escapeHtml(thumb)}" alt="" loading="lazy">`
            : '<div class="txla-card-logo" aria-hidden="true"></div>'
        }
        <div>
          <h4><a href="${escapeHtml(item.permalink)}">${escapeHtml(item.name)}</a></h4>
          <p>${escapeHtml([item.city, item.state].filter(Boolean).join(', '))}</p>
        </div>
      </div>
      ${practice.length ? `<ul class="txla-card__practice">${practice.slice(0, 4).map((p) => `<li class="txla-card__practice-chip">${escapeHtml(p)}</li>`).join('')}</ul>` : ''}
      ${flagChips.length ? `<ul class="txla-card__flags">${flagChips.slice(0, 3).map((c) => `<li class="txla-card__flag-chip">${escapeHtml(c)}</li>`).join('')}</ul>` : ''}
      ${
        item.phone
          ? `<p><a href="tel:${escapeHtml(String(item.phone).replace(/\D+/g, ''))}">${escapeHtml(item.phone)}</a></p>`
          : ''
      }
      <a class="txla-button" href="${escapeHtml(item.permalink)}">View Profile</a>
    </article>
  `;
  };

  const popupMarkup = (pin) => {
    const practice = Array.isArray(pin.practice_areas) ? pin.practice_areas.filter(Boolean) : [];
    const badges = [];
    if (pin.is_pro) badges.push('<span class="txla-popup-badge txla-popup-badge--pro">Pro</span>');
    else if (pin.featured) badges.push('<span class="txla-popup-badge">Featured</span>');
    if (pin.is_verified) badges.push('<span class="txla-popup-badge txla-popup-badge--verified">Verified</span>');
    if (pin.is_board_certified) badges.push('<span class="txla-popup-badge txla-popup-badge--board" title="Texas Board of Legal Specialization">Board Certified</span>');

    const pimg = pin.listing_photo_url || pin.logo_url;

    return `
    <div class="txla-popup-card">
      ${badges.length ? `<div class="txla-popup-card__badges">${badges.join('')}</div>` : ''}
      ${pimg ? `<img src="${escapeHtml(pimg)}" alt="" loading="lazy">` : ''}
      <h4>${escapeHtml(pin.name)}</h4>
      <p>${escapeHtml([pin.city, pin.state].filter(Boolean).join(', '))}</p>
      ${practice.length ? `<p class="txla-popup-practice">${practice.map(escapeHtml).join(' · ')}</p>` : ''}
      ${pin.phone ? `<p>${escapeHtml(pin.phone)}</p>` : ''}
      <p>${formatRating(pin.rating)}</p>
      <a class="txla-button" href="${escapeHtml(pin.permalink)}">View Profile</a>
    </div>
  `;
  };

  const toDataUrl = (file) =>
    new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });

  const debounce = (fn, wait = 300) => {
    let t;
    return (...args) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...args), wait);
    };
  };

  /**
   * Build a compact page list for pagination controls.
   * Always includes first/last page plus a window around the current page.
   * Gaps are represented by the string '…'.
   */
  const buildPaginationRange = (current, total, windowSize = 2) => {
    if (total <= 1) {
      return [];
    }

    const pages = new Set([1, total]);
    for (let i = current - windowSize; i <= current + windowSize; i += 1) {
      if (i >= 1 && i <= total) {
        pages.add(i);
      }
    }

    const sorted = [...pages].sort((a, b) => a - b);
    const result = [];
    sorted.forEach((pageNum, index) => {
      if (index > 0 && pageNum - sorted[index - 1] > 1) {
        result.push('…');
      }
      result.push(pageNum);
    });
    return result;
  };

  const initDirectory = async (shell) => {
    const mapNode = shell.querySelector('.txla-map') || shell.querySelector('#txla-map');
    const listNode = shell.querySelector('.txla-list-results');
    const metaNode = shell.querySelector('.txla-list-meta');
    const paginationNode = shell.querySelector('.txla-list-pagination');
    const searchNode = shell.querySelector('.txla-search-input');
    const practiceArea = shell.dataset.practiceArea || '';

    if (!mapNode) {
      return;
    }

    let google;
    try {
      google = await ensureGoogleMaps();
    } catch (e) {
      console.error('TXLA:', e);
      return;
    }

    const map = new google.maps.Map(mapNode, {
      center: { lat: 31.3, lng: -99.3 },
      zoom: 6,
      gestureHandling: 'cooperative',
      disableDefaultUI: false,
      streetViewControl: false,
      mapTypeControl: false,
      fullscreenControl: false,
      styles: Array.isArray(config.gmapsStyles) ? config.gmapsStyles : [],
    });

    let infoWindow = null;

    // Cache marker icon instances per pin URL so we don't recreate them per
    // marker. Every pin — featured or not — uses the same uniform footprint so
    // the map reads as a single visual layer instead of mixed sizes.
    const iconCache = new Map();
    const iconFor = (pin) => {
      if (!pin.pin_url) return null;
      const key = pin.pin_url;
      if (iconCache.has(key)) return iconCache.get(key);
      const icon = {
        url: pin.pin_url,
        scaledSize: new google.maps.Size(TXLA_PIN_W, TXLA_PIN_H),
        anchor: new google.maps.Point(TXLA_PIN_W / 2, TXLA_PIN_H),
      };
      iconCache.set(key, icon);
      return icon;
    };

    let clusterer = null;
    let activeMarkers = [];
    const clearMarkers = () => {
      if (clusterer) {
        clusterer.clearMarkers();
      }
      activeMarkers.forEach((m) => m.setMap(null));
      activeMarkers = [];
    };

    let page = 1;
    let search = '';
    const facetState = {
      pro_only: false,
      featured_only: false,
      board_certified: false,
      free_consultation: false,
      spanish: false,
      online_booking: false,
      live_chat: false,
      verified_google: false,
    };

    // Hydrate facet state + search query from the current URL on first load so that
    // a directory link with `?pro_only=1&flag_spanish=1&q=austin` is fully shareable.
    const hydrateFromUrl = () => {
      try {
        const sp = new URLSearchParams(window.location.search);
        const q = sp.get('q');
        if (q) {
          search = q.trim();
          if (searchNode) searchNode.value = search;
        }
        ['pro_only', 'featured_only', 'board_certified'].forEach((key) => {
          if (sp.get(key) === '1') facetState[key] = true;
        });
        ['free_consultation', 'spanish', 'online_booking', 'live_chat', 'verified_google'].forEach((slug) => {
          if (sp.get(`flag_${slug}`) === '1') facetState[slug] = true;
        });
        const paged = parseInt(sp.get('page') || '1', 10);
        if (Number.isFinite(paged) && paged > 0) page = paged;
      } catch (e) {
        // URL parsing failed (very old browser) — ignore.
      }
    };

    hydrateFromUrl();

    const buildFilterParams = (params) => {
      if (practiceArea) params.set('practice_area', practiceArea);
      if (search) params.set('search', search);
      // Tier-level facets: top-level params.
      if (facetState.pro_only) params.set('pro_only', '1');
      if (facetState.featured_only) params.set('featured_only', '1');
      if (facetState.board_certified) params.set('board_certified', '1');
      // Imported flag facets are namespaced flag_*.
      ['free_consultation', 'spanish', 'online_booking', 'live_chat', 'verified_google'].forEach((slug) => {
        if (facetState[slug]) params.set(`flag_${slug}`, '1');
      });
      return params;
    };

    // Mirror the active filter state into the browser URL so directory permalinks
    // are shareable and back/forward navigation works as expected. We intentionally
    // use replaceState (no history pollution) and only include `q` for the search
    // (which is what humans expect in a URL bar).
    const syncUrl = () => {
      const sp = new URLSearchParams();
      if (search) sp.set('q', search);
      if (facetState.pro_only) sp.set('pro_only', '1');
      if (facetState.featured_only) sp.set('featured_only', '1');
      if (facetState.board_certified) sp.set('board_certified', '1');
      ['free_consultation', 'spanish', 'online_booking', 'live_chat', 'verified_google'].forEach((slug) => {
        if (facetState[slug]) sp.set(`flag_${slug}`, '1');
      });
      if (page > 1) sp.set('page', String(page));

      const qs = sp.toString();
      const next = window.location.pathname + (qs ? `?${qs}` : '') + window.location.hash;
      try {
        window.history.replaceState(null, '', next);
      } catch (e) {
        // replaceState can throw in sandboxed iframes; not fatal.
      }
    };

    const loadPins = async () => {
      const params = buildFilterParams(new URLSearchParams());

      try {
        const pins = await api(`pins?${params.toString()}`);
        clearMarkers();

        const validPins = pins.filter((pin) => pin.latitude && pin.longitude);

        validPins.forEach((pin) => {
          const icon = iconFor(pin);
          const marker = new google.maps.Marker({
            position: { lat: Number(pin.latitude), lng: Number(pin.longitude) },
            icon: icon || undefined,
            optimized: true,
          });
          marker.addListener('click', () => {
            if (infoWindow) infoWindow.close();
            infoWindow = new google.maps.InfoWindow({
              content: popupMarkup(pin),
            });
            infoWindow.open({ map, anchor: marker });
          });
          activeMarkers.push(marker);
        });

        // Lazy-init the clusterer once per map.
        if (!clusterer && window.markerClusterer && window.markerClusterer.MarkerClusterer) {
          clusterer = new window.markerClusterer.MarkerClusterer({
            map,
            markers: [],
            renderer: {
              render: ({ count, position }) => {
                const cluster = buildClusterIcon(count);
                const marker = new google.maps.Marker({
                  position,
                  icon: cluster ? cluster.icon : undefined,
                  label: {
                    text: String(count),
                    color: '#ffffff',
                    fontSize: cluster ? cluster.labelSize : '13px',
                    fontWeight: '700',
                  },
                  zIndex: 1000 + count,
                });
                return marker;
              },
            },
          });
        }

        if (clusterer) {
          clusterer.addMarkers(activeMarkers);
        } else {
          activeMarkers.forEach((m) => m.setMap(map));
        }

        if (validPins.length) {
          const bounds = new google.maps.LatLngBounds();
          validPins.forEach((pin) => bounds.extend({ lat: Number(pin.latitude), lng: Number(pin.longitude) }));
          if (!bounds.isEmpty()) {
            map.fitBounds(bounds, 40);
            const listener = google.maps.event.addListenerOnce(map, 'bounds_changed', () => {
              if (map.getZoom() > 12) map.setZoom(12);
            });
            // Avoid a leaked listener if bounds_changed fires synchronously.
            void listener;
          }
        }
      } catch (error) {
        console.error('TXLA: failed to load map pins', error);
      }
    };

    const loadList = async () => {
      const params = buildFilterParams(new URLSearchParams({ page: String(page), per_page: '12' }));

      if (listNode) {
        listNode.setAttribute('aria-busy', 'true');
      }

      try {
        const data = await api(`list?${params.toString()}`);

        if (listNode) {
          listNode.innerHTML = data.items.length
            ? data.items.map(attorneyCardMarkup).join('')
            : '<p class="txla-muted">No attorneys matched your filters.</p>';
        }

        if (metaNode) {
          metaNode.textContent = `${data.total} ${data.total === 1 ? 'attorney' : 'attorneys'}`;
        }

        if (paginationNode) {
          paginationNode.innerHTML = '';
          if (data.pages > 1) {
            paginationNode.setAttribute('role', 'navigation');
            paginationNode.setAttribute('aria-label', 'Attorney directory pagination');

            const goToPage = async (targetPage) => {
              const nextPage = Math.max(1, Math.min(data.pages, targetPage));
              if (nextPage === page) {
                return;
              }
              page = nextPage;
              syncUrl();
              await loadList();
              shell.scrollIntoView({ behavior: 'smooth', block: 'start' });
            };

            const appendNavButton = (label, targetPage, options = {}) => {
              const { disabled = false, className = '', ariaLabel = label } = options;
              const button = document.createElement('button');
              button.type = 'button';
              button.className = `txla-page-button txla-page-nav ${className}`.trim();
              button.textContent = label;
              button.setAttribute('aria-label', ariaLabel);
              button.disabled = disabled;
              if (!disabled) {
                button.addEventListener('click', () => goToPage(targetPage));
              }
              paginationNode.appendChild(button);
            };

            appendNavButton('‹ Prev', data.page - 1, {
              disabled: data.page <= 1,
              ariaLabel: 'Go to previous page',
            });

            buildPaginationRange(data.page, data.pages).forEach((item) => {
              if (item === '…') {
                const ellipsis = document.createElement('span');
                ellipsis.className = 'txla-page-ellipsis';
                ellipsis.setAttribute('aria-hidden', 'true');
                ellipsis.textContent = '…';
                paginationNode.appendChild(ellipsis);
                return;
              }

              const button = document.createElement('button');
              button.type = 'button';
              button.className = `txla-page-button ${item === data.page ? 'is-active' : ''}`;
              button.textContent = String(item);
              button.setAttribute('aria-label', `Go to page ${item} of ${data.pages}`);
              if (item === data.page) {
                button.setAttribute('aria-current', 'page');
              }
              button.addEventListener('click', () => goToPage(item));
              paginationNode.appendChild(button);
            });

            appendNavButton('Next ›', data.page + 1, {
              disabled: data.page >= data.pages,
              ariaLabel: 'Go to next page',
            });

            const summary = document.createElement('span');
            summary.className = 'txla-page-summary';
            summary.textContent = `Page ${data.page} of ${data.pages.toLocaleString()}`;
            paginationNode.appendChild(summary);
          }
        }
      } catch (error) {
        if (listNode) {
          listNode.innerHTML = `<p class="txla-muted">${escapeHtml(error.message)}</p>`;
        }
      } finally {
        if (listNode) {
          listNode.removeAttribute('aria-busy');
        }
      }
    };

    const onSearchChange = debounce(async (value) => {
      search = value.trim();
      page = 1;
      syncUrl();
      await Promise.all([loadPins(), loadList()]);
    }, 350);

    searchNode?.addEventListener('input', (event) => onSearchChange(event.target.value));

    // Facet chip toggles: keep aria-pressed in sync, refresh both pins + list.
    const facetChips = shell.querySelectorAll('[data-txla-facet]');
    const clearButton = shell.querySelector('[data-txla-facet-clear]');
    const updateClearVisibility = () => {
      const anyOn = Object.values(facetState).some(Boolean);
      if (clearButton) {
        if (anyOn) clearButton.removeAttribute('hidden');
        else clearButton.setAttribute('hidden', '');
      }
    };

    // Reflect hydrated facet state on the chip UI so a deep-link arrives pre-toggled.
    facetChips.forEach((chip) => {
      const key = chip.dataset.txlaFacet;
      if (key && facetState[key]) {
        chip.classList.add('is-active');
        chip.setAttribute('aria-pressed', 'true');
      }
    });
    updateClearVisibility();

    facetChips.forEach((chip) => {
      chip.addEventListener('click', async () => {
        const key = chip.dataset.txlaFacet;
        if (!(key in facetState)) return;
        facetState[key] = !facetState[key];
        chip.classList.toggle('is-active', facetState[key]);
        chip.setAttribute('aria-pressed', facetState[key] ? 'true' : 'false');
        page = 1;
        updateClearVisibility();
        syncUrl();
        await Promise.all([loadPins(), loadList()]);
      });
    });

    clearButton?.addEventListener('click', async () => {
      Object.keys(facetState).forEach((key) => { facetState[key] = false; });
      facetChips.forEach((chip) => {
        chip.classList.remove('is-active');
        chip.setAttribute('aria-pressed', 'false');
      });
      page = 1;
      updateClearVisibility();
      syncUrl();
      await Promise.all([loadPins(), loadList()]);
    });

    await Promise.all([loadPins(), loadList()]);
  };

  const initClaimForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      if (!config.isLoggedIn) {
        window.location.href = config.loginUrl;
        return;
      }

      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const fileInput = form.querySelector('input[type="file"]');
      const files = fileInput ? [...fileInput.files] : [];

      if (!files.length) {
        setMessage(message, 'Please upload at least one credential.', 'error');
        return;
      }

      submit.disabled = true;
      setMessage(message, 'Submitting claim...');

      try {
        const credentials = await Promise.all(
          files.map(async (file) => ({
            filename: file.name,
            data: await toDataUrl(file),
          }))
        );

        await api('claim', {
          method: 'POST',
          body: JSON.stringify({
            attorney_id: Number(form.dataset.attorneyId),
            credentials,
          }),
        });

        setMessage(message, 'Claim submitted. An admin will review your credentials.', 'success');
        form.reset();
      } catch (error) {
        setMessage(message, error.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
  };

  const renderReply = (reply) => `
    <div class="txla-review-reply${reply.is_owner ? ' is-owner' : ''}">
      <div class="txla-review-reply__head">
        <strong>${escapeHtml(reply.author)}</strong>
        ${reply.is_owner ? '<span class="txla-review-reply__badge">Verified firm response</span>' : ''}
      </div>
      <div>${reply.content}</div>
      <p class="txla-review-date">${escapeHtml(reply.date)}</p>
    </div>
  `;

  const renderReportControl = (review, canReport) => {
    if (!canReport) return '';
    return `<button type="button" class="txla-review-report-btn" data-txla-report-review="${review.id}">Report</button>`;
  };

  const renderReplyControl = (review, canReply) => {
    if (!canReply) return '';
    return `<button type="button" class="txla-review-reply-btn" data-txla-reply-review="${review.id}">Respond as the firm</button>`;
  };

  const renderReview = (review, canReply, canReport) => `
    <article class="txla-review" data-review-id="${review.id}">
      <div class="txla-review-head">
        <div class="txla-review-head__left">
          <strong>${escapeHtml(review.author)}</strong>
          ${renderStars(review.star_rating)}
        </div>
        <div class="txla-review-head__actions">
          ${renderReplyControl(review, canReply)}
          ${renderReportControl(review, canReport)}
        </div>
      </div>
      <div>${review.content}</div>
      <p class="txla-review-date">${escapeHtml(review.date)}</p>
      ${
        Array.isArray(review.replies) && review.replies.length
          ? `<div class="txla-review-replies">${review.replies.map(renderReply).join('')}</div>`
          : ''
      }
      <div class="txla-review-reply-form-host"></div>
      <div class="txla-review-report-form-host"></div>
    </article>
  `;

  // Owner reply form rendered inline beneath a review when the firm clicks
  // "Respond as the firm". Eligibility (active subscription / featured) is
  // already enforced server-side; we just show the affordance when allowed.
  const buildReplyForm = (commentId) => {
    const wrap = document.createElement('form');
    wrap.className = 'txla-review-reply-form';
    wrap.dataset.commentId = String(commentId);
    wrap.innerHTML = `
      <label>
        Public response
        <textarea name="content" rows="3" minlength="5" required placeholder="Thanks for the feedback…"></textarea>
      </label>
      <div class="txla-form-message" role="status" aria-live="polite"></div>
      <div class="txla-review-reply-form__actions">
        <button class="txla-button" type="submit">Post Response</button>
        <button class="txla-button-secondary" type="button" data-txla-cancel-reply>Cancel</button>
      </div>
    `;
    return wrap;
  };

  const buildReportForm = (commentId) => {
    const reasons = config.reviewReportReasons || {};
    const optionMarkup = Object.entries(reasons)
      .map(([key, label]) => `<option value="${escapeHtml(key)}">${escapeHtml(label)}</option>`)
      .join('');
    const wrap = document.createElement('form');
    wrap.className = 'txla-review-report-form';
    wrap.dataset.commentId = String(commentId);
    const userBlock = config.isLoggedIn
      ? ''
      : `
        <div class="txla-grid-2">
          <label>Your name (optional)<input type="text" name="reporter_name" autocomplete="name" /></label>
          <label>Email (optional)<input type="email" name="reporter_email" autocomplete="email" /></label>
        </div>
      `;
    wrap.innerHTML = `
      <p class="txla-muted txla-review-report-form__intro">Reports stay private and are reviewed by our moderation team. Repeated abuse of the report system may result in suspended access.</p>
      <label>
        Reason
        <select name="reason" required><option value="" disabled selected>Choose a reason…</option>${optionMarkup}</select>
      </label>
      ${userBlock}
      <label>
        Additional details (optional)
        <textarea name="details" rows="3" maxlength="2000" placeholder="Any context that will help us moderate this review."></textarea>
      </label>
      <div class="txla-form-message" role="status" aria-live="polite"></div>
      <div class="txla-review-reply-form__actions">
        <button class="txla-button" type="submit">Submit Report</button>
        <button class="txla-button-secondary" type="button" data-txla-cancel-report>Cancel</button>
      </div>
    `;
    return wrap;
  };

  const loadReviews = async (attorneyId, node) => {
    if (!node) return;
    try {
      const data = await api(`reviews?attorney_id=${attorneyId}`);
      // Back-compat: pre-update endpoint returned a bare array.
      const items = Array.isArray(data) ? data : (data.items || []);
      const canReply = Boolean(
        config.enableReviewReplies && (Array.isArray(data) ? false : data.can_reply)
      );
      const canReport = Boolean(
        config.enableReviewReports && (Array.isArray(data) ? true : data.can_report)
      );

      node.innerHTML = items.length
        ? items.map((review) => renderReview(review, canReply, canReport)).join('')
        : '<p class="txla-muted">No site reviews yet. Be the first to share your experience.</p>';

      // Wire reply/report affordances to inline forms.
      node.querySelectorAll('[data-txla-reply-review]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const article = btn.closest('article.txla-review');
          if (!article) return;
          const host = article.querySelector('.txla-review-reply-form-host');
          if (!host) return;
          if (host.querySelector('.txla-review-reply-form')) return;
          const form = buildReplyForm(btn.dataset.txlaReplyReview);
          host.appendChild(form);
          form.querySelector('textarea')?.focus();
          form.querySelector('[data-txla-cancel-reply]')?.addEventListener('click', () => form.remove());
          form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.txla-form-message');
            submit.disabled = true;
            setMessage(message, 'Posting response…');
            try {
              const reply = await api(`reviews/${form.dataset.commentId}/reply`, {
                method: 'POST',
                body: JSON.stringify({
                  content: form.querySelector('textarea[name="content"]').value || '',
                }),
              });
              setMessage(message, 'Response published.', 'success');
              await loadReviews(attorneyId, node);
            } catch (error) {
              setMessage(message, error.message, 'error');
            } finally {
              submit.disabled = false;
            }
          });
        });
      });

      node.querySelectorAll('[data-txla-report-review]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const article = btn.closest('article.txla-review');
          if (!article) return;
          const host = article.querySelector('.txla-review-report-form-host');
          if (!host) return;
          if (host.querySelector('.txla-review-report-form')) return;
          const form = buildReportForm(btn.dataset.txlaReportReview);
          host.appendChild(form);
          form.querySelector('select')?.focus();
          form.querySelector('[data-txla-cancel-report]')?.addEventListener('click', () => form.remove());
          form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.txla-form-message');
            submit.disabled = true;
            setMessage(message, 'Sending report…');
            try {
              const fd = new FormData(form);
              await api(`reviews/${form.dataset.commentId}/report`, {
                method: 'POST',
                body: JSON.stringify({
                  reason: String(fd.get('reason') || ''),
                  details: String(fd.get('details') || ''),
                  reporter_name: String(fd.get('reporter_name') || ''),
                  reporter_email: String(fd.get('reporter_email') || ''),
                }),
              });
              form.innerHTML = '<p class="txla-muted txla-review-report-form__thanks">Thanks — our moderation team will review this report shortly.</p>';
            } catch (error) {
              setMessage(message, error.message, 'error');
              submit.disabled = false;
            }
          });
        });
      });
    } catch (error) {
      node.innerHTML = `<p class="txla-muted">${escapeHtml(error.message)}</p>`;
    }
  };

  const initReviewForm = (form) => {
    const reviewList = document.querySelector(`.txla-review-list[data-attorney-id="${form.dataset.attorneyId}"]`);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const formData = new FormData(form);
      const message = form.querySelector('.txla-form-message');
      const submit = form.querySelector('button[type="submit"]');

      const payload = {
        attorney_id: Number(form.dataset.attorneyId),
        rating: Number(formData.get('rating')),
        content: String(formData.get('content') || ''),
        name: String(formData.get('name') || ''),
        email: String(formData.get('email') || ''),
        website: String(formData.get('website') || ''),
        rendered_at: Number(formData.get('rendered_at') || 0),
      };

      submit.disabled = true;
      setMessage(message, 'Submitting review...');

      try {
        const response = await api('reviews', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
        setMessage(message, response.message || 'Review submitted.', 'success');
        form.reset();
        if (!response.pending) {
          await loadReviews(form.dataset.attorneyId, reviewList);
        }
      } catch (error) {
        setMessage(message, error.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
  };

  const currentBillingInterval = () => {
    const checked = document.querySelector('input[name="txla_billing_interval"]:checked');
    return checked && checked.value === 'annual' ? 'annual' : 'monthly';
  };

  const initBillingIntervalToggle = () => {
    // Live-update each tier card's price + savings hint when the user flips monthly/annual.
    const radios = document.querySelectorAll('input[name="txla_billing_interval"]');
    if (!radios.length) return;

    const refresh = () => {
      const interval = currentBillingInterval();
      document.querySelectorAll('.txla-tier-card__price').forEach((node) => {
        const monthly = Number(node.dataset.monthly || 0);
        const annual = Number(node.dataset.annual || 0);
        const cents = interval === 'annual' && annual > 0 ? annual : monthly;
        const strong = node.querySelector('strong');
        const span = node.querySelector('span');
        if (strong) strong.textContent = `$${(cents / 100).toFixed(2)}`;
        if (span) {
          span.textContent = interval === 'annual' ? ' / year' : ' / month';
        }
      });
      document.querySelectorAll('.txla-tier-card').forEach((card) => {
        card.classList.toggle('is-annual', interval === 'annual');
      });
    };

    radios.forEach((r) => r.addEventListener('change', refresh));
    refresh();
  };

  const initCheckoutButtons = () => {
    document.querySelectorAll('[data-txla-checkout]').forEach((button) => {
      button.addEventListener('click', async () => {
        if (!config.isLoggedIn) {
          window.location.href = config.loginUrl;
          return;
        }

        const messageNode = document.querySelector('.txla-purchase-message') || document.body;
        button.disabled = true;
        setMessage(messageNode, 'Opening secure checkout…');

        try {
          const payload = {
            attorney_id: Number(button.dataset.attorneyId),
            product_type: button.dataset.productType,
          };

          if (button.dataset.placement) {
            payload.placement = button.dataset.placement;
          }

          if (button.dataset.amountCents) {
            payload.amount_cents = Number(button.dataset.amountCents);
          }

          if (payload.product_type === 'subscription') {
            payload.tier = button.dataset.tier || 'standard';
            payload.interval = button.dataset.intervalSource === 'account'
              ? currentBillingInterval()
              : (button.dataset.interval || 'monthly');
          }

          const session = await api('checkout', {
            method: 'POST',
            body: JSON.stringify(payload),
          });

          if (session.url) {
            window.location.href = session.url;
          } else {
            setMessage(messageNode, 'Checkout session created but no redirect URL was returned.', 'error');
          }
        } catch (error) {
          setMessage(messageNode, error.message, 'error');
        } finally {
          button.disabled = false;
        }
      });
    });
  };

  const initProfileEditForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      if (typeof window.tinymce !== 'undefined') {
        window.tinymce.triggerSave();
      }

      const formData = new FormData(form);
      const message = form.querySelector('.txla-form-message');
      const submit = form.querySelector('button[type="submit"]');

      const practiceAreas = formData
        .getAll('practice_areas[]')
        .map((value) => Number(value))
        .filter(Boolean);

      submit.disabled = true;
      setMessage(message, 'Saving profile...');

      try {
        const body = new FormData();
        body.append('attorney_id', String(form.dataset.attorneyId || ''));
        body.append('editable_about', String(formData.get('editable_about') || ''));
        body.append('phone', String(formData.get('phone') || ''));
        body.append('site', String(formData.get('site') || ''));
        body.append('firm_name', String(formData.get('firm_name') || ''));
        body.append('texas_bar_profile_url', String(formData.get('texas_bar_profile_url') || ''));
        body.append('tbls_profile_url', String(formData.get('tbls_profile_url') || ''));
        practiceAreas.forEach((id) => {
          body.append('practice_areas[]', String(id));
        });
        const logoInput = form.querySelector('input[type="file"][name="logo"]');
        if (logoInput && logoInput.files && logoInput.files.length) {
          body.append('logo', logoInput.files[0]);
        }

        const response = await fetch(`${config.restBase}profile`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'X-WP-Nonce': config.nonce,
          },
          body,
        });

        let data = {};
        try {
          data = await response.json();
        } catch (e) {
          data = {};
        }

        if (!response.ok) {
          throw new Error(data.message || data.code || 'Request failed.');
        }

        setMessage(message, 'Profile updated.', 'success');
        window.setTimeout(() => {
          window.location.reload();
        }, 600);
      } catch (error) {
        setMessage(message, error.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
  };

  /**
   * Wraps a given fetch helper so the Turnstile token (when one exists) is sent
   * along with the body. We resolve the token at call time rather than at form
   * mount so expired tokens can be replaced without rebuilding the widget.
   */
  const withTurnstile = (turnstile, payload) => {
    if (!turnstile) return payload;
    return { ...payload, cf_turnstile_token: turnstile.getToken() };
  };

  const showVerificationPending = (form, email) => {
    const card = form.closest('.txla-auth-card') || form.parentNode;
    if (!card) return;
    const safeEmail = String(email || '');
    card.innerHTML = `
      <p class="txla-eyebrow">Check your email</p>
      <h2>Confirm your email to finish</h2>
      <p>We just sent a confirmation link to <strong>${escapeHtml(safeEmail)}</strong>. Click it to activate your account and sign in.</p>
      <p class="txla-muted">Didn't get it? Check your spam folder, or
        <a href="#" data-txla-resend-verification data-email="${escapeHtml(safeEmail)}">resend the verification email</a>.
      </p>
      <div class="txla-form-message" role="status" aria-live="polite"></div>
    `;
    card.querySelectorAll('[data-txla-resend-verification]').forEach((link) => {
      link.addEventListener('click', async (e) => {
        e.preventDefault();
        const msg = card.querySelector('.txla-form-message');
        setMessage(msg, 'Resending verification email…');
        try {
          const response = await api('resend-verification', {
            method: 'POST',
            body: JSON.stringify({ email: link.dataset.email || '' }),
          });
          setMessage(msg, response.message || 'Verification email sent.', 'success');
        } catch (error) {
          setMessage(msg, error.message, 'error');
        }
      });
    });
  };

  // Custom front-end password-reset form. Two modes: "request" (collect email
  // and trigger the reset link), and "set" (consume the key+login from the
  // URL and write a new password). Mode is set by the server-rendered
  // data-mode attribute so we don't have to sniff query strings here.
  const initResetPasswordForm = async (form) => {
    const mode = form.dataset.mode === 'set' ? 'set' : 'request';
    // Turnstile only on the request step — the "set" step is already gated
    // by a server-generated reset key, so an extra captcha there is just
    // friction.
    const turnstile = mode === 'request' ? await attachTurnstile(form) : null;

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const submit  = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const data    = new FormData(form);

      submit.disabled = true;

      try {
        if (mode === 'set') {
          const password = String(data.get('password') || '');
          const confirm  = String(data.get('password_confirm') || '');
          if (password.length < 8) {
            throw new Error('Choose a password that is at least 8 characters long.');
          }
          if (password !== confirm) {
            throw new Error('The two passwords do not match.');
          }
          setMessage(message, 'Updating your password…');

          const response = await api('password/reset', {
            method: 'POST',
            body: JSON.stringify({
              key:               String(data.get('key') || ''),
              login:             String(data.get('login') || ''),
              password,
              password_confirm:  confirm,
            }),
          });

          setMessage(message, response.message || 'Password updated.', 'success');
          if (response.redirect) {
            window.setTimeout(() => { window.location.href = response.redirect; }, 800);
          }
        } else {
          const email = String(data.get('email') || '').trim();
          if (!email) {
            throw new Error('Please enter your email address.');
          }
          setMessage(message, 'Sending reset link…');

          const response = await api('password/request', {
            method: 'POST',
            body: JSON.stringify(
              withTurnstile(turnstile, { email })
            ),
          });

          // Always show the friendly "if an account matches" copy regardless
          // of whether the email existed — matches what the server sends.
          setMessage(message, response.message || 'Check your inbox for a reset link.', 'success');
          // Disable further submissions for a moment so users don't spam the
          // form while the email is in flight.
          submit.textContent = 'Reset link sent';
          submit.disabled = true;
          if (turnstile) turnstile.reset();
          return;
        }
      } catch (error) {
        setMessage(message, error.message, 'error');
        if (turnstile) turnstile.reset();
      } finally {
        if (submit.textContent !== 'Reset link sent') {
          submit.disabled = false;
        }
      }
    });
  };

  const initLoginForm = async (form) => {
    const turnstile = await attachTurnstile(form);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);

      submit.disabled = true;
      setMessage(message, 'Signing you in…');

      try {
        const response = await api('login', {
          method: 'POST',
          body: JSON.stringify(
            withTurnstile(turnstile, {
              email: String(formData.get('email') || ''),
              password: String(formData.get('password') || ''),
              remember: Boolean(formData.get('remember')),
            })
          ),
        });

        setMessage(message, 'Welcome back. Redirecting…', 'success');
        const redirect = form.dataset.redirect || response.redirect || config.accountUrl || '/';
        window.location.href = redirect;
      } catch (error) {
        // Surface a "resend verification" affordance for unverified accounts.
        if (error && error.code === 'txla_email_unverified') {
          setMessage(
            message,
            `${error.message} `,
            'error'
          );
          const link = document.createElement('a');
          link.href = '#';
          link.textContent = 'Resend verification email';
          link.addEventListener('click', async (e) => {
            e.preventDefault();
            try {
              const response = await api('resend-verification', {
                method: 'POST',
                body: JSON.stringify({ email: error.data?.email || formData.get('email') || '' }),
              });
              setMessage(message, response.message || 'Verification email sent.', 'success');
            } catch (err) {
              setMessage(message, err.message, 'error');
            }
          });
          message.appendChild(link);
        } else {
          setMessage(message, error.message, 'error');
        }
        if (turnstile) turnstile.reset();
      } finally {
        submit.disabled = false;
      }
    });
  };

  const initRegisterForm = async (form) => {
    const turnstile = await attachTurnstile(form);

    // Account-type chooser: tracks Normal vs Attorney and toggles the
    // attorney-only fields (firm + bar number + onboarding stepper).
    const chooserInputs = form
      .closest('.txla-auth-card')
      ?.querySelectorAll('input[name="account_type_chooser"]') || [];
    const accountTypeField = form.querySelector('input[name="account_type"]');
    const attorneyOnlyEls = form
      .closest('.txla-auth-card')
      ?.querySelectorAll('[data-txla-attorney-only]') || [];
    const attorneyRequiredFields = form.querySelectorAll('[data-txla-attorney-required]');

    const applyAccountType = (type) => {
      if (accountTypeField) accountTypeField.value = type;
      attorneyOnlyEls.forEach((el) => {
        el.style.display = type === 'attorney' ? '' : 'none';
      });
      attorneyRequiredFields.forEach((el) => {
        if (type === 'attorney') el.setAttribute('required', 'required');
        else el.removeAttribute('required');
      });
      // Also reflect active state on the chooser cards.
      chooserInputs.forEach((input) => {
        const card = input.closest('.txla-account-type__option');
        if (!card) return;
        card.classList.toggle('is-active', input.checked);
      });
    };

    chooserInputs.forEach((input) => {
      input.addEventListener('change', () => applyAccountType(input.value));
    });
    // Initialize from the currently-checked input.
    const initialType =
      Array.from(chooserInputs).find((i) => i.checked)?.value || 'member';
    applyAccountType(initialType);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);

      submit.disabled = true;
      setMessage(message, 'Creating your account…');

      try {
        const response = await api('register', {
          method: 'POST',
          body: JSON.stringify(
            withTurnstile(turnstile, {
              account_type: String(formData.get('account_type') || 'member'),
              display_name: String(formData.get('display_name') || ''),
              email: String(formData.get('email') || ''),
              password: String(formData.get('password') || ''),
              city: String(formData.get('city') || ''),
              state: String(formData.get('state') || ''),
              firm_name: String(formData.get('firm_name') || ''),
              bar_number: String(formData.get('bar_number') || ''),
            })
          ),
        });

        if (response && response.pending_verification) {
          showVerificationPending(form, response.email || formData.get('email'));
          return;
        }

        setMessage(message, 'Account created. Redirecting to your dashboard…', 'success');
        window.location.href = response.redirect || config.accountUrl || '/';
      } catch (error) {
        setMessage(message, error.message, 'error');
        if (turnstile) turnstile.reset();
      } finally {
        submit.disabled = false;
      }
    });
  };

  const initClaimSearch = (shell) => {
    const input = shell.querySelector('.txla-claim-search-input');
    const results = shell.querySelector('.txla-claim-results');
    if (!input || !results) return;

    const renderItem = (item) => {
      const claimable = item.claim_status === 'unclaimed' || item.claim_status === 'rejected';
      const meta = [item.city, item.state].filter(Boolean).join(', ');
      const phone = item.phone ? `<span class="txla-muted">${escapeHtml(item.phone)}</span>` : '';
      const action = claimable
        ? `<a class="txla-button" href="${escapeHtml(item.permalink)}#claim">Claim This Profile</a>`
        : `<span class="txla-status-pill ${item.claim_status === 'approved' ? 'is-success' : 'is-warning'}">${escapeHtml(item.claim_status.replace(/_/g, ' '))}</span>`;

      return `
        <article class="txla-claim-result">
          <div>
            <h4>${escapeHtml(item.name)}</h4>
            <p class="txla-muted">${escapeHtml(meta)}</p>
            ${item.address ? `<p class="txla-muted">${escapeHtml(item.address)}</p>` : ''}
            ${phone}
          </div>
          <div class="txla-claim-result__actions">${action}</div>
        </article>
      `;
    };

    const search = debounce(async (value) => {
      const query = value.trim();
      if (query.length < 3) {
        results.innerHTML = '<p class="txla-muted">Type at least 3 characters to search.</p>';
        return;
      }

      results.setAttribute('aria-busy', 'true');
      results.innerHTML = '<p class="txla-muted">Searching…</p>';

      try {
        const data = await api(`search-claim?search=${encodeURIComponent(query)}`);
        if (!data.items.length) {
          results.innerHTML =
            '<p class="txla-muted">No matching firms found. Make sure the firm has been imported into the directory.</p>';
          return;
        }
        results.innerHTML = data.items.map(renderItem).join('');
      } catch (error) {
        results.innerHTML = `<p class="txla-muted">${escapeHtml(error.message)}</p>`;
      } finally {
        results.removeAttribute('aria-busy');
      }
    }, 300);

    input.addEventListener('input', (event) => search(event.target.value));
  };

  const initInquiryForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);

      submit.disabled = true;
      setMessage(message, 'Sending your inquiry…');

      try {
        const response = await api('inquiry', {
          method: 'POST',
          body: JSON.stringify({
            attorney_id: Number(form.dataset.attorneyId),
            rendered_at: Number(formData.get('rendered_at') || 0),
            website: String(formData.get('website') || ''),
            name: String(formData.get('name') || ''),
            email: String(formData.get('email') || ''),
            phone: String(formData.get('phone') || ''),
            location: String(formData.get('location') || ''),
            case_type: String(formData.get('case_type') || ''),
            urgency: String(formData.get('urgency') || 'normal'),
            message: String(formData.get('message') || ''),
            acr_consent: Boolean(formData.get('acr_consent')),
          }),
        });

        setMessage(message, response.message || 'Inquiry sent. The firm will be in touch.', 'success');
        form.reset();
      } catch (error) {
        setMessage(message, error.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
  };

  const COOKIE_BANNER_KEY = 'txla_cookie_consent_v1';

  const initProfileMap = async () => {
    const stages = document.querySelectorAll('[data-txla-profile-map]');
    if (!stages.length) return;

    let google;
    try {
      google = await ensureGoogleMaps();
    } catch (e) {
      console.error('TXLA:', e);
      return;
    }

    stages.forEach((el) => {
      const lat = parseFloat(String(el.dataset.lat || ''), 10);
      const lng = parseFloat(String(el.dataset.lng || ''), 10);
      if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        return;
      }

      const center = { lat, lng };
      const map = new google.maps.Map(el, {
        center,
        zoom: 14,
        gestureHandling: 'cooperative',
        streetViewControl: false,
        mapTypeControl: false,
        fullscreenControl: false,
        styles: Array.isArray(config.gmapsStyles) ? config.gmapsStyles : [],
      });

      let icon;
      if (config.gmapsClusterIconUrl) {
        icon = {
          url: config.gmapsClusterIconUrl,
          scaledSize: new google.maps.Size(TXLA_PIN_W, TXLA_PIN_H),
          anchor: new google.maps.Point(TXLA_PIN_W / 2, TXLA_PIN_H),
        };
      }

      new google.maps.Marker({ position: center, map, icon });
    });
  };

  const COMING_SOON_COOKIE = 'txla_coming_soon_dismissed';
  const COMING_SOON_DELAY_MS = 3000;
  const COMING_SOON_TTL_DAYS = 7;

  const readCookie = (name) => {
    if (typeof document === 'undefined' || !document.cookie) return '';
    const pairs = document.cookie.split(';');
    for (let i = 0; i < pairs.length; i += 1) {
      const [rawKey, ...rest] = pairs[i].split('=');
      if (rawKey && rawKey.trim() === name) {
        return decodeURIComponent((rest.join('=') || '').trim());
      }
    }
    return '';
  };

  const writeCookie = (name, value, days) => {
    if (typeof document === 'undefined') return;
    const maxAge = Math.max(0, Math.floor(days * 24 * 60 * 60));
    const expires = new Date(Date.now() + maxAge * 1000).toUTCString();
    const secure = window.location && window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie =
      name +
      '=' +
      encodeURIComponent(value) +
      '; expires=' +
      expires +
      '; Max-Age=' +
      maxAge +
      '; path=/; SameSite=Lax' +
      secure;
  };

  const initComingSoonPopup = () => {
    const popup = document.querySelector('[data-txla-coming-soon]');
    if (!popup) return;

    if (readCookie(COMING_SOON_COOKIE) === '1') {
      popup.parentNode && popup.parentNode.removeChild(popup);
      return;
    }

    let dismissed = false;
    let lastFocused = null;

    const focusableSelector =
      'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

    const show = () => {
      if (dismissed) return;
      popup.hidden = false;
      popup.removeAttribute('aria-hidden');
      lastFocused = document.activeElement;
      // Lock body scroll while modal is open.
      document.documentElement.classList.add('txla-coming-soon-open');
      document.body && document.body.classList.add('txla-coming-soon-open');
      requestAnimationFrame(() => {
        popup.classList.add('is-visible');
        const target =
          popup.querySelector('.txla-coming-soon__close') ||
          popup.querySelector('.txla-coming-soon__dialog');
        if (target && typeof target.focus === 'function') {
          try {
            target.focus({ preventScroll: true });
          } catch (e) {
            target.focus();
          }
        }
      });
    };

    const dismiss = () => {
      if (dismissed) return;
      dismissed = true;
      writeCookie(COMING_SOON_COOKIE, '1', COMING_SOON_TTL_DAYS);
      popup.classList.remove('is-visible');
      popup.setAttribute('aria-hidden', 'true');
      document.documentElement.classList.remove('txla-coming-soon-open');
      document.body && document.body.classList.remove('txla-coming-soon-open');
      setTimeout(() => {
        popup.hidden = true;
        if (popup.parentNode) {
          popup.parentNode.removeChild(popup);
        }
      }, 260);
      if (lastFocused && typeof lastFocused.focus === 'function') {
        try {
          lastFocused.focus({ preventScroll: true });
        } catch (e) {
          /* no-op */
        }
      }
    };

    popup.querySelectorAll('[data-txla-coming-soon-dismiss]').forEach((el) => {
      el.addEventListener('click', (event) => {
        event.preventDefault();
        dismiss();
      });
    });

    // The primary CTA links somewhere useful — record the dismissal cookie
    // before the browser navigates so the popup doesn't reappear after the
    // visitor returns.
    const cta = popup.querySelector('[data-txla-coming-soon-cta]');
    if (cta) {
      cta.addEventListener('click', () => {
        writeCookie(COMING_SOON_COOKIE, '1', COMING_SOON_TTL_DAYS);
      });
    }

    popup.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' || event.keyCode === 27) {
        event.preventDefault();
        dismiss();
        return;
      }
      if (event.key === 'Tab') {
        const dialog = popup.querySelector('.txla-coming-soon__dialog');
        if (!dialog) return;
        const focusables = Array.from(dialog.querySelectorAll(focusableSelector));
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });

    setTimeout(show, COMING_SOON_DELAY_MS);
  };

  const initCookieBanner = () => {
    const banner = document.querySelector('[data-txla-cookie-banner]');
    if (!banner) return;

    let stored = null;
    try {
      stored = window.localStorage.getItem(COOKIE_BANNER_KEY);
    } catch (e) {
      // localStorage blocked — show the banner once per session.
      stored = null;
    }

    if (stored === 'accepted' || stored === 'declined') {
      banner.remove();
      return;
    }

    banner.removeAttribute('hidden');
    requestAnimationFrame(() => banner.classList.add('is-visible'));

    const dismiss = (decision) => {
      try {
        window.localStorage.setItem(COOKIE_BANNER_KEY, decision);
      } catch (e) {
        // No storage — best effort only.
      }
      banner.classList.remove('is-visible');
      setTimeout(() => banner.remove(), 250);
    };

    banner.querySelectorAll('[data-txla-cookie-accept]').forEach((btn) =>
      btn.addEventListener('click', () => dismiss('accepted'))
    );
    banner.querySelectorAll('[data-txla-cookie-decline]').forEach((btn) =>
      btn.addEventListener('click', () => dismiss('declined'))
    );
  };

  const initBillingPortalButtons = () => {
    document.querySelectorAll('[data-txla-billing-portal]').forEach((button) => {
      button.addEventListener('click', async () => {
        if (!config.isLoggedIn) {
          window.location.href = config.loginUrl;
          return;
        }

        const messageNode = document.querySelector('.txla-purchase-message');
        button.disabled = true;
        setMessage(messageNode, 'Opening Stripe billing portal…');

        try {
          const session = await api('billing-portal', {
            method: 'POST',
            body: JSON.stringify({ return_url: window.location.href }),
          });

          if (session.url) {
            window.location.href = session.url;
          } else {
            setMessage(messageNode, 'Could not open the billing portal.', 'error');
          }
        } catch (error) {
          setMessage(messageNode, error.message, 'error');
        } finally {
          button.disabled = false;
        }
      });
    });
  };

  // ---------------------------------------------------------------------------
  // Q&A — anonymous ask form + attorney answer form.
  // ---------------------------------------------------------------------------
  const initQaAskForm = async (form) => {
    const turnstile = await attachTurnstile(form);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);

      submit.disabled = true;
      setMessage(message, 'Posting your question…');

      try {
        const response = await api('qa/questions', {
          method: 'POST',
          body: JSON.stringify(
            withTurnstile(turnstile, {
              title: String(formData.get('title') || ''),
              body: String(formData.get('body') || ''),
              topic: String(formData.get('topic') || ''),
              city: String(formData.get('city') || ''),
              state: String(formData.get('state') || ''),
              email: String(formData.get('email') || ''),
            })
          ),
        });

        // Replace form with success state. If the asker was anonymous, surface
        // a "create an account to manage your questions" CTA per the spec.
        // IMPORTANT: keep the outer `.txla-qa-shell` wrapper so the brand
        // button/typography rules from plugin-bridge.css continue to apply.
        const shell = form.closest('.txla-qa-ask') || form.parentElement;
        const checkSvg = '<svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M5 12.5 10 17.5 19 7.5"/></svg>';
        const registerUrl = response.register_url || '/register';
        const registerHref = registerUrl + (registerUrl.includes('?') ? '&' : '?') + 'email=' + encodeURIComponent(response.email || '');
        const cta = response.register_prompt
          ? `<div class="txla-qa-success__sidecard">
              <h3>Finish setting up your account</h3>
              <p>Set a password so you can come back and manage your question.</p>
              <a class="txla-button-secondary txla-qa-success__sidecard-cta" href="${escapeHtml(registerHref)}">Create your password</a>
              <p class="txla-qa-success__signin">Already have an account? <a href="${escapeHtml(config.loginUrl || '/login')}">Sign in</a></p>
            </div>`
          : '';
        const html = `
          <div class="txla-qa-shell txla-qa-success-shell">
            <section class="txla-qa-success">
              <div class="txla-qa-success__icon" aria-hidden="true">${checkSvg}</div>
              <h2 class="txla-qa-success__title">Question posted</h2>
              <p class="txla-qa-success__lead">Thanks — your question is live. Keep an eye on your email for replies from licensed Texas attorneys.</p>
              <div class="txla-qa-success__actions">
                <a class="txla-button" href="${escapeHtml(response.permalink)}">View your question</a>
              </div>
              ${cta}
            </section>
          </div>`;
        if (shell) shell.outerHTML = html;
      } catch (error) {
        setMessage(message, error.message, 'error');
        if (turnstile) turnstile.reset();
      } finally {
        submit.disabled = false;
      }
    });
  };

  const initQaAnswerForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const questionId = form.dataset.questionId;
      const content = form.querySelector('textarea[name="content"]').value.trim();

      if (!content) {
        setMessage(message, 'Please write an answer.', 'error');
        return;
      }

      submit.disabled = true;
      setMessage(message, 'Posting your answer…');

      try {
        await api(`qa/questions/${questionId}/answer`, {
          method: 'POST',
          body: JSON.stringify({ content }),
        });
        setMessage(message, 'Answer posted. Reloading…', 'success');
        setTimeout(() => window.location.reload(), 600);
      } catch (error) {
        if (error.code === 'txla_qa_subscription_required' && error.data && error.data.subscribe_url) {
          setMessage(
            message,
            `${error.message} <a class="txla-button" href="${escapeHtml(error.data.subscribe_url)}">Resubscribe</a>`,
            'error'
          );
        } else {
          setMessage(message, error.message, 'error');
        }
      } finally {
        submit.disabled = false;
      }
    });
  };

  // Delete-own-question button (single-question template). Confirms first,
  // then DELETEs to /qa/questions/{id} and redirects to the Q&A index.
  const initQaDeleteButton = (button) => {
    button.addEventListener('click', async () => {
      const questionId = button.dataset.questionId;
      const confirmText = button.dataset.confirm || 'Permanently delete this question?';
      const redirect = button.dataset.redirect || '/';
      const messageHost = document.querySelector('[data-txla-delete-question-msg]');

      if (!window.confirm(confirmText)) {
        return;
      }

      button.disabled = true;
      if (messageHost) setMessage(messageHost, 'Deleting…');

      try {
        const response = await api(`qa/questions/${questionId}`, { method: 'DELETE' });
        if (messageHost) setMessage(messageHost, 'Deleted. Redirecting…', 'success');
        setTimeout(() => {
          window.location.href = (response && response.redirect_to) || redirect;
        }, 500);
      } catch (error) {
        if (messageHost) setMessage(messageHost, error.message, 'error');
        button.disabled = false;
      }
    });
  };

  // ---------------------------------------------------------------------------
  // Messaging — inbox thread loader + send/reply form + Send Message modal
  // (the launcher button on attorney profiles).
  // ---------------------------------------------------------------------------
  const renderThread = (host, thread) => {
    if (!thread || !thread.length) {
      host.innerHTML = '<p class="txla-muted">No messages in this thread.</p>';
      return;
    }
    const lastAttorneyId = thread[0].attorney_post_id;
    const items = thread
      .map((m) => {
        return `
          <article class="txla-message ${m.is_mine ? 'is-mine' : ''}">
            <header>
              <strong>${escapeHtml(m.sender_name)}</strong>
              <span class="txla-muted">${escapeHtml(m.sender_role)}</span>
              <span class="txla-muted">${escapeHtml(m.created_at)}</span>
            </header>
            <div>${m.body}</div>
          </article>`;
      })
      .join('');

    host.innerHTML = `
      <div class="txla-message-stream">${items}</div>
      <form class="txla-message-reply" data-attorney-id="${lastAttorneyId}" data-thread-id="${escapeHtml(thread[0].thread_id)}">
        <label>
          Reply
          <textarea name="body" rows="4" required></textarea>
        </label>
        <div class="txla-form-message" role="status" aria-live="polite"></div>
        <button class="txla-button" type="submit">Send</button>
      </form>`;
    const replyForm = host.querySelector('.txla-message-reply');
    if (replyForm) initMessageForm(replyForm);
  };

  const initMessages = (shell) => {
    const buttons = shell.querySelectorAll('[data-thread]');
    const threadHost = shell.querySelector('[data-txla-thread]');
    const loadThread = async (threadId, btn) => {
      threadHost.innerHTML = '<p class="txla-muted">Loading…</p>';
      try {
        const data = await api(`messages/thread?thread=${encodeURIComponent(threadId)}`);
        renderThread(threadHost, data.messages || []);
        if (btn) btn.classList.remove('is-unread');
      } catch (error) {
        threadHost.innerHTML = `<p class="txla-muted">${escapeHtml(error.message)}</p>`;
      }
    };
    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        buttons.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        loadThread(btn.dataset.thread, btn);
      });
    });

    // Auto-load thread from query string (`?thread=...`).
    const params = new URLSearchParams(window.location.search);
    const target = params.get('thread');
    if (target) {
      const match = shell.querySelector(`[data-thread="${CSS.escape(target)}"]`);
      if (match) match.click();
    }
  };

  const initMessageForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);
      const attorneyId = form.dataset.attorneyId;

      submit.disabled = true;
      setMessage(message, 'Sending…');

      try {
        const response = await api('messages', {
          method: 'POST',
          body: JSON.stringify({
            attorney_id: Number(attorneyId),
            thread_id: form.dataset.threadId || '',
            subject: String(formData.get('subject') || ''),
            body: String(formData.get('body') || ''),
          }),
        });
        setMessage(message, 'Message sent.', 'success');
        if (response && response.thread_url) {
          // Navigate to the thread for a clear "delivered" state.
          window.location.href = response.thread_url;
        } else {
          setTimeout(() => window.location.reload(), 600);
        }
      } catch (error) {
        if (error.code === 'txla_msg_subscription_lapsed' && error.data && error.data.subscribe_url) {
          setMessage(
            message,
            `${error.message} <a class="txla-button" href="${escapeHtml(error.data.subscribe_url)}">Resubscribe</a>`,
            'error'
          );
        } else {
          setMessage(message, error.message, 'error');
        }
      } finally {
        submit.disabled = false;
      }
    });
  };

  const openMessageModal = (attorneyId) => {
    if (!config.userIsLoggedIn) {
      window.location.href = `${config.loginUrl}?redirect_to=${encodeURIComponent(window.location.href)}`;
      return;
    }
    if (document.querySelector('.txla-message-modal')) return;

    const overlay = document.createElement('div');
    overlay.className = 'txla-message-modal';
    overlay.innerHTML = `
      <div class="txla-message-modal__panel" role="dialog" aria-modal="true">
        <button class="txla-message-modal__close" type="button" aria-label="Close">×</button>
        <h3>Send a message</h3>
        <p class="txla-muted">Your message goes directly to the attorney's inbox.</p>
        <form class="txla-message-form" data-attorney-id="${attorneyId}">
          <label>
            Subject
            <input type="text" name="subject" placeholder="Briefly describe what you need" />
          </label>
          <label>
            Message
            <textarea name="body" rows="6" required></textarea>
          </label>
          <div class="txla-form-message" role="status" aria-live="polite"></div>
          <button class="txla-button" type="submit">Send Message</button>
        </form>
      </div>`;
    document.body.appendChild(overlay);
    initMessageForm(overlay.querySelector('.txla-message-form'));
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay || e.target.classList.contains('txla-message-modal__close')) {
        overlay.remove();
      }
    });
  };

  // ---------------------------------------------------------------------------
  // Endorsements — inline form on attorney profile.
  // ---------------------------------------------------------------------------
  const initEndorseForm = (form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('button[type="submit"]');
      const message = form.querySelector('.txla-form-message');
      const formData = new FormData(form);
      const attorneyId = form.dataset.attorneyId;

      submit.disabled = true;
      setMessage(message, 'Submitting…');

      try {
        await api('endorse', {
          method: 'POST',
          body: JSON.stringify({
            attorney_id: Number(attorneyId),
            relationship: String(formData.get('relationship') || ''),
            message: String(formData.get('message') || ''),
          }),
        });
        setMessage(message, 'Endorsement submitted.', 'success');
        setTimeout(() => window.location.reload(), 600);
      } catch (error) {
        setMessage(message, error.message, 'error');
      } finally {
        submit.disabled = false;
      }
    });
  };

  // ---------------------------------------------------------------------------
  // Favorite / unfavorite toggle. Delegated so it covers the profile-page
  // button AND every button rendered in the dashboard list (which is itself
  // mutated when a row is removed). Signed-out users bounce to the login page
  // with `?redirect_to=` pointing back to wherever they were.
  // ---------------------------------------------------------------------------
  const updateFavoriteButton = (btn, favorited) => {
    btn.dataset.favorited = favorited ? '1' : '0';
    btn.setAttribute('aria-pressed', favorited ? 'true' : 'false');
    btn.setAttribute('aria-label', favorited ? 'Remove from favorites' : 'Add to favorites');
    btn.classList.toggle('is-favorited', !!favorited);
    const label = btn.querySelector('.txla-favorite-btn__label');
    if (label) {
      // Buttons inside the dashboard list use "Remove" to make the action
      // clearer; profile-page buttons swap between Favorite / Favorited.
      if (btn.closest('[data-txla-favorites-list]')) {
        label.textContent = favorited ? 'Remove' : 'Add';
      } else {
        label.textContent = favorited ? 'Favorited' : 'Favorite';
      }
    }
  };

  const handleFavoriteClick = async (btn) => {
    if (btn.dataset.busy === '1') return;

    if (!config.isLoggedIn) {
      const loginUrl = btn.dataset.loginUrl || config.loginUrl || '/login';
      const sep = loginUrl.includes('?') ? '&' : '?';
      window.location.href = `${loginUrl}${sep}redirect_to=${encodeURIComponent(window.location.href)}`;
      return;
    }

    const attorneyId = Number(btn.dataset.attorneyId);
    if (!attorneyId) return;

    const wasFav = btn.dataset.favorited === '1';
    btn.dataset.busy = '1';

    // Optimistic flip — rolled back if the request fails.
    updateFavoriteButton(btn, !wasFav);

    try {
      const response = await api('favorites/toggle', {
        method: 'POST',
        body: JSON.stringify({
          attorney_id: attorneyId,
          favorite: wasFav ? 0 : 1,
        }),
      });
      updateFavoriteButton(btn, !!response.favorited);

      // Dashboard list: when un-favoriting, drop the row from the rendered
      // list so the user sees their action take effect immediately.
      if (!response.favorited) {
        const card = btn.closest('.txla-favorite-card');
        const list = btn.closest('[data-txla-favorites-list]');
        if (card && list) {
          card.style.transition = 'opacity 200ms ease';
          card.style.opacity = '0';
          setTimeout(() => {
            card.remove();
            if (list && !list.querySelector('.txla-favorite-card')) {
              const section = list.closest('.txla-favorites-section');
              if (section) {
                list.remove();
                const empty = document.createElement('p');
                empty.className = 'txla-muted';
                empty.textContent = 'You haven\u2019t favorited any attorneys yet. Browse the directory and tap the heart on any profile to save it here.';
                section.appendChild(empty);
              }
            }
          }, 220);
        }
      }
    } catch (error) {
      // Roll back optimistic UI on failure.
      updateFavoriteButton(btn, wasFav);
      if (window.console) window.console.warn('Favorite toggle failed:', error);
    } finally {
      btn.dataset.busy = '0';
    }
  };

  // ---------------------------------------------------------------------------
  // Resume / experience editor — repeating-row builder for each section
  // (work_experience, honors, associations, education, publications).
  // ---------------------------------------------------------------------------
  const initExperienceEditors = (host) => {
    const attorneyId = host.dataset.attorneyId;
    host.querySelectorAll('.txla-experience-editor').forEach((editor) => {
      const section = editor.dataset.section;
      const fields = JSON.parse(editor.dataset.fields || '[]');
      const rowsHost = editor.querySelector('.txla-experience-editor__rows');
      const message = editor.querySelector('.txla-form-message');
      let rows = JSON.parse(rowsHost.dataset.rows || '[]');

      const renderRow = (row, idx) => {
        const fieldsHtml = fields
          .map((f) => {
            if (f === 'description') {
              return `<label class="full"><span>${escapeHtml(f.replace(/_/g, ' '))}</span><textarea data-field="${f}" rows="3">${escapeHtml(row[f] || '')}</textarea></label>`;
            }
            return `<label><span>${escapeHtml(f.replace(/_/g, ' '))}</span><input type="text" data-field="${f}" value="${escapeHtml(row[f] || '')}" /></label>`;
          })
          .join('');
        return `
          <div class="txla-experience-row" data-idx="${idx}">
            ${fieldsHtml}
            <button type="button" class="txla-button-secondary" data-txla-remove-row>Remove</button>
          </div>`;
      };

      const draw = () => {
        rowsHost.innerHTML = rows.map(renderRow).join('') || '<p class="txla-muted">No rows yet.</p>';
      };
      draw();

      editor.querySelector('[data-txla-add-row]').addEventListener('click', () => {
        rows.push({});
        draw();
      });

      rowsHost.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-txla-remove-row]');
        if (!btn) return;
        const row = btn.closest('.txla-experience-row');
        const idx = Number(row.dataset.idx);
        rows.splice(idx, 1);
        draw();
      });

      editor.querySelector('[data-txla-save-section]').addEventListener('click', async () => {
        // Pull the current edited values from each row before saving.
        rows = [...rowsHost.querySelectorAll('.txla-experience-row')].map((rowEl) => {
          const out = {};
          rowEl.querySelectorAll('[data-field]').forEach((field) => {
            out[field.dataset.field] = field.value;
          });
          return out;
        });

        setMessage(message, 'Saving…');
        try {
          await api('profile/resume', {
            method: 'POST',
            body: JSON.stringify({
              attorney_id: Number(attorneyId),
              section,
              rows: JSON.stringify(rows),
            }),
          });
          setMessage(message, 'Section saved.', 'success');
        } catch (error) {
          setMessage(message, error.message, 'error');
        }
      });
    });
  };

  document.addEventListener('DOMContentLoaded', async () => {
    await Promise.all([...document.querySelectorAll('.txla-directory-shell')].map(initDirectory));

    document.querySelectorAll('.txla-claim-form').forEach(initClaimForm);
    document.querySelectorAll('.txla-review-form').forEach(initReviewForm);
    document.querySelectorAll('.txla-profile-edit-form').forEach(initProfileEditForm);
    document.querySelectorAll('.txla-login-form').forEach(initLoginForm);
    document.querySelectorAll('.txla-register-form').forEach(initRegisterForm);
    document.querySelectorAll('.txla-reset-password-form').forEach(initResetPasswordForm);
    document.querySelectorAll('.txla-claim-shell, .txla-claim-embedded').forEach(initClaimSearch);
    document.querySelectorAll('.txla-inquiry-form').forEach(initInquiryForm);
    document.querySelectorAll('[data-txla-qa-ask]').forEach(initQaAskForm);
    document.querySelectorAll('[data-txla-qa-answer-form]').forEach(initQaAnswerForm);
    document.querySelectorAll('[data-txla-delete-question]').forEach(initQaDeleteButton);
    document.querySelectorAll('[data-txla-messages]').forEach(initMessages);
    document.querySelectorAll('[data-txla-endorse]').forEach(initEndorseForm);
    document.querySelectorAll('[data-txla-experience-edit]').forEach(initExperienceEditors);
    document.querySelectorAll('[data-txla-forum]').forEach(initForumIndex);
    document.querySelectorAll('[data-txla-forum-single]').forEach(initForumSingle);

    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-txla-open-message]');
      if (!trigger) return;
      event.preventDefault();
      openMessageModal(trigger.dataset.attorneyId);
    });

    // Delegated favorite-toggle handler — covers both the single profile page
    // and any dashboard list rendered with [data-txla-favorite] buttons.
    document.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-txla-favorite]');
      if (!btn) return;
      event.preventDefault();
      handleFavoriteClick(btn);
    });

    initBillingIntervalToggle();
    initCheckoutButtons();
    initBillingPortalButtons();
    initCookieBanner();
    initComingSoonPopup();
    initProfileMap();

    document.querySelectorAll('.txla-review-list').forEach((node) => {
      if (node.dataset.attorneyId) {
        loadReviews(node.dataset.attorneyId, node);
      }
    });
  });

  // ---------------------------------------------------------------------------
  // Legal Professionals Forum
  // ---------------------------------------------------------------------------

  const forumAllowedExts = () => (config.forumAllowedExts || ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'heic']).map(String);
  const forumMaxBytes    = () => Number(config.forumMaxFileBytes || (10 * 1024 * 1024));
  const forumMaxFiles    = () => Number(config.forumMaxAttachments || 5);

  const formatBytes = (bytes) => {
    if (!bytes && bytes !== 0) return '';
    const units = ['B', 'KB', 'MB', 'GB'];
    let n = Number(bytes);
    let i = 0;
    while (n >= 1024 && i < units.length - 1) { n /= 1024; i++; }
    return `${n.toFixed(n >= 100 || i === 0 ? 0 : 1)} ${units[i]}`;
  };

  const validateForumFile = (file) => {
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!forumAllowedExts().includes(ext)) {
      return 'Only PDF, DOC, DOCX, JPG, JPEG, PNG, and HEIC files are allowed.';
    }
    if (file.size > forumMaxBytes()) {
      return `Attachments are limited to ${formatBytes(forumMaxBytes())}.`;
    }
    return '';
  };

  /**
   * Bind a file <input> + a <ul> to a small uploader state machine:
   * - validates each file client-side
   * - uploads to /forum/attachments and stashes the returned attachment IDs
   * - renders chips with a remove button
   *
   * Returns an object with `getIds()`, `clear()`, and `setMessage(msg)`.
   */
  const createForumUploader = (container) => {
    const fileInput  = container.querySelector('[data-txla-forum-file-input]');
    const listEl     = container.querySelector('[data-txla-forum-attachments-list]');
    if (!fileInput || !listEl) {
      return { getIds: () => [], clear: () => {}, items: () => [] };
    }
    const items = []; // { id, name, size, status, msgEl }

    const render = () => {
      listEl.innerHTML = '';
      items.forEach((item, index) => {
        const li = document.createElement('li');
        if (item.status === 'uploading') li.classList.add('is-uploading');
        if (item.status === 'error') li.classList.add('is-error');
        li.innerHTML = `
          <span>
            <strong>${escapeHtml(item.name)}</strong>
            <small style="color: var(--txla-fe-text-muted); margin-left: 6px;">${escapeHtml(formatBytes(item.size))}</small>
            ${item.status === 'uploading' ? ' · Uploading…' : ''}
            ${item.status === 'error' ? ` · <span>${escapeHtml(item.error || 'Upload failed')}</span>` : ''}
          </span>
        `;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'txla-forum-attachments__remove';
        remove.setAttribute('aria-label', 'Remove file');
        remove.textContent = '×';
        remove.addEventListener('click', () => {
          items.splice(index, 1);
          render();
        });
        li.appendChild(remove);
        listEl.appendChild(li);
      });
    };

    const uploadOne = async (file) => {
      const error = validateForumFile(file);
      if (error) {
        items.push({ id: 0, name: file.name, size: file.size, status: 'error', error });
        render();
        return;
      }
      const item = { id: 0, name: file.name, size: file.size, status: 'uploading' };
      items.push(item);
      render();
      try {
        const fd = new FormData();
        fd.append('file', file, file.name);
        const response = await fetch(`${config.restBase}forum/attachments`, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-WP-Nonce': config.nonce },
          body: fd,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data || !data.attachment) {
          item.status = 'error';
          item.error  = (data && data.message) || 'Upload failed.';
          render();
          return;
        }
        item.id     = Number(data.attachment.id);
        item.status = 'done';
        render();
      } catch (e) {
        item.status = 'error';
        item.error  = e && e.message ? e.message : 'Upload failed.';
        render();
      }
    };

    fileInput.addEventListener('change', () => {
      const files = Array.from(fileInput.files || []);
      const remaining = forumMaxFiles() - items.filter((it) => it.status !== 'error').length;
      files.slice(0, Math.max(0, remaining)).forEach(uploadOne);
      if (files.length > remaining) {
        items.push({ id: 0, name: 'Too many files', size: 0, status: 'error', error: `Up to ${forumMaxFiles()} attachments per post.` });
        render();
      }
      fileInput.value = '';
    });

    return {
      getIds: () => items.filter((it) => it.id > 0).map((it) => it.id),
      clear:  () => { items.length = 0; render(); },
      items:  () => items.slice(),
    };
  };

  /**
   * Tick down "You can edit or delete this post for MM:SS" labels. Once the
   * window expires we hide the timer + the author's edit/delete buttons on
   * the same post card.
   */
  const initForumCountdowns = (root) => {
    const tick = () => {
      const now = Math.floor(Date.now() / 1000);
      (root || document).querySelectorAll('[data-txla-forum-countdown]').forEach((el) => {
        const expires = Number(el.dataset.txlaForumCountdown || 0);
        const remaining = expires - now;
        const valueEl = el.querySelector('[data-txla-forum-countdown-value]');
        if (remaining <= 0) {
          el.hidden = true;
          el.remove();
          // Disable the corresponding edit/delete buttons unless the viewer is
          // also a moderator (data-window-expires=0 means "no window applies").
          const post = el.closest('[data-post-id]');
          if (post) {
            post.querySelectorAll('[data-txla-forum-edit], [data-txla-forum-delete]').forEach((btn) => {
              btn.style.display = 'none';
            });
          }
          return;
        }
        const mins = Math.floor(remaining / 60);
        const secs = remaining % 60;
        if (valueEl) valueEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
      });
    };
    tick();
    setInterval(tick, 1000);
  };

  const showFormMessage = (form, msg, isError = false) => {
    const node = form.querySelector('[data-txla-forum-new-message]')
      || form.querySelector('.txla-form-message');
    if (!node) return;
    node.textContent = msg || '';
    node.style.color = isError ? 'var(--txla-fe-danger)' : 'var(--txla-fe-success)';
  };

  const initForumIndex = (root) => {
    initForumCountdowns(root);

    const modal       = root.querySelector('[data-txla-forum-modal]');
    const openButton  = root.querySelector('[data-txla-forum-new-thread]');
    const closeNodes  = root.querySelectorAll('[data-txla-forum-close]');
    const newForm     = root.querySelector('[data-txla-forum-new-form]');
    const listEl      = root.querySelector('[data-txla-forum-threads]');
    const searchInput = root.querySelector('[data-txla-forum-search]');
    const headingEl   = root.querySelector('[data-txla-forum-threads-heading]');

    const openModal = () => {
      if (!modal) return;
      modal.hidden = false;
      modal.setAttribute('aria-hidden', 'false');
      const first = modal.querySelector('input, textarea, select, button');
      if (first) first.focus();
    };
    const closeModal = () => {
      if (!modal) return;
      modal.hidden = true;
      modal.setAttribute('aria-hidden', 'true');
      if (newForm) newForm.reset();
      showFormMessage(newForm || modal, '');
      if (newForm && newForm._txlaForumUploader) newForm._txlaForumUploader.clear();
    };

    if (openButton) openButton.addEventListener('click', openModal);
    closeNodes.forEach((n) => n.addEventListener('click', closeModal));
    if (modal) modal.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

    if (newForm) {
      const attachContainer = newForm.querySelector('[data-txla-forum-attachments]');
      if (attachContainer) newForm._txlaForumUploader = createForumUploader(attachContainer);

      newForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = new FormData(newForm);
        const payload = {
          title: String(data.get('title') || '').trim(),
          body:  String(data.get('body') || '').trim(),
          category: String(data.get('category') || ''),
          attachment_ids: newForm._txlaForumUploader ? newForm._txlaForumUploader.getIds() : [],
        };
        showFormMessage(newForm, '');
        try {
          const submitBtn = newForm.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = true;
          const result = await api('forum/threads', {
            method: 'POST',
            body: JSON.stringify(payload),
          });
          if (submitBtn) submitBtn.disabled = false;
          if (result && result.success && result.thread && result.thread.permalink) {
            window.location.href = result.thread.permalink;
          }
        } catch (e) {
          const submitBtn = newForm.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = false;
          showFormMessage(newForm, e && e.message ? e.message : 'Could not post the thread.', true);
        }
      });
    }

    // Category filtering + search are progressive enhancements — we refetch
    // the threads list via REST and replace the rendered HTML in place.
    const renderThreadCard = (thread) => {
      const cat = thread.category ? `<span class="txla-forum-thread-card__category">${escapeHtml(thread.category.name)}</span>` : '';
      const photo = thread.author && thread.author.photo_url
        ? `<img class="txla-forum-author__avatar" src="${escapeHtml(thread.author.photo_url)}" alt="" />`
        : '<span class="txla-forum-author__avatar txla-forum-author__avatar--placeholder" aria-hidden="true"></span>';
      const firm = thread.author && thread.author.firm_name
        ? `<span class="txla-forum-author__firm">${escapeHtml(thread.author.firm_name)}</span>` : '';
      const replyLabel = thread.reply_count === 1 ? '1 reply' : `${thread.reply_count} replies`;
      return `
        <a class="txla-forum-thread-card" href="${escapeHtml(thread.permalink)}" role="listitem">
          <div class="txla-forum-thread-card__head">
            ${cat}
            <span class="txla-forum-thread-card__time">${escapeHtml(thread.last_activity_human || thread.created_human || '')}</span>
          </div>
          <h3 class="txla-forum-thread-card__title">${escapeHtml(thread.title)}</h3>
          <p class="txla-forum-thread-card__excerpt">${escapeHtml(thread.excerpt || '')}</p>
          <footer class="txla-forum-thread-card__meta">
            <span class="txla-forum-author">
              ${photo}
              <span class="txla-forum-author__name">${escapeHtml((thread.author && thread.author.display_name) || 'Attorney')}</span>
              ${firm}
            </span>
            <span class="txla-forum-thread-card__replies">${escapeHtml(replyLabel)}</span>
          </footer>
        </a>`;
    };

    let activeFilter = '';
    let activeQuery  = '';
    let refetchTimer = null;

    const refetch = async () => {
      if (!listEl) return;
      try {
        const params = new URLSearchParams();
        if (activeFilter) params.set('category', activeFilter);
        if (activeQuery)  params.set('q', activeQuery);
        const result = await api(`forum/threads?${params.toString()}`);
        if (!result || !Array.isArray(result.items)) return;
        if (result.items.length === 0) {
          listEl.innerHTML = '<div class="txla-forum-empty"><p>No threads here yet.</p></div>';
        } else {
          listEl.innerHTML = result.items.map(renderThreadCard).join('');
        }
        if (headingEl) {
          const labelMap = {};
          root.querySelectorAll('[data-txla-forum-filter]').forEach((btn) => {
            labelMap[btn.dataset.txlaForumFilter] = btn.querySelector('.txla-forum-category__name')?.textContent || '';
          });
          const filterLabel = activeFilter && labelMap[activeFilter] ? labelMap[activeFilter] : 'Recent activity';
          headingEl.textContent = activeQuery ? `Results for "${activeQuery}"` : filterLabel;
        }
      } catch (e) {
        // Network failures stay silent — the user sees the previous list.
      }
    };

    root.querySelectorAll('[data-txla-forum-filter]').forEach((btn) => {
      btn.addEventListener('click', () => {
        activeFilter = String(btn.dataset.txlaForumFilter || '');
        root.querySelectorAll('[data-txla-forum-filter]').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        refetch();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        clearTimeout(refetchTimer);
        refetchTimer = setTimeout(() => {
          activeQuery = String(searchInput.value || '').trim();
          refetch();
        }, 250);
      });
    }
  };

  const setMessageOnNode = (node, msg, isError = false) => {
    if (!node) return;
    node.textContent = msg || '';
    node.style.color = isError ? 'var(--txla-fe-danger)' : 'var(--txla-fe-success)';
  };

  const renderAttachmentChips = (attachments) => {
    if (!Array.isArray(attachments) || !attachments.length) return '';
    const items = attachments.map((att) => {
      const ext = (att.file_name || '').split('.').pop().toUpperCase();
      return `<li>
        <a class="txla-forum-attachment-chip" href="${escapeHtml(att.download_url)}" target="_blank" rel="noopener">
          <span class="txla-forum-attachment-chip__icon" aria-hidden="true">${escapeHtml(ext)}</span>
          <span class="txla-forum-attachment-chip__body">
            <span class="txla-forum-attachment-chip__name">${escapeHtml(att.file_name)}</span>
            <span class="txla-forum-attachment-chip__size">${escapeHtml(formatBytes(att.byte_size))}</span>
          </span>
        </a>
      </li>`;
    }).join('');
    return `<ul class="txla-forum-attachments__chips">${items}</ul>`;
  };

  const buildReplyNode = (reply) => {
    const photo = reply.author && reply.author.photo_url
      ? `<img class="txla-forum-author__avatar" src="${escapeHtml(reply.author.photo_url)}" alt="" />`
      : '<span class="txla-forum-author__avatar txla-forum-author__avatar--placeholder" aria-hidden="true"></span>';
    const firm = reply.author && reply.author.firm_name
      ? `<span class="txla-forum-author__firm">${escapeHtml(reply.author.firm_name)}</span>` : '';
    const tools = [];
    if (reply.can_edit)   tools.push('<button type="button" class="txla-button-secondary txla-button--small" data-txla-forum-edit>Edit</button>');
    if (reply.can_delete) tools.push('<button type="button" class="txla-button-danger txla-button--small" data-txla-forum-delete data-confirm="Delete this reply? This cannot be undone.">Delete</button>');
    const isOwn = reply.author && Number(reply.author.user_id) === Number(config.currentUserId || 0);
    const windowEl = (reply.window_expires_at > Math.floor(Date.now() / 1000))
      ? `<small class="txla-forum-post__window txla-muted" data-txla-forum-countdown="${reply.window_expires_at}">You can edit or delete this reply for <span data-txla-forum-countdown-value>15:00</span></small>`
      : '';
    const li = document.createElement('li');
    li.className = 'txla-forum-post txla-forum-post--reply';
    li.setAttribute('data-post-type', 'reply');
    li.setAttribute('data-post-id', String(reply.id));
    li.setAttribute('data-window-expires', String(reply.window_expires_at || 0));
    li.innerHTML = `
      <header class="txla-forum-post__header">
        <div class="txla-forum-post__author">
          ${photo}
          <div>
            <span class="txla-forum-author__name">${escapeHtml((reply.author && reply.author.display_name) || 'Attorney')}</span>
            ${firm}
            <span class="txla-forum-post__time">${escapeHtml(reply.created_human || 'just now')}</span>
          </div>
        </div>
        <div class="txla-forum-post__tools" data-txla-forum-tools>
          ${tools.join('')}
          ${windowEl}
        </div>
      </header>
      <div class="txla-forum-post__body" data-txla-forum-body>${reply.body_html || ''}</div>
      ${renderAttachmentChips(reply.attachments)}
      ${reply.edited_line ? `<p class="txla-forum-post__edited txla-muted" data-txla-forum-edited>${escapeHtml(reply.edited_line)}</p>` : ''}
      <div class="txla-form-message" role="status" aria-live="polite" data-txla-forum-post-message></div>
    `;
    return li;
  };

  const initForumSingle = (root) => {
    initForumCountdowns(root);

    const threadId   = Number(root.dataset.threadId || 0);
    const replyForm  = root.querySelector('[data-txla-forum-reply-form]');
    const repliesEl  = root.querySelector('[data-txla-forum-replies]');

    if (replyForm) {
      const attachContainer = replyForm.querySelector('[data-txla-forum-attachments]');
      const uploader = attachContainer ? createForumUploader(attachContainer) : null;
      const messageEl = replyForm.querySelector('.txla-form-message');

      replyForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = new FormData(replyForm);
        const payload = {
          body: String(data.get('body') || '').trim(),
          attachment_ids: uploader ? uploader.getIds() : [],
        };
        setMessageOnNode(messageEl, '');
        const submitBtn = replyForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
        try {
          const result = await api(`forum/threads/${threadId}/replies`, {
            method: 'POST',
            body: JSON.stringify(payload),
          });
          if (submitBtn) submitBtn.disabled = false;
          if (result && result.success && result.reply) {
            const emptyState = repliesEl.querySelector('.txla-forum-empty');
            if (emptyState) emptyState.remove();
            const node = buildReplyNode(result.reply);
            repliesEl.appendChild(node);
            replyForm.reset();
            if (uploader) uploader.clear();
            setMessageOnNode(messageEl, result.message || 'Reply posted.');
            initForumCountdowns(node);
          }
        } catch (e) {
          if (submitBtn) submitBtn.disabled = false;
          setMessageOnNode(messageEl, e && e.message ? e.message : 'Could not post the reply.', true);
        }
      });
    }

    // Delegated edit / delete handlers cover both the OP card and all reply
    // cards (including ones appended dynamically after the page loaded).
    root.addEventListener('click', async (event) => {
      const editBtn = event.target.closest('[data-txla-forum-edit]');
      const deleteBtn = event.target.closest('[data-txla-forum-delete]');
      if (editBtn) {
        event.preventDefault();
        startInlineEdit(editBtn);
        return;
      }
      if (deleteBtn) {
        event.preventDefault();
        const post = deleteBtn.closest('[data-post-id]');
        if (!post) return;
        const confirmMsg = deleteBtn.dataset.confirm || 'Delete this post?';
        if (!window.confirm(confirmMsg)) return;
        const postType = post.getAttribute('data-post-type');
        const postId   = Number(post.getAttribute('data-post-id') || 0);
        const msgEl    = post.querySelector('[data-txla-forum-post-message]');
        try {
          if (postType === 'thread') {
            const result = await api(`forum/threads/${postId}`, { method: 'DELETE' });
            if (result && result.success && result.redirect_to) {
              window.location.href = result.redirect_to;
              return;
            }
          } else if (postType === 'reply') {
            await api(`forum/replies/${postId}`, { method: 'DELETE' });
            post.classList.add('is-deleted');
            setTimeout(() => post.remove(), 200);
          }
        } catch (e) {
          setMessageOnNode(msgEl, e && e.message ? e.message : 'Could not delete the post.', true);
        }
      }
    });
  };

  const startInlineEdit = (button) => {
    const post = button.closest('[data-post-id]');
    if (!post || post.querySelector('.txla-forum-edit-form')) return;

    const postType = post.getAttribute('data-post-type');
    const postId   = Number(post.getAttribute('data-post-id') || 0);
    const bodyEl   = post.querySelector('[data-txla-forum-body]');
    const titleEl  = post.querySelector('[data-txla-forum-title]');

    // Pull the current plain content for the textarea by collapsing the
    // rendered HTML back into text. wp_kses_post + wpautop output is well-formed
    // so this is safe for round-trip editing.
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = bodyEl ? bodyEl.innerHTML : '';
    const plainBody = Array.from(tempDiv.querySelectorAll('p'))
      .map((p) => p.textContent)
      .join('\n\n') || tempDiv.textContent || '';

    const form = document.createElement('form');
    form.className = 'txla-forum-edit-form';

    let titleInput = null;
    if (postType === 'thread' && titleEl) {
      titleInput = document.createElement('input');
      titleInput.type = 'text';
      titleInput.name = 'title';
      titleInput.maxLength = 180;
      titleInput.required = true;
      titleInput.value = titleEl.textContent.trim();
      form.appendChild(titleInput);
    }

    const textarea = document.createElement('textarea');
    textarea.name = 'body';
    textarea.rows = 6;
    textarea.required = true;
    textarea.value = plainBody.trim();
    form.appendChild(textarea);

    const actions = document.createElement('div');
    actions.className = 'txla-forum-edit-form__actions';
    const saveBtn = document.createElement('button');
    saveBtn.type = 'submit';
    saveBtn.className = 'txla-button';
    saveBtn.textContent = 'Save changes';
    const cancelBtn = document.createElement('button');
    cancelBtn.type = 'button';
    cancelBtn.className = 'txla-button-secondary';
    cancelBtn.textContent = 'Cancel';
    actions.appendChild(saveBtn);
    actions.appendChild(cancelBtn);
    form.appendChild(actions);

    if (bodyEl) bodyEl.hidden = true;
    if (titleEl) titleEl.hidden = true;
    button.disabled = true;
    post.insertBefore(form, bodyEl);

    cancelBtn.addEventListener('click', () => {
      form.remove();
      if (bodyEl) bodyEl.hidden = false;
      if (titleEl) titleEl.hidden = false;
      button.disabled = false;
    });

    const msgEl = post.querySelector('[data-txla-forum-post-message]');

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const payload = {
        body: textarea.value.replace(/\n{2,}/g, '\n\n').split(/\n\n+/).map((p) => `<p>${escapeHtml(p)}</p>`).join(''),
      };
      if (titleInput) payload.title = titleInput.value.trim();
      setMessageOnNode(msgEl, '');
      saveBtn.disabled = true;
      try {
        const endpoint = postType === 'thread' ? `forum/threads/${postId}` : `forum/replies/${postId}`;
        const result = await api(endpoint, {
          method: 'PATCH',
          body: JSON.stringify(payload),
        });
        saveBtn.disabled = false;
        if (!result) return;
        const updated = result.thread || result.reply;
        if (updated) {
          if (titleEl && updated.title) titleEl.textContent = updated.title;
          if (bodyEl)  bodyEl.innerHTML = updated.body_html || '';
          let editedEl = post.querySelector('[data-txla-forum-edited]');
          if (updated.edited_line) {
            if (!editedEl) {
              editedEl = document.createElement('p');
              editedEl.className = 'txla-forum-post__edited txla-muted';
              editedEl.setAttribute('data-txla-forum-edited', '');
              const chips = post.querySelector('.txla-forum-attachments__chips');
              if (chips) chips.after(editedEl);
              else if (bodyEl) bodyEl.after(editedEl);
            }
            editedEl.textContent = updated.edited_line;
          }
        }
        form.remove();
        if (bodyEl) bodyEl.hidden = false;
        if (titleEl) titleEl.hidden = false;
        button.disabled = false;
      } catch (e) {
        saveBtn.disabled = false;
        setMessageOnNode(msgEl, e && e.message ? e.message : 'Could not save changes.', true);
      }
    });
  };

})();
