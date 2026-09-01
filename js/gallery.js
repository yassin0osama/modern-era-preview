/**
 * Gallery & Lightbox JavaScript
 * ------------------------------
 * Dynamic gallery loading, lightbox with keyboard/touch/swipe support,
 * hero slideshow, and partners marquee.
 */

(function() {
    'use strict';

    // ═══════════════════════════════════════════
    // GALLERY LOADER - Dynamic image loading from API
    // ═══════════════════════════════════════════
    async function loadGallery(container, category) {
        if (!container || !category) return;

        try {
            const response = await fetch(`/api/get-images?category=${encodeURIComponent(category)}`);
            const data = await response.json();

            if (!data.success || !data.images || data.images.length === 0) {
                // Show empty state
                container.innerHTML = `
                    <div class="gallery-empty" style="grid-column:1/-1;">
                        <div class="gallery-empty-inner">
                            <i class="fas fa-images"></i>
                            <p>لا توجد صور في هذا المعرض بعد.</p>
                        </div>
                    </div>`;
                return;
            }

            // Generate gallery HTML
            let html = '';
            data.images.forEach((img, index) => {
                html += `
                    <div class="gallery-item" data-index="${index}" data-filename="${escapeHtml(img.filename)}" data-src="${escapeHtml(img.url)}">
                        <div class="gallery-item-inner">
                            <img src="${escapeHtml(img.url)}" 
                                 alt="${escapeHtml(img.alt)}" 
                                 loading="lazy" 
                                 class="gallery-img">
                            <div class="gallery-overlay">
                                <div class="gallery-overlay-content">
                                    <button class="gallery-view-btn" aria-label="عرض الصورة">
                                        <i class="fas fa-expand"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });

            container.innerHTML = html;

            // Attach lightbox events
            attachLightbox(container, data.images);

        } catch (err) {
            console.error('Failed to load gallery:', err);
            container.innerHTML = `
                <div class="gallery-empty" style="grid-column:1/-1;">
                    <div class="gallery-empty-inner">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>تعذر تحميل الصور. يرجى تحديث الصفحة.</p>
                    </div>
                </div>`;
        }
    }

    // ═══════════════════════════════════════════
    // LIGHTBOX
    // ═══════════════════════════════════════════
    let currentLightbox = null;
    let currentImages = [];
    let currentIndex = 0;
    let touchStartX = 0;
    let touchStartY = 0;

    function attachLightbox(container, images) {
        currentImages = images;

        container.querySelectorAll('.gallery-item').forEach(item => {
            item.addEventListener('click', (e) => {
                // Don't open if clicking the button directly (it's handled)
                const index = parseInt(item.dataset.index, 10);
                openLightbox(index);
            });
        });

        container.querySelectorAll('.gallery-view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const item = btn.closest('.gallery-item');
                const index = parseInt(item.dataset.index, 10);
                openLightbox(index);
            });
        });
    }

    function openLightbox(index) {
        currentIndex = index;

        // Create lightbox if not exists
        let lightbox = document.getElementById('global-lightbox');
        if (!lightbox) {
            lightbox = document.createElement('div');
            lightbox.id = 'global-lightbox';
            lightbox.className = 'lightbox';
            lightbox.setAttribute('role', 'dialog');
            lightbox.setAttribute('aria-modal', 'true');
            lightbox.setAttribute('aria-label', 'عارض الصور');
            lightbox.innerHTML = `
                <button class="lightbox-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
                <button class="lightbox-nav lightbox-prev" aria-label="الصورة السابقة"><i class="fas fa-chevron-right"></i></button>
                <button class="lightbox-nav lightbox-next" aria-label="الصورة التالية"><i class="fas fa-chevron-left"></i></button>
                <div class="lightbox-content">
                    <img src="" alt="" class="lightbox-img" loading="eager">
                    <div class="lightbox-loading"><div class="spinner"></div></div>
                </div>
                <div class="lightbox-info">
                    <span class="lightbox-counter"></span>
                    <span class="lightbox-filename"></span>
                </div>
                <div class="lightbox-thumbnails"></div>
                <div class="lightbox-backdrop"></div>
            `;
            document.body.appendChild(lightbox);

            // Event listeners
            lightbox.querySelector('.lightbox-close').addEventListener('click', closeLightbox);
            lightbox.querySelector('.lightbox-backdrop').addEventListener('click', closeLightbox);
            lightbox.querySelector('.lightbox-prev').addEventListener('click', () => navigateLightbox(-1));
            lightbox.querySelector('.lightbox-next').addEventListener('click', () => navigateLightbox(1));

            // Keyboard navigation
            document.addEventListener('keydown', handleLightboxKey);

            // Touch/Swipe
            lightbox.addEventListener('touchstart', handleTouchStart, { passive: true });
            lightbox.addEventListener('touchend', handleTouchEnd, { passive: true });
        }

        currentLightbox = lightbox;

        const hasMultipleImages = currentImages.length > 1;
        lightbox.querySelector('.lightbox-prev').hidden = !hasMultipleImages;
        lightbox.querySelector('.lightbox-next').hidden = !hasMultipleImages;
        lightbox.querySelector('.lightbox-thumbnails').hidden = !hasMultipleImages;

        updateLightboxContent();
        buildLightboxThumbnails();

        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Preload adjacent images
        preloadAdjacent(index);
    }


    // Public entry point used by other page components, such as customer
    // review photos, while reusing the same in-site lightbox experience.
    window.openSiteLightbox = function(images, index = 0) {
        if (!Array.isArray(images)) return;

        const normalizedImages = images
            .filter((img) => img && typeof img.url === 'string' && img.url.trim() !== '')
            .map((img) => ({
                url: img.url,
                alt: img.alt || '',
                filename: img.filename || '',
            }));

        if (!normalizedImages.length) return;

        currentImages = normalizedImages;
        const safeIndex = Number.isInteger(index) ? index : parseInt(index, 10) || 0;
        openLightbox(Math.min(Math.max(safeIndex, 0), currentImages.length - 1));
    };

    function closeLightbox() {
        if (currentLightbox) {
            currentLightbox.classList.remove('active');
            document.body.style.overflow = '';
            currentLightbox = null;
        }
    }

    function navigateLightbox(direction) {
        if (currentImages.length === 0) return;

        currentIndex = (currentIndex + direction + currentImages.length) % currentImages.length;
        updateLightboxContent();
        updateActiveThumbnail();
        preloadAdjacent(currentIndex);
    }

    function updateLightboxContent() {
        if (!currentLightbox || currentImages.length === 0) return;

        const img = currentImages[currentIndex];
        const lbImg = currentLightbox.querySelector('.lightbox-img');
        const counter = currentLightbox.querySelector('.lightbox-counter');
        const filename = currentLightbox.querySelector('.lightbox-filename');

        // Show loading state
        lbImg.classList.remove('loaded');
        currentLightbox.classList.add('loading');

        // Load image
        const tempImg = new Image();
        tempImg.onload = () => {
            lbImg.src = img.url;
            lbImg.alt = img.alt || '';
            lbImg.classList.add('loaded');
            currentLightbox.classList.remove('loading');
        };
        tempImg.src = img.url;

        // Update info
        counter.textContent = `${currentIndex + 1} / ${currentImages.length}`;
        filename.textContent = img.filename || '';
    }

    function buildLightboxThumbnails() {
        if (!currentLightbox) return;

        const thumbsContainer = currentLightbox.querySelector('.lightbox-thumbnails');
        let html = '';

        currentImages.forEach((img, i) => {
            html += `
                <div class="lb-thumb ${i === currentIndex ? 'active' : ''}" data-index="${i}">
                    <img src="${escapeHtml(img.url)}" alt="" loading="lazy">
                </div>`;
        });

        thumbsContainer.innerHTML = html;

        thumbsContainer.querySelectorAll('.lb-thumb').forEach(thumb => {
            thumb.addEventListener('click', () => {
                currentIndex = parseInt(thumb.dataset.index, 10);
                updateLightboxContent();
                updateActiveThumbnail();
                preloadAdjacent(currentIndex);
            });
        });
    }

    function updateActiveThumbnail() {
        if (!currentLightbox) return;
        currentLightbox.querySelectorAll('.lb-thumb').forEach((thumb, i) => {
            thumb.classList.toggle('active', i === currentIndex);
        });

        // Scroll thumbnail into view
        const activeThumb = currentLightbox.querySelector('.lb-thumb.active');
        if (activeThumb) {
            activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }

    function preloadAdjacent(index) {
        const preloadIndexes = [
            (index - 1 + currentImages.length) % currentImages.length,
            (index + 1) % currentImages.length,
        ];

        preloadIndexes.forEach(i => {
            const img = new Image();
            img.src = currentImages[i].url;
        });
    }

    function handleLightboxKey(e) {
        if (!currentLightbox) return;

        switch (e.key) {
            case 'Escape':
                closeLightbox();
                break;
            case 'ArrowRight':
            case 'ArrowUp':
                e.preventDefault();
                navigateLightbox(1);
                break;
            case 'ArrowLeft':
            case 'ArrowDown':
                e.preventDefault();
                navigateLightbox(-1);
                break;
            case 'Home':
                e.preventDefault();
                currentIndex = 0;
                updateLightboxContent();
                updateActiveThumbnail();
                break;
            case 'End':
                e.preventDefault();
                currentIndex = currentImages.length - 1;
                updateLightboxContent();
                updateActiveThumbnail();
                break;
        }
    }

    function handleTouchStart(e) {
        touchStartX = e.changedTouches[0].screenX;
        touchStartY = e.changedTouches[0].screenY;
    }

    function handleTouchEnd(e) {
        if (!currentLightbox) return;

        const touchEndX = e.changedTouches[0].screenX;
        const touchEndY = e.changedTouches[0].screenY;

        const diffX = touchStartX - touchEndX;
        const diffY = touchStartY - touchEndY;

        // Only handle horizontal swipes
        if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
            if (diffX > 0) {
                navigateLightbox(1); // Swipe left → next
            } else {
                navigateLightbox(-1); // Swipe right → prev
            }
        }
    }

    // ═══════════════════════════════════════════
    // HERO SLIDESHOW
    // ═══════════════════════════════════════════
    function initHeroSlideshow() {
        const slideshow = document.querySelector('.hero-slideshow');
        if (!slideshow) return;

        const slides = slideshow.querySelectorAll('.hero-slide');
        const dots = slideshow.querySelectorAll('.hero-dot');
        if (slides.length <= 1) return;

        let currentSlide = 0;
        let autoplayInterval;

        function showSlide(index) {
            slides.forEach((slide, i) => {
                slide.classList.toggle('active', i === index);
            });
            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === index);
            });
            currentSlide = index;
        }

        function nextSlide() {
            showSlide((currentSlide + 1) % slides.length);
        }

        // Dot click handlers
        dots.forEach((dot, i) => {
            dot.addEventListener('click', () => {
                showSlide(i);
                resetAutoplay();
            });
        });

        // Autoplay
        function startAutoplay() {
            autoplayInterval = setInterval(nextSlide, 5000);
        }

        function resetAutoplay() {
            clearInterval(autoplayInterval);
            startAutoplay();
        }

        startAutoplay();

        // Pause on hover
        slideshow.addEventListener('mouseenter', () => clearInterval(autoplayInterval));
        slideshow.addEventListener('mouseleave', startAutoplay);
    }

    // ═══════════════════════════════════════════
    // PARTNERS MARQUEE
    // ═══════════════════════════════════════════
    function initPartnersMarquee() {
        const strip = document.querySelector('.partners-strip');
        const track = document.querySelector('.partners-track');
        if (!strip || !track || track.dataset.marqueeReady === 'true') return;

        const originalSlides = Array.from(track.querySelectorAll('.partner-slide'));
        if (originalSlides.length === 0) return;

        track.dataset.marqueeReady = 'true';
        strip.style.direction = 'ltr';
        track.style.direction = 'ltr';

        const styleId = 'partners-marquee-style';
        let resizeTimer = null;

        const buildSeamlessLoop = () => {
            // Remove only copies created by this script, while preserving the
            // original logos and their exact order from the dashboard.
            track.querySelectorAll('[data-marquee-clone="true"]').forEach((clone) => clone.remove());

            const originalWidth = originalSlides.reduce(
                (width, slide) => width + slide.getBoundingClientRect().width,
                0
            );

            if (originalWidth <= 0) return;

            // Repeat the complete logo set enough times to cover the viewport
            // plus one full cycle. This keeps the first logo directly beside
            // the last logo at all times, even on very wide screens.
            const copiesNeeded = Math.max(
                2,
                Math.ceil((strip.clientWidth + originalWidth) / originalWidth)
            );

            for (let copyIndex = 1; copyIndex < copiesNeeded; copyIndex += 1) {
                originalSlides.forEach((slide) => {
                    const clone = slide.cloneNode(true);
                    clone.dataset.marqueeClone = 'true';
                    clone.setAttribute('aria-hidden', 'true');
                    track.appendChild(clone);
                });
            }

            const speed = 125; // pixels per second
            const duration = Math.max(originalWidth / speed, 6);

            let styleTag = document.getElementById(styleId);
            if (!styleTag) {
                styleTag = document.createElement('style');
                styleTag.id = styleId;
                document.head.appendChild(styleTag);
            }

            styleTag.textContent = `
                @keyframes partnersMarquee {
                    from { transform: translate3d(0, 0, 0); }
                    to { transform: translate3d(-${originalWidth}px, 0, 0); }
                }
                .partners-track {
                    animation: partnersMarquee ${duration.toFixed(2)}s linear infinite;
                    backface-visibility: hidden;
                }
                .partners-strip:hover .partners-track {
                    animation-play-state: paused;
                }
            `;

            // Restart cleanly after rebuilding on resize.
            track.style.animation = 'none';
            void track.offsetWidth;
            track.style.animation = '';
        };

        window.requestAnimationFrame(buildSeamlessLoop);
        window.addEventListener('load', buildSeamlessLoop, { once: true });
        window.addEventListener('resize', () => {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(buildSeamlessLoop, 150);
        });
    }

    // ═══════════════════════════════════════════
    // HEADER SCROLL EFFECT
    // ═══════════════════════════════════════════
    function initHeaderScroll() {
        const header = document.getElementById('header');
        if (!header) return;

        let ticking = false;
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    header.classList.toggle('scrolled', window.scrollY > 30);
                    ticking = false;
                });
                ticking = true;
            }
        });

        header.classList.toggle('scrolled', window.scrollY > 30);
    }

    // ═══════════════════════════════════════════
    // SMOOTH SCROLL
    // ═══════════════════════════════════════════
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(a => {
            a.addEventListener('click', e => {
                const target = document.querySelector(a.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }

    // ═══════════════════════════════════════════
    // REVEAL ON SCROLL
    // ═══════════════════════════════════════════
    function initRevealOnScroll() {
        const reveals = document.querySelectorAll('.reveal');
        if (reveals.length === 0) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    setTimeout(() => entry.target.classList.add('visible'), i * 80);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });

        reveals.forEach(el => observer.observe(el));
    }

    // ═══════════════════════════════════════════
    // HERO PARALLAX
    // ═══════════════════════════════════════════
    function initHeroParallax() {
        const heroBg = document.getElementById('heroBg');
        if (!heroBg) return;

        let ticking = false;
        window.addEventListener('scroll', () => {
            if (!ticking && window.innerWidth > 768) {
                window.requestAnimationFrame(() => {
                    heroBg.style.transform = `scale(1.05) translateY(${window.scrollY * 0.25}px)`;
                    ticking = false;
                });
                ticking = true;
            }
        });
    }

    // ═══════════════════════════════════════════
    // UTILITY
    // ═══════════════════════════════════════════
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ═══════════════════════════════════════════
    // INITIALIZATION
    // ═══════════════════════════════════════════
    function init() {
        // Core features
        initHeaderScroll();
        initSmoothScroll();
        initRevealOnScroll();
        initHeroParallax();
        initHeroSlideshow();
        initPartnersMarquee();

        // Dynamic galleries
        document.querySelectorAll('[data-gallery-category]').forEach(container => {
            const category = container.dataset.galleryCategory;
            loadGallery(container, category);
        });
    }

    // Run when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
