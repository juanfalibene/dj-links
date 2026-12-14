/**
 * GlobalPlayer — Custom Element persistente para reproducción de shows.
 *
 * FIXES aplicados (2026-08-20):
 *  - P1: XSS fix — title/place/embed se escapan via _esc() antes de interpolar en innerHTML.
 *  - P2: Memory leak fix — se guarda la referencia bound del handler para que
 *        removeEventListener pueda eliminarla correctamente en disconnectedCallback.
 *  - UX: Skeleton de carga mientras el iframe inicializa.
 *
 * Hardening (2026-12-14):
 *  - Persistencia en sessionStorage (djsm_active_show) tras recargas.
 *  - Validación/sanitización de URLs de embed y soporte para audio directo (<audio>).
 *  - Manejo de errores de carga, timeout de skeleton y tecla Escape para cerrar.
 *  - Actualización de estados ARIA (role="region", aria-hidden, aria-live, aria-pressed en triggers).
 */
const DJSM_PLAYER_STORAGE_KEY = 'djsm_active_show';
const DJSM_IFRAME_LOAD_TIMEOUT_MS = 10000;

class GlobalPlayer extends HTMLElement {
  constructor() {
    super();
    this.activeShow = null;
    this._boundHandler = null;
    this._boundPageReady = null;
    this._boundKeyDown = null;
    this._loadTimer = null;
  }

  connectedCallback() {
    this.setAttribute('role', 'region');
    this.setAttribute('aria-label', 'Audio player');

    this._restoreState();
    this.update();

    this._boundHandler = this.handlePlayShow.bind(this);
    window.addEventListener('play-show', this._boundHandler);

    this._boundPageReady = () => this._syncTriggerStates();
    document.addEventListener('djsm:page-ready', this._boundPageReady);

    this._boundKeyDown = (e) => {
      if (e.key === 'Escape' && this.activeShow) {
        this.close();
      }
    };
    this.addEventListener('keydown', this._boundKeyDown);
  }

  disconnectedCallback() {
    this._clearLoadTimer();
    if (this._boundHandler) {
      window.removeEventListener('play-show', this._boundHandler);
      this._boundHandler = null;
    }
    if (this._boundPageReady) {
      document.removeEventListener('djsm:page-ready', this._boundPageReady);
      this._boundPageReady = null;
    }
    if (this._boundKeyDown) {
      this.removeEventListener('keydown', this._boundKeyDown);
      this._boundKeyDown = null;
    }
  }

  handlePlayShow(event) {
    const detail = event && event.detail ? event.detail : null;
    if (!detail) return;
    this.play(detail);
  }

  play(detail) {
    if (!detail || typeof detail !== 'object') return;
    this.activeShow = {
      title: detail.title || 'DJ Show',
      place: detail.place || '',
      embed: detail.embed || '',
      category: detail.category || ''
    };
    this._saveState();
    this.update();
  }

  pause() {
    const audio = this.querySelector('audio');
    if (audio && !audio.paused) {
      audio.pause();
      return true;
    }
    return false;
  }

  seek(seconds) {
    const audio = this.querySelector('audio');
    if (!audio || !Number.isFinite(seconds)) return false;
    const duration = Number.isFinite(audio.duration) ? audio.duration : Infinity;
    audio.currentTime = Math.max(0, Math.min(seconds, duration));
    return true;
  }

  close() {
    this.activeShow = null;
    this._clearState();
    this.update();
  }

  render() {
    this.style.display = 'none';
    this.setAttribute('aria-hidden', 'true');
  }

  _saveState() {
    try {
      if (this.activeShow) {
        sessionStorage.setItem(DJSM_PLAYER_STORAGE_KEY, JSON.stringify(this.activeShow));
      }
    } catch (e) {
      // Ignore storage errors (e.g. private mode / quota)
    }
  }

  _restoreState() {
    try {
      const raw = sessionStorage.getItem(DJSM_PLAYER_STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object' && parsed.embed) {
          this.activeShow = parsed;
        }
      }
    } catch (e) {
      // Ignore malformed storage state
    }
  }

  _clearState() {
    try {
      sessionStorage.removeItem(DJSM_PLAYER_STORAGE_KEY);
    } catch (e) {
      // Ignore storage errors
    }
  }

  _clearLoadTimer() {
    if (this._loadTimer) {
      clearTimeout(this._loadTimer);
      this._loadTimer = null;
    }
  }

  // P1 FIX: Escapa caracteres HTML especiales para evitar XSS en interpolaciones
  _esc(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  _sanitizeEmbedUrl(rawUrl) {
    if (typeof rawUrl !== 'string') return '';
    const trimmed = rawUrl.trim();
    if (!trimmed) return '';
    try {
      const parsed = new URL(trimmed, window.location.origin);
      if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
        return parsed.href;
      }
    } catch (e) {
      return '';
    }
    return '';
  }

  _isDirectAudioUrl(url) {
    return /\.(mp3|wav|ogg|m4a|aac|flac|opus)(\?.*)?$/i.test(url);
  }

  _syncTriggerStates() {
    const currentEmbed = this.activeShow ? this.activeShow.embed : '';
    document.querySelectorAll('[data-show-embed]').forEach((el) => {
      const isActive = Boolean(currentEmbed && el.dataset.showEmbed === currentEmbed);
      el.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      el.classList.toggle('is-playing', isActive);
    });
  }

  _showMediaError(message) {
    this._clearLoadTimer();
    const skeleton = this.querySelector('.global-player-skeleton');
    if (skeleton) skeleton.style.display = 'none';

    const embedContainer = this.querySelector('.global-player-embed');
    if (!embedContainer) return;

    const existingErr = embedContainer.querySelector('.global-player-error');
    if (existingErr) existingErr.remove();

    const errEl = document.createElement('div');
    errEl.className = 'global-player-error';
    errEl.setAttribute('role', 'alert');
    errEl.textContent = message;
    embedContainer.appendChild(errEl);
  }

  update() {
    this._clearLoadTimer();

    if (!this.activeShow) {
      this.style.display = 'none';
      this.setAttribute('aria-hidden', 'true');
      this.innerHTML = '';
      this._syncTriggerStates();
      return;
    }

    this.style.display = 'block';
    this.setAttribute('aria-hidden', 'false');
    const { embed, title, place, category } = this.activeShow;

    const safeTitle = this._esc(title);
    const safePlace = this._esc(place);
    const validUrl = this._sanitizeEmbedUrl(embed);
    const safeEmbed = this._esc(validUrl);
    const safeCategory = this._esc(category);

    let playerHtml = '';
    let hasIframe = false;
    let hasAudio = false;

    if (!validUrl) {
      playerHtml = `
        <div class="global-player-error" role="alert">
          Unable to load media: invalid or missing source URL.
        </div>`;
    } else if (this._isDirectAudioUrl(validUrl)) {
      hasAudio = true;
      playerHtml = `
        <div class="player">
          <audio
            controls
            autoplay
            preload="metadata"
            src="${safeEmbed}"
            aria-label="${safeTitle}"
            style="width: 100%;"
          ></audio>
        </div>`;
    } else if (validUrl.includes('youtube.com') || validUrl.includes('youtu.be')) {
      hasIframe = true;
      playerHtml = `
        <div class="player-video-wrapper">
          <iframe
            title="${safeTitle}"
            src="${safeEmbed}"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen
          ></iframe>
        </div>`;
    } else if (validUrl.includes('spotify.com') || safeCategory === 'playlists') {
      hasIframe = true;
      playerHtml = `
        <div class="player">
          <iframe
            title="${safeTitle}"
            src="${safeEmbed}"
            width="100%"
            height="152"
            frameborder="0"
            allowfullscreen=""
            allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
            loading="eager"
          ></iframe>
        </div>`;
    } else {
      hasIframe = true;
      playerHtml = `
        <div class="player">
          <iframe
            title="${safeTitle}"
            width="100%"
            height="120"
            frameborder="0"
            src="${safeEmbed}"
            loading="eager"
          ></iframe>
        </div>`;
    }

    const skeletonHtml = hasIframe
      ? '<div class="global-player-skeleton" aria-hidden="true"></div>'
      : '';

    this.innerHTML = `
      <div class="global-player-container active">
        <div class="global-player-header">
          <div class="global-player-info" aria-live="polite">
            <span class="global-player-title">${safeTitle}</span>
            <span class="global-player-subtitle">${safePlace}</span>
          </div>
          <button type="button" class="global-player-close" title="Close Player" aria-label="Close Player">✖</button>
        </div>
        <div class="global-player-embed">
          ${skeletonHtml}
          ${playerHtml}
        </div>
      </div>
    `;

    if (hasIframe) {
      const iframe = this.querySelector('iframe');
      const skeleton = this.querySelector('.global-player-skeleton');
      if (iframe && skeleton) {
        this._loadTimer = setTimeout(() => {
          skeleton.style.display = 'none';
        }, DJSM_IFRAME_LOAD_TIMEOUT_MS);

        iframe.addEventListener('load', () => {
          this._clearLoadTimer();
          skeleton.style.display = 'none';
        }, { once: true });

        iframe.addEventListener('error', () => {
          this._showMediaError('Failed to load embedded player.');
        }, { once: true });
      }
    }

    if (hasAudio) {
      const audio = this.querySelector('audio');
      if (audio) {
        audio.addEventListener('error', () => {
          this._showMediaError('Unable to play audio stream.');
        }, { once: true });
      }
    }

    const closeBtn = this.querySelector('.global-player-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        this.close();
      }, { once: true });
    }

    this._syncTriggerStates();
  }
}

// Registrar el Custom Element (solo si no está ya definido)
if (!customElements.get('global-player')) {
  customElements.define('global-player', GlobalPlayer);
}
