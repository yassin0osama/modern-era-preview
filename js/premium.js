(() => {
    'use strict';

    const ready = (fn) => {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn, { once: true });
        else fn();
    };

    ready(() => {
        document.body.classList.add('page-ready');

        // Scroll progress
        const progress = document.createElement('div');
        progress.className = 'site-scroll-progress';
        progress.setAttribute('aria-hidden', 'true');
        document.body.appendChild(progress);
        const updateProgress = () => {
            const total = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = total > 0 ? Math.min(1, window.scrollY / total) : 0;
            progress.style.transform = `scaleX(${ratio})`;
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress, { passive: true });

        // Mobile navigation without changing page content
        const header = document.getElementById('header');
        const nav = header?.querySelector('nav');
        const headerInner = header?.querySelector('.header-inner');
        if (header && nav && headerInner && !headerInner.querySelector('.mobile-menu-toggle')) {
            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'mobile-menu-toggle';
            toggle.setAttribute('aria-label', 'فتح القائمة');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.innerHTML = '<i class="fas fa-bars"></i>';
            headerInner.appendChild(toggle);

            // Swap the icon's class instead of replacing it: replacing the
            // tapped <i> detached it, so the outside-click handler below saw a
            // click "outside" the header and closed the menu immediately.
            const icon = toggle.querySelector('i');
            const closeMenu = () => {
                document.body.classList.remove('nav-open');
                toggle.setAttribute('aria-expanded', 'false');
                if (icon) icon.className = 'fas fa-bars';
            };
            toggle.addEventListener('click', () => {
                const isOpen = document.body.classList.toggle('nav-open');
                toggle.setAttribute('aria-expanded', String(isOpen));
                if (icon) icon.className = isOpen ? 'fas fa-times' : 'fas fa-bars';
            });
            nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
            document.addEventListener('click', (event) => {
                if (document.body.classList.contains('nav-open') && !event.composedPath().includes(header)) closeMenu();
            });
        }

        // Stagger reveal items
        document.querySelectorAll('.services-grid, .reviews-grid, .features-list, .gallery').forEach((group) => {
            Array.from(group.children).forEach((item, index) => item.style.setProperty('--reveal-index', String(index % 8)));
        });

        // Pointer glow for service cards
        if (window.matchMedia('(pointer:fine)').matches) {
            document.querySelectorAll('.service-card').forEach((card) => {
                card.addEventListener('pointermove', (event) => {
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', `${event.clientX - rect.left}px`);
                    card.style.setProperty('--my', `${event.clientY - rect.top}px`);
                });
            });
        }

        // Active navigation state on homepage
        const sectionLinks = Array.from(document.querySelectorAll('#header nav a[href^="#"]'));
        if (sectionLinks.length && 'IntersectionObserver' in window) {
            const linkMap = new Map(sectionLinks.map((link) => [link.getAttribute('href')?.slice(1), link]));
            const sectionObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    sectionLinks.forEach((link) => link.classList.remove('is-active'));
                    linkMap.get(entry.target.id)?.classList.add('is-active');
                });
            }, { rootMargin: '-38% 0px -52% 0px', threshold: 0 });
            document.querySelectorAll('main section[id], body > section[id]').forEach((section) => sectionObserver.observe(section));
        }

        // Cinematic hero parallax (desktop only)
        const hero = document.querySelector('.site-home .hero');
        const heroContent = hero?.querySelector('.hero-content');
        if (hero && heroContent && window.matchMedia('(pointer:fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            hero.addEventListener('pointermove', (event) => {
                const rect = hero.getBoundingClientRect();
                const x = (event.clientX - rect.left) / rect.width - 0.5;
                const y = (event.clientY - rect.top) / rect.height - 0.5;
                heroContent.style.transform = `translate3d(${x * 8}px, ${y * 6}px, 0)`;
            });
            hero.addEventListener('pointerleave', () => { heroContent.style.transform = ''; });
        }
    });
})();
