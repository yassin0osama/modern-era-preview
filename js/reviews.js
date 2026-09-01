/**
 * Public Review Submission Widget
 * --------------------------------
 * Handles the "شاركنا رأيك" modal on the homepage:
 *   - opening/closing the modal
 *   - picking photos (click or drag & drop), with an in-memory preview list
 *   - removing a single photo, or clearing all of them, before submitting
 *   - submitting the form (name, phone, message, photos) via fetch
 */

(function () {
    'use strict';

    const config = window.reviewConfig || {};
    const SUBMIT_URL = config.submitUrl || '/api/reviews';
    const MAX_FILE_SIZE = config.maxFileSize || 10 * 1024 * 1024;
    const MAX_FILES = config.maxFiles || 6;
    const ALLOWED_TYPES = config.allowedTypes || ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    const overlay = document.getElementById('reviewModalOverlay');
    const openBtn = document.getElementById('openReviewModalBtn');
    const closeBtn = document.getElementById('reviewModalClose');
    const form = document.getElementById('reviewForm');
    const formWrap = document.getElementById('reviewFormWrap');
    const successWrap = document.getElementById('reviewFormSuccess');
    const errorBox = document.getElementById('reviewFormError');
    const submitBtn = document.getElementById('reviewSubmitBtn');

    const photoZone = document.getElementById('reviewPhotoZone');
    const photoInput = document.getElementById('reviewPhotoInput');
    const photoPreviews = document.getElementById('reviewPhotoPreviews');
    const photoCount = document.getElementById('reviewPhotoCount');
    const clearAllBtn = document.getElementById('reviewClearAllBtn');

    if (!overlay || !form) return; // Safety guard if markup isn't present

    // In-memory list of selected photo Files (kept in sync with the
    // hidden <input type="file"> via a DataTransfer buffer so the real
    // form submission still carries the right files).
    let selectedPhotos = [];

    // ─── Modal open/close ───
    function openReviewModal() {
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeReviewModal() {
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (openBtn) openBtn.addEventListener('click', openReviewModal);
    if (closeBtn) closeBtn.addEventListener('click', closeReviewModal);
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closeReviewModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && overlay.classList.contains('active')) closeReviewModal();
    });

    // ─── Helpers ───
    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }

    function hideError() {
        errorBox.style.display = 'none';
        errorBox.textContent = '';
    }

    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    // Rebuild the real <input type="file"> from our in-memory array so the
    // browser's native FormData submission picks up exactly what's shown.
    function syncFileInput() {
        const dt = new DataTransfer();
        selectedPhotos.forEach((file) => dt.items.add(file));
        photoInput.files = dt.files;
    }

    function renderPreviews() {
        photoPreviews.innerHTML = '';

        selectedPhotos.forEach((file, index) => {
            const url = URL.createObjectURL(file);
            const thumb = document.createElement('div');
            thumb.className = 'review-photo-thumb';
            thumb.innerHTML = `
                <img src="${url}" alt="معاينة الصورة">
                <button type="button" class="remove-photo-btn" data-index="${index}" title="حذف الصورة">
                    <i class="fas fa-times"></i>
                </button>
            `;
            photoPreviews.appendChild(thumb);
        });

        photoCount.textContent = selectedPhotos.length
            ? `${selectedPhotos.length} من ${MAX_FILES} صور مختارة`
            : '';
        clearAllBtn.style.display = selectedPhotos.length ? 'inline-flex' : 'none';

        // Wire up the per-photo delete buttons (re-created each render)
        photoPreviews.querySelectorAll('.remove-photo-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = parseInt(btn.dataset.index, 10);
                selectedPhotos.splice(idx, 1);
                syncFileInput();
                renderPreviews();
            });
        });
    }

    function addFiles(fileList) {
        hideError();
        const incoming = Array.from(fileList || []);

        for (const file of incoming) {
            if (selectedPhotos.length >= MAX_FILES) {
                showError(`الحد الأقصى ${MAX_FILES} صور لكل رأي.`);
                break;
            }
            if (!ALLOWED_TYPES.includes(file.type)) {
                showError('نوع الصورة غير مسموح به. الأنواع المسموحة: JPEG, PNG, GIF, WebP.');
                continue;
            }
            if (file.size > MAX_FILE_SIZE) {
                showError(`حجم الصورة (${formatBytes(file.size)}) يتجاوز الحد الأقصى (${formatBytes(MAX_FILE_SIZE)}).`);
                continue;
            }
            selectedPhotos.push(file);
        }

        syncFileInput();
        renderPreviews();
    }

    // ─── Photo zone: click to pick, or drag & drop ───
    photoZone.addEventListener('click', () => photoInput.click());

    photoInput.addEventListener('change', () => {
        addFiles(photoInput.files);
    });

    ['dragenter', 'dragover'].forEach((evt) => {
        photoZone.addEventListener(evt, (e) => {
            e.preventDefault();
            photoZone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach((evt) => {
        photoZone.addEventListener(evt, (e) => {
            e.preventDefault();
            photoZone.classList.remove('dragover');
        });
    });

    photoZone.addEventListener('drop', (e) => {
        addFiles(e.dataTransfer.files);
    });

    // ─── Delete all selected photos ───
    clearAllBtn.addEventListener('click', () => {
        selectedPhotos = [];
        syncFileInput();
        renderPreviews();
    });

    // ─── Submit ───
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();

        const name = document.getElementById('reviewName').value.trim();
        const phone = document.getElementById('reviewPhone').value.trim();
        const message = document.getElementById('reviewMessage').value.trim();

        if (!name || !phone || !message) {
            showError('يرجى تعبئة كل الحقول المطلوبة.');
            return;
        }

        const formData = new FormData();
        formData.append('name', name);
        formData.append('phone', phone);
        formData.append('message', message);
        selectedPhotos.forEach((file) => formData.append('images[]', file, file.name));

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';

        try {
            const response = await fetch(SUBMIT_URL, { method: 'POST', body: formData });
            const result = await response.json();

            if (result.success) {
                formWrap.style.display = 'none';
                successWrap.style.display = 'block';

                // Reset state for next time the modal opens
                form.reset();
                selectedPhotos = [];
                syncFileInput();
                renderPreviews();

                setTimeout(() => {
                    closeReviewModal();
                    // Show the new review without a full page reload isn't
                    // trivial to do safely (server renders the grid), so we
                    // just reload once the user is done reading the thank-you.
                    window.location.reload();
                }, 1800);
            } else {
                const message = Array.isArray(result.errors) ? result.errors.join(' ') : (result.error || 'حدث خطأ أثناء الإرسال.');
                showError(message);
            }
        } catch (err) {
            showError('تعذر الاتصال بالخادم. حاول مرة أخرى.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> إرسال رأيك';
        }
    });


    // ─── Published review image viewer ───
    // Open every image that belongs to the same review inside the site's
    // lightbox. This keeps the visitor on the page and enables next/previous,
    // keyboard arrows, swipe, counter, and thumbnails.
    document.querySelectorAll('.review-card-images').forEach((gallery) => {
        const images = Array.from(gallery.querySelectorAll('img'));
        if (!images.length) return;

        const openAt = (index) => {
            const items = images.map((img, imageIndex) => ({
                url: img.currentSrc || img.src,
                alt: img.alt || 'صورة من العميل',
                filename: `صورة ${imageIndex + 1}`,
            }));

            if (typeof window.openSiteLightbox === 'function') {
                window.openSiteLightbox(items, index);
            }
        };

        images.forEach((img, index) => {
            // Remove legacy behavior that opened the file in a new browser tab.
            img.removeAttribute('onclick');
            img.setAttribute('role', 'button');
            img.setAttribute('tabindex', '0');
            img.setAttribute('aria-label', `عرض صورة العميل ${index + 1} من ${images.length}`);

            img.addEventListener('click', () => openAt(index));
            img.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openAt(index);
                }
            });
        });
    });

    // Reset the modal back to the form view whenever it's reopened after a
    // previous successful submission.
    if (openBtn) {
        openBtn.addEventListener('click', () => {
            formWrap.style.display = '';
            successWrap.style.display = 'none';
            hideError();
        });
    }
})();
