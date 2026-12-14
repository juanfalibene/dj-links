/**
 * AJAX Navigation — SPA ligera para WordPress FSE
 *
 * FIXES aplicados (2026-08-20):
 *  - P4:  Protocolo estandarizado de init/destroy de scripts via DJSM_Cleanup_Registry
 *         y evento custom 'djsm:page-ready'.
 *  - P6:  Fix imágenes post-AJAX: loading="lazy" → "eager" antes de inyectar +
 *         requestAnimationFrame para forzar repintado de imágenes rotas.
 *  - P7:  Fix popstate hash — no recargar la página cuando solo cambia el hash;
 *         guardar `_lastLoadedPathname` tras cada carga exitosa.
 */

// ─── REGISTRO GLOBAL DE DESTRUCTORES ────────────────────────────────────────
// Módulos externos pueden registrar su función de cleanup aquí.
// initializePageScripts() los ejecutará al inicio de cada navegación.
window.DJSM_Cleanup_Registry = [];

document.addEventListener('DOMContentLoaded', () => {
  const contentContainerSelector = '.wp-site-blocks';

  // Guardar el pathname de la última página cargada (para el guard de hash en popstate)
  window._lastLoadedPathname = window.location.pathname;

  let currentAbortController = null;

  const findHashTarget = (hash) => {
    if (!hash || hash === '#') return null;
    const rawId = hash.slice(1);
    let decodedId = rawId;
    try {
      decodedId = decodeURIComponent(rawId);
    } catch (e) {
      // Keep rawId if malformed URI component
    }
    const byId = document.getElementById(decodedId);
    if (byId) return byId;
    try {
      return document.querySelector(hash);
    } catch (e) {
      return null;
    }
  };

  // ─── CARGA DE PÁGINA VÍA FETCH ───────────────────────────────────────────
  const loadPage = async (url) => {
    if (currentAbortController) {
      currentAbortController.abort();
    }
    const controller = new AbortController();
    currentAbortController = controller;

    try {
      document.body.classList.add('page-loading');
      document.documentElement.classList.remove('has-modal-open');

      const response = await fetch(url, { signal: controller.signal });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);

      const contentType = response.headers.get('content-type') || '';
      if (contentType && !contentType.includes('text/html')) {
        window.location.href = url;
        return;
      }

      const html = await response.text();
      if (controller.signal.aborted) return;

      const parser = new DOMParser();
      const newDoc = parser.parseFromString(html, 'text/html');

      const currentContainer = document.querySelector(contentContainerSelector);
      const newContainer     = newDoc.querySelector(contentContainerSelector);

      if (currentContainer && newContainer) {
        const origin = window.location.origin;

        // ── P6 FIX: Cambiar loading="lazy" a "eager" ANTES de inyectar ─────
        // El browser no re-evalúa la visibilidad de lazy images tras innerHTML swap.
        newContainer.querySelectorAll('img[loading="lazy"]').forEach(img => {
          img.setAttribute('loading', 'eager');
        });

        // ── P6 FIX: Asegurar que srcset tiene URLs absolutas ───────────────
        newContainer.querySelectorAll('img[srcset]').forEach(img => {
          const srcset = img.getAttribute('srcset');
          if (srcset && !srcset.includes(origin)) {
            const resolved = srcset.split(',').map(entry => {
              const parts = entry.trim().split(/\s+/);
              if (parts[0] && !parts[0].startsWith('http') && !parts[0].startsWith('//')) {
                parts[0] = new URL(parts[0], origin + '/').href;
              }
              return parts.join(' ');
            }).join(', ');
            img.setAttribute('srcset', resolved);
          }
        });

        // ── Resolver src relativo de imágenes ─────────────────────────────
        newContainer.querySelectorAll('img[src]').forEach(img => {
          const src = img.getAttribute('src');
          if (src && !src.startsWith('http') && !src.startsWith('//') && !src.startsWith('data:')) {
            img.setAttribute('src', new URL(src, origin + '/').href);
          }
        });

        // ── Resolver src relativo de videos ───────────────────────────────
        newContainer.querySelectorAll('video[src]').forEach(video => {
          const src = video.getAttribute('src');
          if (src && !src.startsWith('http') && !src.startsWith('//')) {
            video.setAttribute('src', new URL(src, origin + '/').href);
          }
        });

        // ── Resolver background-image en style="" inline ───────────────────
        newContainer.querySelectorAll('[style]').forEach(el => {
          const style = el.getAttribute('style');
          if (style && style.includes('url(')) {
            el.setAttribute('style', style.replace(
              /url\(["']?((?!https?:\/\/|\/\/|data:)[^)"']+)["']?\)/g,
              (match, p1) => `url(${new URL(p1, origin + '/').href})`
            ));
          }
        });

        // ── INYECCIÓN ─────────────────────────────────────────────────────
        currentContainer.innerHTML = newContainer.innerHTML;

        // Actualizar título y clases del body
        document.title       = newDoc.title;
        document.body.className = newDoc.body.className;

        // ── Sincronizar stylesheets y etiquetas <style> del <head> ───────────
        // Asegura que estilos de bloques Gutenberg, temas y plantillas específicas se carguen al navegar
        const currentLinks = new Set(Array.from(document.querySelectorAll('head link[rel="stylesheet"]')).map(l => l.href));
        newDoc.querySelectorAll('head link[rel="stylesheet"]').forEach(link => {
          if (link.href && !currentLinks.has(link.href)) {
            const newLink = document.createElement('link');
            newLink.rel = 'stylesheet';
            newLink.href = link.href;
            if (link.id) newLink.id = link.id;
            document.head.appendChild(newLink);
          }
        });

        newDoc.querySelectorAll('head style').forEach(style => {
          if (style.id) {
            const existing = document.querySelector(`head style#${CSS.escape(style.id)}`);
            if (existing) {
              existing.textContent = style.textContent;
            } else {
              document.head.appendChild(style.cloneNode(true));
            }
          }
        });

        // ── Sincronizar estilo custom de autor (<style id="djsm-author-custom-theme">) ─────
        const newAuthorStyle = newDoc.querySelector('#djsm-author-custom-theme');
        const currentAuthorStyle = document.querySelector('#djsm-author-custom-theme');

        if (newAuthorStyle) {
          if (currentAuthorStyle) {
            currentAuthorStyle.textContent = newAuthorStyle.textContent;
          } else {
            document.head.appendChild(newAuthorStyle.cloneNode(true));
          }
        } else if (currentAuthorStyle) {
          currentAuthorStyle.remove();
        }

        // ── Re-evaluar y reproducir videos <video> con autoplay ───────────
        currentContainer.querySelectorAll('video').forEach(video => {
          if (video.hasAttribute('autoplay')) {
            video.muted = true;
            try {
              video.load();
              const playPromise = video.play();
              if (playPromise !== undefined) {
                playPromise.catch(err => console.warn('[DJSM] Video autoplay warning:', err));
              }
            } catch (e) {
              console.warn('[DJSM] Video reload error:', e);
            }
          }
        });


        // ── P6 FIX: Forzar recarga de imágenes que el browser insertó sin cargar ─
        requestAnimationFrame(() => {
          currentContainer.querySelectorAll('img').forEach(img => {
            if (!img.complete || img.naturalHeight === 0) {
              const currentSrc = img.src;
              if (currentSrc) {
                img.src = '';
                requestAnimationFrame(() => { img.src = currentSrc; });
              }
            }
          });
        });

        // ── Scroll al top ─────────────────────────────────────────────────
        window.scrollTo({ top: 0, behavior: 'instant' });

        // ── P7 FIX: Guardar el pathname de esta carga exitosa ─────────────
        window._lastLoadedPathname = new URL(url, window.location.origin).pathname;

        // ── P4: Re-inicializar scripts del nuevo contenido ────────────────
        initializePageScripts();
      }
    } catch (error) {
      if (error && error.name === 'AbortError') {
        return;
      }
      console.error('Navegación AJAX fallida:', error);
      // Fallback: recarga tradicional si algo falla
      window.location.href = url;
    } finally {
      if (currentAbortController === controller) {
        currentAbortController = null;
        document.body.classList.remove('page-loading');
      }
    }
  };

  // ─── INTERCEPTAR CLICKS EN ENLACES ──────────────────────────────────────
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
      return;
    }

    const link = e.target.closest('a');
    if (!link) return;

    // Los triggers de reproducción los maneja el listener de [data-show-embed]
    if (link.hasAttribute('data-show-embed')) return;

    const href = link.getAttribute('href');
    if (!href) return;

    // Ignorar anclas puras (#seccion) — el browser ya las maneja
    if (href.startsWith('#')) return;

    let url;
    try {
      url = new URL(link.href, window.location.href);
    } catch (err) {
      return;
    }
    const isInternal = url.origin === window.location.origin;

    if (!isInternal) return;

    // ── CASO 1: Enlace con hash ────────────────────────────────────────────
    if (url.hash) {
      const currentPath = window.location.pathname.replace(/\/$/, '');
      const targetPath  = url.pathname.replace(/\/$/, '');
      const samePath    = currentPath === targetPath;

      if (samePath) {
        // Mismo pathname: solo scroll suave al ancla
        e.preventDefault();
        const target = findHashTarget(url.hash);
        if (target) {
          target.scrollIntoView({ behavior: 'smooth' });
          // Solo actualizar el hash si cambió (evita duplicar historial)
          if (window.location.hash !== url.hash) {
            history.pushState(null, '', url.hash);
          }
        }
        return;
      }

      // Pathname distinto + hash: cargar la nueva página y luego scrollar
      e.preventDefault();
      history.pushState(null, '', url.pathname + url.search + url.hash);
      loadPage(url.href).then(() => {
        requestAnimationFrame(() => {
          setTimeout(() => {
            const target = findHashTarget(url.hash);
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }, 60);
        });
      });
      return;
    }

    // ── CASO 2: Enlace especial — dejar que el navegador lo maneje ─────────
    const isSpecial =
      link.getAttribute('target') === '_blank' ||
      link.hasAttribute('download') ||
      url.pathname.startsWith('/wp-admin') ||
      url.pathname.startsWith('/wp-login') ||
      url.pathname.includes('/wp-login.php') ||
      url.pathname.includes('/wp-json');

    if (!isSpecial) {
      // ── CASO 3: Navegación AJAX normal ────────────────────────────────────
      e.preventDefault();
      history.pushState(null, '', url.pathname + url.search);
      loadPage(url.href);
    }
  });

  // ─── BOTÓN ATRÁS / ADELANTE DEL NAVEGADOR ───────────────────────────────
  window.addEventListener('popstate', () => {
    const currentUrl  = new URL(window.location.href);
    const currentPath = currentUrl.pathname;

    // P7 FIX: Si solo cambió el hash (mismo pathname que la última carga),
    // hacer scroll sin recargar la página completa.
    if (
      currentUrl.hash &&
      currentPath.replace(/\/$/, '') === (window._lastLoadedPathname || '').replace(/\/$/, '')
    ) {
      const target = findHashTarget(currentUrl.hash);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
        return;
      }
    }

    loadPage(window.location.href);
  });

  // ─── DELEGACIÓN GLOBAL: MÓVIL MENU TOGGLE (HAMBURGUESA Y CIERRE) ─────────
  // Asegura funcionamiento continuo del menú móvil a través de navegaciones SPA
  const closeMobileMenu = (navContainer, headerMain, returnFocus = false) => {
    if (navContainer) {
      navContainer.classList.remove('is-menu-open', 'has-modal-open');
      navContainer.setAttribute('aria-hidden', 'true');
      document.documentElement.classList.remove('has-modal-open');
      const openBtn = navContainer.closest('.wp-block-navigation')?.querySelector('.wp-block-navigation__responsive-container-open');
      if (openBtn) {
        openBtn.setAttribute('aria-expanded', 'false');
        if (returnFocus) openBtn.focus();
      }
    }
    if (headerMain) {
      headerMain.classList.remove('has-mobile-menu-open');
    }
  };

  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('.wp-block-navigation__responsive-container-open');
    if (openBtn) {
      e.preventDefault();
      const navContainer = openBtn.closest('.wp-block-navigation')?.querySelector('.wp-block-navigation__responsive-container');
      const headerMain = openBtn.closest('.djsm-header-main');
      openBtn.setAttribute('aria-expanded', 'true');
      if (navContainer) {
        navContainer.classList.add('is-menu-open', 'has-modal-open');
        navContainer.setAttribute('aria-hidden', 'false');
        document.documentElement.classList.add('has-modal-open');
        const closeTarget = navContainer.querySelector('.wp-block-navigation__responsive-container-close');
        if (closeTarget) closeTarget.focus();
      }
      if (headerMain) {
        headerMain.classList.add('has-mobile-menu-open');
      }
      return;
    }

    const closeBtn = e.target.closest('.wp-block-navigation__responsive-container-close');
    if (closeBtn) {
      e.preventDefault();
      const navContainer = closeBtn.closest('.wp-block-navigation__responsive-container');
      const headerMain = closeBtn.closest('.djsm-header-main') || document.querySelector('.djsm-header-main');
      closeMobileMenu(navContainer, headerMain, true);
      return;
    }

    // Al hacer clic en un enlace del menú móvil, cerrar el overlay automáticamente
    const navLink = e.target.closest('.wp-block-navigation__responsive-container.is-menu-open a');
    if (navLink) {
      const navContainer = navLink.closest('.wp-block-navigation__responsive-container');
      const headerMain = navLink.closest('.djsm-header-main') || document.querySelector('.djsm-header-main');
      closeMobileMenu(navContainer, headerMain, false);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const openNav = document.querySelector('.wp-block-navigation__responsive-container.is-menu-open');
    if (openNav) {
      const headerMain = openNav.closest('.djsm-header-main') || document.querySelector('.djsm-header-main');
      closeMobileMenu(openNav, headerMain, true);
      return;
    }
    const expandedBtn = document.querySelector('.wp-block-navigation__responsive-container-open[aria-expanded="true"]');
    if (expandedBtn) {
      const navContainer = expandedBtn.closest('.wp-block-navigation')?.querySelector('.wp-block-navigation__responsive-container');
      const headerMain = expandedBtn.closest('.djsm-header-main') || document.querySelector('.djsm-header-main');
      closeMobileMenu(navContainer, headerMain, false);
    }
  }, true);

  // ─── P4: RE-INICIALIZAR SCRIPTS DESPUÉS DE CADA CARGA AJAX ─────────────
  function initializePageScripts() {
    // 1. Ejecutar todos los destructores del ciclo anterior
    if (window.DJSM_Cleanup_Registry && window.DJSM_Cleanup_Registry.length > 0) {
      window.DJSM_Cleanup_Registry.forEach(fn => {
        try { fn(); } catch (err) { console.warn('[DJSM] Cleanup error:', err); }
      });
      window.DJSM_Cleanup_Registry = [];
    }

    // 2. Re-inicializar el módulo de búsqueda si está disponible
    if (typeof DJSM_Search !== 'undefined' && typeof DJSM_Search.init === 'function') {
      DJSM_Search.init();
      // Registrar su destructor para el próximo ciclo de navegación
      if (typeof DJSM_Search.destroy === 'function') {
        window.DJSM_Cleanup_Registry.push(() => DJSM_Search.destroy());
      }
    }

    // 3. Disparar evento custom para que otros módulos puedan re-inicializarse
    document.dispatchEvent(new CustomEvent('djsm:page-ready', {
      bubbles: false,
      detail: { url: window.location.href }
    }));
  }

  // ─── DELEGACIÓN DE EVENTOS: BOTONES DE PLAY ─────────────────────────────
  // Delegación a nivel documento para que funcione con contenido inyectado por AJAX.
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-show-embed]');
    if (!btn) return;

    // Evitar que el click en la imagen/título navegue si está en un <a href="#">
    e.preventDefault();

    const event = new CustomEvent('play-show', {
      detail: {
        title:    btn.dataset.showTitle    || btn.innerText || 'DJ Show',
        place:    btn.dataset.showPlace    || '',
        embed:    btn.dataset.showEmbed,
        category: btn.dataset.showCategory || ''
      }
    });

    window.dispatchEvent(event);
  });
});
