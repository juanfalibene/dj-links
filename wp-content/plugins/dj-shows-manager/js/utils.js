document.addEventListener('DOMContentLoaded', () => {
    // ─── Header Scroll Handler ───────────────────────────────────────────────
    let lastScrollY = window.scrollY;

    window.addEventListener('scroll', () => {
        const header = document.querySelector('.djsm-header-main');
        if (!header) return;

        const currentScrollY = window.scrollY;

        if (currentScrollY > lastScrollY && currentScrollY > 80) {
            header.classList.add('is-hidden');
        } else {
            header.classList.remove('is-hidden');
        }

        lastScrollY = currentScrollY;
    }, { passive: true });

    // ─── Gig Manager: Initializer ─────────────────────────────────────────────
    djsmInitGigSliderFeatures();
});

// Re-inicializar tras eventos AJAX o navegaciones dinámicas
window.addEventListener('djsm:page-ready', () => {
    djsmInitGigSliderFeatures();
});

// Delegación global en fase de captura para pestañas (evita conflictos con wpautop o re-renders)
document.addEventListener('click', (e) => {
    const tab = e.target.closest('.djsm-gigs-tab');
    if (!tab) return;
    e.preventDefault();

    const wrapper = tab.closest('.djsm-gigs-wrapper');
    if (!wrapper) return;

    const targetId = tab.getAttribute('data-target');
    if (!targetId) return;

    // Alternar estado activo en los botones de pestañas
    const allTabs = wrapper.querySelectorAll('.djsm-gigs-tab');
    allTabs.forEach(t => {
        const isActive = t === tab;
        t.classList.toggle('is-active', isActive);
        t.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    // Alternar visibilidad de los sliders
    const allSliders = wrapper.querySelectorAll('.djsm-gigs-slider');
    allSliders.forEach(s => {
        const isTarget = s.id === targetId;
        if (isTarget) {
            s.classList.add('is-active');
            s.style.setProperty('display', 'flex', 'important');
            s.setAttribute('aria-hidden', 'false');
        } else {
            s.classList.remove('is-active');
            s.style.setProperty('display', 'none', 'important');
            s.setAttribute('aria-hidden', 'true');
        }
    });

    // Actualizar el objetivo de las flechas prev/next
    const prevBtn = wrapper.querySelector('.djsm-gig-prev');
    const nextBtn = wrapper.querySelector('.djsm-gig-next');
    if (prevBtn) prevBtn.setAttribute('data-target', targetId);
    if (nextBtn) nextBtn.setAttribute('data-target', targetId);
}, true);

function djsmInitGigSliderFeatures() {
    // Drag to scroll
    const sliders = document.querySelectorAll('.djsm-gigs-slider');
    sliders.forEach(slider => {
        if (slider.dataset.gigDragInit) return;
        slider.dataset.gigDragInit = '1';

        let isDown = false;
        let startX, scrollLeft;

        slider.addEventListener('mousedown', (e) => {
            isDown = true;
            slider.classList.add('is-dragging');
            startX = e.pageX - slider.offsetLeft;
            scrollLeft = slider.scrollLeft;
        });
        slider.addEventListener('mouseleave', () => {
            isDown = false;
            slider.classList.remove('is-dragging');
        });
        slider.addEventListener('mouseup', () => {
            isDown = false;
            slider.classList.remove('is-dragging');
        });
        slider.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - slider.offsetLeft;
            const walk = (x - startX) * 1.4;
            slider.scrollLeft = scrollLeft - walk;
        });
    });

    // Flechas de navegación
    const navBtns = document.querySelectorAll('.djsm-gig-nav-btn');
    navBtns.forEach(btn => {
        if (btn.dataset.gigNavInit) return;
        btn.dataset.gigNavInit = '1';

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = btn.getAttribute('data-target');
            const slider = document.getElementById(targetId);
            if (!slider) return;
            const card = slider.querySelector('.djsm-gig-card');
            const step = card ? card.offsetWidth + 16 : 336;

            if (btn.classList.contains('djsm-gig-prev')) {
                slider.scrollBy({ left: -step, behavior: 'smooth' });
            } else {
                slider.scrollBy({ left: step, behavior: 'smooth' });
            }
        });
    });
}