/**
 * Admin Dashboard JavaScript
 * ---------------------------
 * Handles: drag & drop upload, image selection, delete, rename,
 * reordering, modals, toast notifications, and AJAX requests.
 */

(function() {
    'use strict';

    // ═══════════════════════════════════════════
    // CONFIGURATION
    // ═══════════════════════════════════════════
    const config = window.adminConfig || {};
    const currentCategory = config.currentCategory || '';
    const uploadUrl = config.uploadUrl || '/api/upload';
    const deleteUrl = config.deleteUrl || '/api/delete';
    const renameUrl = config.renameUrl || '/api/rename';
    const createCategoryUrl = config.createCategoryUrl || '/api/create-category';
    const saveOrderUrl = config.saveOrderUrl || '/api/save-order';
    const MAX_FILE_SIZE = config.maxFileSize || 10 * 1024 * 1024;
    const ALLOWED_TYPES = config.allowedTypes || ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    // ═══════════════════════════════════════════
    // DOM ELEMENTS
    // ═══════════════════════════════════════════
    const uploadZone = document.getElementById('uploadZone');
    const fileInput = document.getElementById('fileInput');
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadProgress = document.getElementById('uploadProgress');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    const progressCount = document.getElementById('progressCount');
    const imagesGrid = document.getElementById('imagesGrid');
    const toolbar = document.getElementById('toolbar');
    const selectedCountEl = document.getElementById('selectedCount');
    const selectAllBtn = document.getElementById('selectAllBtn');
    const deselectAllBtn = document.getElementById('deselectAllBtn');
    const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const toastContainer = document.getElementById('toastContainer');
    const replaceInput = document.getElementById('replaceInput');

    // Modals
    const previewModal = document.getElementById('previewModal');
    const renameModal = document.getElementById('renameModal');
    const deleteModal = document.getElementById('deleteModal');
    const newFolderModal = document.getElementById('newFolderModal');
    const previewImg = document.getElementById('previewImg');
    const previewInfo = document.getElementById('previewInfo');
    const newFilenameInput = document.getElementById('newFilename');
    const oldFilenameInput = document.getElementById('oldFilename');
    const deleteTargetName = document.getElementById('deleteTargetName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const confirmRenameBtn = document.getElementById('confirmRenameBtn');
    const newFolderBtn = document.getElementById('newFolderBtn');
    const confirmNewFolderBtn = document.getElementById('confirmNewFolderBtn');
    const newFolderNameInput = document.getElementById('newFolderName');

    // State
    let selectedFiles = new Set();
    let isUploading = false;
    let dragSrcEl = null;
    let currentDeleteTarget = null;

    // ═══════════════════════════════════════════
    // UTILITY FUNCTIONS
    // ═══════════════════════════════════════════
    function showToast(message, type = 'success', duration = 4000) {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'exclamation-triangle';
        toast.innerHTML = `
            <i class="fas fa-${icon}"></i>
            <span>${escapeHtml(message)}</span>
            <button class="toast-dismiss" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        `;
        toastContainer.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-100%)';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    function openModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    function closeAllModals() {
        document.querySelectorAll('.modal.active').forEach(closeModal);
    }

 async function apiPost(url, data) {
    const options = {
        method: 'POST',
        headers: {},
    };

    if (data instanceof FormData) {
        options.body = data;
        // لا تضف أي headers هنا للـ FormData، اترك المتصفح يضعها بنفسه
    } else {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);
    const result = await response.json();
    if (result?.undo) window.registerAdminUndo?.(result.undo);
    return result;
}

    // ═══════════════════════════════════════════
    // FILE VALIDATION
    // ═══════════════════════════════════════════
    function validateFile(file) {
        if (!ALLOWED_TYPES.includes(file.type)) {
            return 'نوع الملف غير مسموح به. الأنواع المسموحة: JPEG, PNG, GIF, WebP.';
        }
        if (file.size > MAX_FILE_SIZE) {
            return `حجم الملف (${formatBytes(file.size)}) يتجاوز الحد الأقصى (${formatBytes(MAX_FILE_SIZE)}).`;
        }
        return null;
    }

    // ═══════════════════════════════════════════
    // UPLOAD HANDLER
    // ═══════════════════════════════════════════
    async function uploadFiles(files, replaceTarget = null) {
        if (isUploading) return;
        isUploading = true;
        
        const validFiles = [];
        const errors = [];
        
        for (const file of files) {
            const error = validateFile(file);
            if (error) {
                errors.push(`${file.name}: ${error}`);
            } else {
                validFiles.push(file);
            }
        }
        
        if (errors.length > 0) {
            errors.forEach(e => showToast(e, 'error', 6000));
        }
        
        if (validFiles.length === 0) {
            isUploading = false;
            return;
        }
        
        // Show progress
        uploadProgress.style.display = 'block';
        progressFill.style.width = '0%';
        progressText.textContent = 'جاري الرفع...';
        progressCount.textContent = `0 / ${validFiles.length}`;
        
        let completed = 0;
        let successCount = 0;
        let failCount = 0;
        
        for (let i = 0; i < validFiles.length; i++) {
            const file = validFiles[i];
            const formData = new FormData();
            formData.append('files', file);
            formData.append('category', currentCategory);
            if (replaceTarget) {
                formData.append('replace', replaceTarget);
            }
            
            try {
                progressText.textContent = `جاري رفع: ${file.name}`;
                const result = await apiPost(uploadUrl, formData);
                
                if (result.success) {
                    successCount++;
                } else {
                    failCount++;
                    showToast(`فشل رفع ${file.name}: ${result.error || 'خطأ غير معروف'}`, 'error', 6000);
                }
            } catch (err) {
                failCount++;
                showToast(`خطأ في رفع ${file.name}`, 'error', 6000);
            }
            
            completed++;
            const pct = (completed / validFiles.length) * 100;
            progressFill.style.width = pct + '%';
            progressCount.textContent = `${completed} / ${validFiles.length}`;
        }
        
        progressText.textContent = 'اكتمل!';
        
        if (successCount > 0) {
            showToast(`تم رفع ${successCount} ملف${successCount > 1 ? 'ات' : ''} بنجاح${failCount > 0 ? ` (فشل ${failCount})` : ''}.`, failCount > 0 ? 'warning' : 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast('فشل رفع جميع الملفات.', 'error');
            isUploading = false;
        }
        
        setTimeout(() => {
            uploadProgress.style.display = 'none';
        }, 2000);
    }

    // ═══════════════════════════════════════════
    // DRAG & DROP UPLOAD
    // ═══════════════════════════════════════════
    if (uploadZone) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadZone.addEventListener(eventName, () => uploadZone.classList.add('dragover'), false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, () => uploadZone.classList.remove('dragover'), false);
        });
        
        uploadZone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) uploadFiles(files);
        }, false);
        
        uploadZone.addEventListener('click', () => fileInput.click());
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                uploadFiles(fileInput.files);
                fileInput.value = '';
            }
        });
    }
    
    if (uploadBtn) {
        uploadBtn.addEventListener('click', () => fileInput.click());
    }

    // ═══════════════════════════════════════════
    // IMAGE SELECTION
    // ═══════════════════════════════════════════
    function updateSelectionUI() {
        const count = selectedFiles.size;
        selectedCountEl.textContent = count === 0 ? 'لم يتم اختيار أي صورة' : `تم اختيار ${count} صورة${count > 1 ? '' : ''}`;
        deleteSelectedBtn.disabled = count === 0;
        
        if (count > 0) {
            toolbar.classList.add('visible');
            selectAllBtn.style.display = 'none';
            deselectAllBtn.style.display = '';
        } else {
            toolbar.classList.remove('visible');
            selectAllBtn.style.display = '';
            deselectAllBtn.style.display = 'none';
        }
        
        document.querySelectorAll('.image-card').forEach(card => {
            const cb = card.querySelector('.image-checkbox');
            if (cb) {
                const filename = card.dataset.filename;
                cb.checked = selectedFiles.has(filename);
                card.classList.toggle('selected', selectedFiles.has(filename));
            }
        });
    }
    
    if (imagesGrid) {
        imagesGrid.addEventListener('change', (e) => {
            if (e.target.classList.contains('image-checkbox')) {
                const card = e.target.closest('.image-card');
                const filename = card.dataset.filename;
                if (e.target.checked) {
                    selectedFiles.add(filename);
                } else {
                    selectedFiles.delete(filename);
                }
                updateSelectionUI();
            }
        });
    }
    
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', () => {
            document.querySelectorAll('.image-card').forEach(card => {
                selectedFiles.add(card.dataset.filename);
            });
            updateSelectionUI();
        });
    }
    
    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', () => {
            selectedFiles.clear();
            updateSelectionUI();
        });
    }

    // ═══════════════════════════════════════════
    // DELETE HANDLER
    // ═══════════════════════════════════════════
    async function deleteFile(filename) {
        try {
            const result = await apiPost(deleteUrl, { category: currentCategory, filename });
            if (result.success) {
                showToast(result.message || 'تم الحذف بنجاح.', 'success');
                const card = document.querySelector(`.image-card[data-filename="${CSS.escape(filename)}"]`);
                if (card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    setTimeout(() => card.remove(), 300);
                }
                selectedFiles.delete(filename);
                updateSelectionUI();
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(result.error || 'فشل في الحذف.', 'error');
            }
        } catch (err) {
            showToast('حدث خطأ أثناء الحذف.', 'error');
        }
    }
    
    if (imagesGrid) {
        imagesGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('.delete-btn');
            if (btn) {
                currentDeleteTarget = btn.dataset.filename;
                deleteTargetName.textContent = currentDeleteTarget;
                openModal(deleteModal);
            }
        });
    }
    
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', async () => {
            if (currentDeleteTarget) {
                closeModal(deleteModal);
                await deleteFile(currentDeleteTarget);
                currentDeleteTarget = null;
            }
        });
    }
    
    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', async () => {
            if (selectedFiles.size === 0) return;
            if (!confirm(`هل أنت متأكد من حذف ${selectedFiles.size} صورة؟`)) return;
            
            const files = Array.from(selectedFiles);
            let deleted = 0;
            try {
                const result = await apiPost('/api/delete-many', { category: currentCategory, filenames: files });
                deleted = Number(result.deleted || 0);
            } catch (e) { /* handled below */ }
            showToast(`تم حذف ${deleted} من ${files.length} صورة.`, deleted === files.length ? 'success' : 'warning');
            selectedFiles.clear();
            updateSelectionUI();
            setTimeout(() => window.location.reload(), 500);
        });
    }

    // ═══════════════════════════════════════════
    // RENAME HANDLER
    // ═══════════════════════════════════════════
    if (imagesGrid) {
        imagesGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('.rename-btn');
            if (btn) {
                const filename = btn.dataset.filename;
                oldFilenameInput.value = filename;
                newFilenameInput.value = filename;
                openModal(renameModal);
                setTimeout(() => newFilenameInput.focus(), 100);
            }
        });
    }
    
    if (confirmRenameBtn) {
        confirmRenameBtn.addEventListener('click', async () => {
            const oldName = oldFilenameInput.value;
            const newName = newFilenameInput.value.trim();
            
            if (!newName) {
                showToast('يرجى إدخال اسم جديد.', 'error');
                return;
            }
            
            if (oldName === newName) {
                closeModal(renameModal);
                return;
            }
            
            try {
                const result = await apiPost(renameUrl, {
                    category: currentCategory,
                    old_name: oldName,
                    new_name: newName,
                });
                
                if (result.success) {
                    showToast(result.message || 'تمت إعادة التسمية بنجاح.', 'success');
                    closeModal(renameModal);
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    showToast(result.error || 'فشل في إعادة التسمية.', 'error');
                }
            } catch (err) {
                showToast('حدث خطأ أثناء إعادة التسمية.', 'error');
            }
        });
    }

    // ═══════════════════════════════════════════
    // REPLACE HANDLER
    // ═══════════════════════════════════════════
    let replaceTarget = null;
    
    if (imagesGrid) {
        imagesGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('.replace-btn');
            if (btn) {
                replaceTarget = btn.dataset.filename;
                replaceInput.click();
            }
        });
    }
    
    if (replaceInput) {
        replaceInput.addEventListener('change', () => {
            if (replaceInput.files.length > 0 && replaceTarget) {
                uploadFiles(replaceInput.files, replaceTarget);
                replaceInput.value = '';
                replaceTarget = null;
            }
        });
    }

    // ═══════════════════════════════════════════
    // PREVIEW HANDLER
    // ═══════════════════════════════════════════
    if (imagesGrid) {
        imagesGrid.addEventListener('click', (e) => {
            const btn = e.target.closest('.view-btn');
            if (btn) {
                const filename = btn.dataset.filename;
                const card = btn.closest('.image-card');
                const img = card.querySelector('.image-preview img');
                previewImg.src = img.src;
                previewInfo.innerHTML = `<span>${escapeHtml(filename)}</span><span>المجلد: ${escapeHtml(currentCategory)}</span>`;
                openModal(previewModal);
            }
        });
    }

    // ═══════════════════════════════════════════
    // DRAG & DROP REORDERING
    // ═══════════════════════════════════════════
    function initDragAndDrop() {
        const cards = imagesGrid.querySelectorAll('.image-card');
        
        cards.forEach(card => {
            card.draggable = true;
            
            card.addEventListener('dragstart', function(e) {
                dragSrcEl = this;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', this.innerHTML);
                this.classList.add('dragging');
            });
            
            card.addEventListener('dragend', function() {
                this.classList.remove('dragging');
                document.querySelectorAll('.image-card').forEach(c => c.classList.remove('drag-over'));
                
                // Save new order
                saveCurrentOrder();
            });
            
            card.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                return false;
            });
            
            card.addEventListener('dragenter', function() {
                if (this !== dragSrcEl) {
                    this.classList.add('drag-over');
                }
            });
            
            card.addEventListener('dragleave', function() {
                this.classList.remove('drag-over');
            });
            
            card.addEventListener('drop', function(e) {
                e.stopPropagation();
                
                if (dragSrcEl !== this) {
                    // Get all cards
                    const allCards = Array.from(imagesGrid.querySelectorAll('.image-card'));
                    const srcIndex = allCards.indexOf(dragSrcEl);
                    const targetIndex = allCards.indexOf(this);
                    
                    // Swap in DOM
                    if (srcIndex < targetIndex) {
                        this.parentNode.insertBefore(dragSrcEl, this.nextSibling);
                    } else {
                        this.parentNode.insertBefore(dragSrcEl, this);
                    }
                }
                
                return false;
            });
        });
    }
    
    async function saveCurrentOrder() {
        const cards = imagesGrid.querySelectorAll('.image-card');
        const filenames = Array.from(cards).map(card => card.dataset.filename);
        
        try {
            const result = await apiPost(saveOrderUrl, {
                category: currentCategory,
                filenames: filenames,
            });
            
            if (result.success) {
                showToast('تم حفظ الترتيب الجديد.', 'success', 2000);
            }
        } catch (err) {
            showToast('فشل في حفظ الترتيب.', 'error', 2000);
        }
    }
    
    if (imagesGrid) {
        initDragAndDrop();
    }

    // ═══════════════════════════════════════════
    // NEW FOLDER
    // ═══════════════════════════════════════════
    if (newFolderBtn) {
        newFolderBtn.addEventListener('click', () => {
            newFolderNameInput.value = '';
            openModal(newFolderModal);
            setTimeout(() => newFolderNameInput.focus(), 100);
        });
    }
    
    if (confirmNewFolderBtn) {
        confirmNewFolderBtn.addEventListener('click', async () => {
            const name = newFolderNameInput.value.trim();
            if (!name) {
                showToast('يرجى إدخال اسم المجلد.', 'error');
                return;
            }
            
            try {
                const result = await apiPost(createCategoryUrl, { name });
                if (result.success) {
                    showToast(result.message || 'تم إنشاء المجلد بنجاح.', 'success');
                    closeModal(newFolderModal);
                    setTimeout(() => window.location.href = `?category=${encodeURIComponent(result.category)}`, 500);
                } else {
                    showToast(result.error || 'فشل في إنشاء المجلد.', 'error');
                }
            } catch (err) {
                showToast('حدث خطأ أثناء إنشاء المجلد.', 'error');
            }
        });
    }

    // ═══════════════════════════════════════════
    // MODAL EVENTS
    // ═══════════════════════════════════════════
    document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(el => {
        el.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) closeModal(modal);
        });
    });
    
    document.querySelectorAll('.modal-backdrop').forEach(el => {
        el.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) closeModal(modal);
        });
    });
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });
    
    // Enter key in rename input
    if (newFilenameInput) {
        newFilenameInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') confirmRenameBtn.click();
        });
    }
    
    if (newFolderNameInput) {
        newFolderNameInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') confirmNewFolderBtn.click();
        });
    }

    // ═══════════════════════════════════════════
    // MOBILE SIDEBAR
    // ═══════════════════════════════════════════
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            sidebarOverlay.classList.toggle('active');
        });
    }
    
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
        });
    }

    // ═══════════════════════════════════════════
    // KEYBOARD SHORTCUTS
    // ═══════════════════════════════════════════
    document.addEventListener('keydown', (e) => {
        // Ctrl/Cmd + A to select all
        if ((e.ctrlKey || e.metaKey) && e.key === 'a' && document.activeElement.tagName !== 'INPUT') {
            e.preventDefault();
            if (selectedFiles.size === 0) {
                selectAllBtn.click();
            } else {
                deselectAllBtn.click();
            }
        }
        
        // Delete key to delete selected
        if (e.key === 'Delete' && selectedFiles.size > 0) {
            deleteSelectedBtn.click();
        }
    });

    // ═══════════════════════════════════════════
    // CSS.escape POLYFILL (for older browsers)
    // ═══════════════════════════════════════════
    if (!window.CSS || !CSS.escape) {
        window.CSS = window.CSS || {};
        CSS.escape = function(s) {
            return s.replace(/([!"#$%&'()*+,.\/:;<=>?@[\\\]^`{|}~])/g, '\\$1');
        };
    }

})();
