import { initNav } from './nav';
import { initPublicForms } from './public-forms';
import { initHotelGalleries } from './hotel-gallery';
import { initBackToTop } from './back-to-top';
import { initContactModals } from './contact-modal';
import { initBlogRails } from './blog-carousel';
import { initTourDetail } from './tour-detail';
import { initToc } from './toc';
import { initCollectionFilter } from './collection-filter';
import { initHeroVideo } from './hero-video';

initHeroVideo();

function initLightweightReveals() {
    const els = document.querySelectorAll('[data-reveal], [data-reveal-stagger] > *');
    if (!els.length) return;

    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach((el) => {
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                el.style.transition = 'opacity 0.4s ease-out, transform 0.4s ease-out';
                el.style.opacity = '1';
                el.style.transform = 'none';
                observer.unobserve(el);
            });
        },
        { rootMargin: '0px 0px -40px 0px', threshold: 0.05 }
    );

    els.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.95) {
            el.style.opacity = '1';
            el.style.transform = 'none';
        } else {
            observer.observe(el);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.classList.remove('no-js');
    initNav();
    initPublicForms();
    initHotelGalleries();
    initBackToTop();
    initContactModals();
    initBlogRails();
    initTourDetail();
    initToc();
    initCollectionFilter();

    if (document.getElementById('ae-preloader')) {
        import('./preloader').then(({ initPreloader }) => initPreloader());
    }

    // En móviles (< 768px) evitamos cargar/ejecutar GSAP para mantener TBT ~0ms.
    // En escritorio diferimos GSAP hasta después del primer pintado / load.
    const isDesktop = window.matchMedia('(min-width: 768px)').matches;
    if (!isDesktop) {
        initLightweightReveals();
    } else {
        const bootGsap = () => import('./animations').then(({ initAnimations }) => initAnimations());
        if (document.readyState === 'complete') {
            setTimeout(bootGsap, 80);
        } else {
            window.addEventListener('load', () => setTimeout(bootGsap, 80), { once: true });
        }
    }
});
