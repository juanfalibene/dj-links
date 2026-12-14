/**
 * DJ Links — Global Search (Explore Page)
 * Maneja la búsqueda AJAX, renderizado de resultados y URL persistence via pushState.
 */

const DJSM_Search = {

    form:            null,
    container:       null,
    debounceTimer:   null,
    abortController: null,
    _boundPopstate:  null,
    _boundSubmit:    null,
    currentPage:     1,
    isLoading:       false,

    // ─── Inicialización ────────────────────────────────────────────────────

    init() {
        this.form      = document.getElementById('djsm-search-form');
        this.container = document.getElementById('djsm-results-container');

        if (!this.form || !this.container) return;

        this._attachListeners();

        // Si la URL actual tiene parámetros, ejecutar la búsqueda inmediatamente
        const params = this._getURLParams();
        if (params.q || params.location || params.genre || params.category) {
            this._syncFormFromURL(params);
            this.search(params);
        }
    },

    // ─── Event Listeners ───────────────────────────────────────────────────

    _attachListeners() {
        const textInputs = this.form.querySelectorAll('input[type="search"], input[type="text"]');
        const selects    = this.form.querySelectorAll('select');
        const resetBtn   = document.getElementById('djsm-reset-btn');

        // Prevenir submit tradicional del formulario de búsqueda
        this._boundSubmit = (e) => {
            e.preventDefault();
            clearTimeout(this.debounceTimer);
            this.currentPage = 1;
            this.search(this._getFormParams());
        };
        this.form.addEventListener('submit', this._boundSubmit);

        // Debounce en inputs de texto (300ms)
        textInputs.forEach(input => {
            input.addEventListener('input', () => {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = setTimeout(() => {
                    this.currentPage = 1;
                    this.search(this._getFormParams());
                }, 300);
            });
        });

        // Respuesta inmediata en selects
        selects.forEach(select => {
            select.addEventListener('change', () => {
                this.currentPage = 1;
                this.search(this._getFormParams());
            });
        });

        // Botón reset
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this._reset());
        }

        // Botón atrás del navegador (popstate)
        if (this._boundPopstate) {
            window.removeEventListener('popstate', this._boundPopstate);
        }
        this._boundPopstate = () => {
            if (!this.form || !this.container) return;
            const params = this._getURLParams();
            this._syncFormFromURL(params);
            if (params.q || params.location || params.genre || params.category) {
                this.search(params, { pushState: false });
            } else {
                this._renderInitialState();
            }
        };
        window.addEventListener('popstate', this._boundPopstate);
    },

    // ─── Recolección de parámetros ─────────────────────────────────────────

    _getFormParams() {
        const data = new FormData(this.form);
        return {
            q:        (data.get('q')        || '').trim(),
            location: (data.get('location') || '').trim(),
            genre:    data.get('genre')     || '',
            category: data.get('category') || '',
        };
    },

    _getURLParams() {
        const url = new URL(window.location.href);
        return {
            q:        url.searchParams.get('q')        || '',
            location: url.searchParams.get('location') || '',
            genre:    url.searchParams.get('genre')    || '',
            category: url.searchParams.get('category') || '',
        };
    },

    _syncFormFromURL(params) {
        const q        = this.form.querySelector('[name="q"]');
        const location = this.form.querySelector('[name="location"]');
        const genre    = this.form.querySelector('[name="genre"]');
        const category = this.form.querySelector('[name="category"]');
        if (q)        q.value        = params.q;
        if (location) location.value = params.location;
        if (genre)    genre.value    = params.genre;
        if (category) category.value = params.category;
    },

    _buildURLQuery(params) {
        const url = new URL(window.location.pathname, window.location.origin);
        if (params.q)        url.searchParams.set('q',        params.q);
        if (params.location) url.searchParams.set('location', params.location);
        if (params.genre)    url.searchParams.set('genre',    params.genre);
        if (params.category) url.searchParams.set('category', params.category);
        return url.toString();
    },

    // ─── Búsqueda principal ────────────────────────────────────────────────

    async search(params, options = {}) {
        const { pushState = true } = options;

        // ¿Hay algún criterio activo?
        const hasQuery = params.q || params.location || params.genre || params.category;
        if (!hasQuery) {
            if (this.abortController) {
                this.abortController.abort();
                this.abortController = null;
            }
            this.isLoading = false;
            this.container.setAttribute('aria-busy', 'false');
            this._renderInitialState();
            if (pushState) history.pushState({}, '', window.location.pathname);
            return;
        }

        if (this.abortController) {
            this.abortController.abort();
        }
        const controller = new AbortController();
        this.abortController = controller;

        this.isLoading = true;
        this.container.setAttribute('aria-busy', 'true');
        this._renderLoading();

        // Actualizar URL sin recargar
        if (pushState) {
            history.pushState({}, '', this._buildURLQuery(params));
        }

        try {
            const body = new FormData();
            body.append('action',   'djsm_search');
            body.append('nonce',    DJSM_Search_Config.nonce);
            body.append('q',        params.q);
            body.append('location', params.location);
            body.append('genre',    params.genre);
            body.append('category', params.category);
            body.append('page',     String(this.currentPage));

            const response = await fetch(DJSM_Search_Config.ajaxurl, {
                method: 'POST',
                body,
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const json = await response.json();
            if (controller.signal.aborted) return;

            if (json.success) {
                this._renderResults(json.data);
            } else {
                this._renderError();
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            console.error('[DJSM Search] Error:', err);
            this._renderError();
        } finally {
            if (this.abortController === controller) {
                this.abortController = null;
                this.isLoading = false;
                if (this.container) {
                    this.container.setAttribute('aria-busy', 'false');
                }
            }
        }
    },

    // ─── Reset ─────────────────────────────────────────────────────────────

    _reset() {
        this.form.reset();
        this.currentPage = 1;
        if (this.abortController) {
            this.abortController.abort();
            this.abortController = null;
        }
        this.isLoading = false;
        if (this.container) {
            this.container.setAttribute('aria-busy', 'false');
        }
        this._renderInitialState();
        history.pushState({}, '', window.location.pathname);
    },

    // ─── Destroy (P4 FIX: evitar acumulación de listeners en AJAX) ─────────
    // Elimina todos los event listeners del formulario reemplazando sus elementos
    // por clones (técnica eficiente que no requiere llevar registro de cada listener).
    destroy() {
        if (this._boundPopstate) {
            window.removeEventListener('popstate', this._boundPopstate);
            this._boundPopstate = null;
        }
        if (this.abortController) {
            this.abortController.abort();
            this.abortController = null;
        }
        if (!this.form) return;

        if (this._boundSubmit) {
            this.form.removeEventListener('submit', this._boundSubmit);
            this._boundSubmit = null;
        }

        // Clonar y reemplazar inputs y selects para eliminar sus listeners
        this.form.querySelectorAll('input, select').forEach(el => {
            el.replaceWith(el.cloneNode(true));
        });

        // Clonar y reemplazar el botón reset
        const resetBtn = document.getElementById('djsm-reset-btn');
        if (resetBtn) resetBtn.replaceWith(resetBtn.cloneNode(true));

        // Limpiar timers y estado
        clearTimeout(this.debounceTimer);
        this.debounceTimer = null;
        this.isLoading     = false;
        this.currentPage   = 1;
        this.form          = null;
        this.container     = null;
    },

    // ─── Renderizado ───────────────────────────────────────────────────────

    _renderLoading() {
        this.container.innerHTML = `
            <div class="djsm-results-loading" role="status" aria-label="${this._esc(DJSM_Search_Config.i18n.loading)}">
                <div class="djsm-skeleton djsm-skeleton-dj"></div>
                <div class="djsm-skeleton djsm-skeleton-dj"></div>
                <div class="djsm-skeleton djsm-skeleton-dj"></div>
                <div class="djsm-skeleton djsm-skeleton-card"></div>
                <div class="djsm-skeleton djsm-skeleton-card"></div>
                <div class="djsm-skeleton djsm-skeleton-card"></div>
            </div>`;
    },

    _renderInitialState() {
        this.container.innerHTML = `
            <div class="djsm-results-empty-initial">
                <p>Start typing to explore artists and shows.</p>
            </div>`;
    },

    _renderError() {
        this.container.innerHTML = `
            <div class="djsm-results-error" role="alert">
                <p>Something went wrong. Please try again.</p>
            </div>`;
    },

    _renderResults(data) {
        const { djs, shows, totals } = data;
        const hasDJs   = djs   && djs.length   > 0;
        const hasShows = shows && shows.length > 0;

        if (!hasDJs && !hasShows) {
            this.container.innerHTML = `
                <div class="djsm-no-results">
                    <p>${DJSM_Search_Config.i18n.no_results}</p>
                </div>`;
            return;
        }

        let html = '';

        // ── Sección Artists ───────────────────────────────────────────────
        if (hasDJs) {
            html += `
                <section class="djsm-results-section djsm-results-section--artists">
                    <h2 class="djsm-results-section-title">
                        ${DJSM_Search_Config.i18n.artists}
                        <span class="djsm-results-count">${totals.djs}</span>
                    </h2>
                    <div class="djsm-dj-results-grid">
                        ${djs.map(dj => this._renderDJCard(dj)).join('')}
                    </div>
                </section>`;
        }

        // ── Sección Shows ─────────────────────────────────────────────────
        if (hasShows) {
            html += `
                <section class="djsm-results-section djsm-results-section--shows">
                    <h2 class="djsm-results-section-title">
                        ${DJSM_Search_Config.i18n.shows}
                        <span class="djsm-results-count">${totals.shows}</span>
                    </h2>
                    <div class="djsm-show-results-grid">
                        ${shows.map(show => this._renderShowCard(show)).join('')}
                    </div>
                </section>`;
        }

        this.container.innerHTML = html;
    },

    _renderDJCard(dj) {
        const showsLabel = dj.show_count === 1 ? 'show' : 'shows';
        return `
            <a href="${this._esc(dj.url)}" class="djsm-dj-result-card">
                <div class="djsm-dj-result-avatar">
                    <img src="${this._esc(dj.avatar)}" alt="${this._esc(dj.name)}" width="64" height="64" loading="lazy">
                </div>
                <div class="djsm-dj-result-info">
                    <span class="djsm-dj-result-name">${this._esc(dj.name)}</span>
                    ${dj.location ? `<span class="djsm-dj-result-location">📍 ${this._esc(dj.location)}</span>` : ''}
                    <span class="djsm-dj-result-count">${dj.show_count} ${showsLabel}</span>
                </div>
                <div class="djsm-dj-result-arrow">→</div>
            </a>`;
    },

    _renderShowCard(show) {
        const thumb = show.thumbnail
            ? `<img src="${this._esc(show.thumbnail)}" alt="${this._esc(show.title)}" loading="lazy">`
            : `<div class="djsm-card-thumb-placeholder"></div>`;

        const categoryClass = show.cat_slug ? `category-${this._esc(show.cat_slug)}` : '';

        const genrePills = show.genres_data && show.genres_data.length
            ? show.genres_data.map(g => g.url 
                ? `<a href="${this._esc(g.url)}" class="djsm-genre-pill">${this._esc(g.name)}</a>`
                : `<span class="djsm-genre-pill">${this._esc(g.name)}</span>`
              ).join('')
            : (show.genres && show.genres.length 
                ? show.genres.map(g => `<span class="djsm-genre-pill">${this._esc(g)}</span>`).join('') 
                : '');

        const meta = [
            show.author ? `<a href="${this._esc(show.author_url)}" class="djsm-card-dj-link">${this._esc(show.author)}</a>` : '',
            show.place  ? this._esc(show.place) : '',
            show.date   ? this._esc(show.date)  : '',
        ].filter(Boolean).join(' <span class="djsm-meta-divider">·</span> ');

        const playAttrs = show.embed 
            ? `data-show-embed="${this._esc(show.embed)}" data-show-title="${this._esc(show.title)}" data-show-place="${this._esc(show.place)}" data-show-category="${this._esc(show.cat_slug)}"` 
            : '';

        const categoryBadge = show.category
            ? (show.category_url
                ? `<a href="${this._esc(show.category_url)}" class="djsm-card-badge djsm-cat-${this._esc(show.cat_slug)}">${this._esc(show.category)}</a>`
                : `<span class="djsm-card-badge djsm-cat-${this._esc(show.cat_slug)}">${this._esc(show.category)}</span>`)
            : '';

        return `
            <article class="djsm-show-card-result ${categoryClass}">
                <a href="${this._esc(show.permalink)}" class="djsm-card-cover-link djsm-cover-play-trigger" ${playAttrs}>
                    <div class="djsm-card-cover">
                        ${thumb}
                        <div class="djsm-cover-play-overlay"><span class="djsm-play-icon-circle" aria-label="Play"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 3 20 12 6 21 6 3"/></svg></span></div>
                    </div>
                </a>
                <div class="djsm-card-content">
                    ${categoryBadge}
                    <h3 class="djsm-card-title">
                        <a href="${this._esc(show.permalink)}">${this._esc(show.title)}</a>
                    </h3>
                    <div class="djsm-card-meta">${meta}</div>
                    ${genrePills ? `<div class="djsm-genre-pills">${genrePills}</div>` : ''}
                </div>
            </article>`;
    },

    // ─── Utilidades ────────────────────────────────────────────────────────

    _esc(str) {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    },
};

// Inicializar en carga inicial
document.addEventListener('DOMContentLoaded', () => DJSM_Search.init());

// Re-inicializar tras cada navegación AJAX (P4 FIX: protocolo djsm:page-ready)
// ajax-navigation.js llama a destroy() antes de este evento via DJSM_Cleanup_Registry.
document.addEventListener('djsm:page-ready', () => {
    if (document.getElementById('djsm-search-form')) {
        DJSM_Search.init();
    }
});

// Interceptor de Búsqueda Global desde el Header (.djsm-header-main / .djsm-header-front)
document.addEventListener('submit', (e) => {
    const headerForm = e.target.closest('.djsm-header-main form, .djsm-header-front form, header form');
    if (!headerForm) return;

    // Evitar intercepción si se trata de un formulario distinto al de búsqueda
    const input = headerForm.querySelector('input[type="search"], input[name="s"], input[type="text"]');
    if (!input) return;

    e.preventDefault();
    const query = input.value.trim();
    if (!query) return;

    // Si ya estamos en la página /explore/ con el formulario activo, ejecutar búsqueda sin navegar
    if (typeof DJSM_Search !== 'undefined' && DJSM_Search.form) {
        const qInput = DJSM_Search.form.querySelector('[name="q"]');
        if (qInput) qInput.value = query;
        DJSM_Search.currentPage = 1;
        DJSM_Search.search(DJSM_Search._getFormParams());
        return;
    }

    // Si estamos en otra página, simular click de enlace SPA hacia /explore/?q=...
    let exploreBase = '/explore/';
    const exploreNavLink = document.querySelector('a[href*="/explore"]');
    if (exploreNavLink && exploreNavLink.href) {
        exploreBase = exploreNavLink.href.split('?')[0].split('#')[0];
    } else if (typeof DJSM_Search_Config !== 'undefined' && DJSM_Search_Config.ajaxurl) {
        exploreBase = DJSM_Search_Config.ajaxurl.replace(/wp-admin\/admin-ajax\.php.*$/, 'explore/');
    }
    const targetUrl = `${exploreBase}?q=${encodeURIComponent(query)}`;
    const link = document.createElement('a');
    link.href = targetUrl;
    document.body.appendChild(link);
    link.click();
    link.remove();
});

