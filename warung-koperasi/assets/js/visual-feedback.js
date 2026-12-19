// ============================================
// VISUAL FEEDBACK SYSTEM - WARUNG KOPERASI
// Semua interaksi user dapat respons visual
// ============================================

// ===== 1. TOAST NOTIFICATION SYSTEM =====
window.Toast = {
    container: null,
    
    init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    },
    
    show(message, type = 'info', duration = 3000) {
        this.init();
        
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️'
        };
        
        const titles = {
            success: 'Berhasil!',
            error: 'Gagal!',
            warning: 'Perhatian!',
            info: 'Informasi'
        };
        
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon">${icons[type]}</div>
            <div class="toast-content">
                <div class="toast-title">${titles[type]}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="Toast.remove(this.parentElement)">✕</button>
            <div class="toast-progress"></div>
        `;
        
        this.container.appendChild(toast);
        
        // Auto remove
        if (duration > 0) {
            setTimeout(() => this.remove(toast), duration);
        }
        
        return toast;
    },
    
    remove(toast) {
        if (toast && !toast.classList.contains('removing')) {
            toast.classList.add('removing');
            setTimeout(() => toast.remove(), 300);
        }
    },
    
    success(message) { return this.show(message, 'success'); },
    error(message) { return this.show(message, 'error'); },
    warning(message) { return this.show(message, 'warning'); },
    info(message) { return this.show(message, 'info'); }
};

// ===== 2. LOADING OVERLAY =====
window.Loading = {
    overlay: null,
    
    show(message = 'Memproses...') {
        if (!this.overlay) {
            this.overlay = document.createElement('div');
            this.overlay.className = 'loading-overlay';
            this.overlay.innerHTML = `
                <div>
                    <div class="loading-spinner"></div>
                    <div class="loading-text">${message}</div>
                </div>
            `;
            document.body.appendChild(this.overlay);
        } else {
            this.overlay.querySelector('.loading-text').textContent = message;
        }
        this.overlay.classList.add('show');
    },
    
    hide() {
        if (this.overlay) {
            this.overlay.classList.remove('show');
        }
    }
};

// ===== 3. MODAL FEEDBACK =====
window.Modal = {
    show(options) {
        const { icon, title, message, buttons = [] } = options;
        
        const modal = document.createElement('div');
        modal.className = 'modal-feedback';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-icon">${icon}</div>
                <div class="modal-title">${title}</div>
                <div class="modal-message">${message}</div>
                <div class="modal-buttons">
                    ${buttons.map(btn => `
                        <button class="modal-btn ${btn.class || 'primary'}" onclick="Modal.close(this.closest('.modal-feedback'))">
                            ${btn.text}
                        </button>
                    `).join('')}
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        setTimeout(() => modal.classList.add('show'), 10);
        
        return modal;
    },
    
    close(modal) {
        if (modal) {
            modal.classList.remove('show');
            setTimeout(() => modal.remove(), 300);
        }
    },
    
    success(title, message) {
        return this.show({
            icon: '✅',
            title,
            message,
            buttons: [{ text: 'OK', class: 'primary' }]
        });
    },
    
    error(title, message) {
        return this.show({
            icon: '❌',
            title,
            message,
            buttons: [{ text: 'OK', class: 'primary' }]
        });
    }
};

// ===== 4. CONFIRMATION DIALOG =====
window.Confirm = {
    show(options) {
        const { icon, title, message, onConfirm, onCancel } = options;
        
        const dialog = document.createElement('div');
        dialog.className = 'confirm-dialog';
        dialog.innerHTML = `
            <div class="confirm-content">
                <div class="confirm-icon">${icon}</div>
                <div class="confirm-title">${title}</div>
                <div class="confirm-message">${message}</div>
                <div class="confirm-buttons">
                    <button class="confirm-btn no" id="confirmNo">Batal</button>
                    <button class="confirm-btn yes" id="confirmYes">Ya, Lanjutkan</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(dialog);
        setTimeout(() => dialog.classList.add('show'), 10);
        
        dialog.querySelector('#confirmYes').addEventListener('click', () => {
            this.close(dialog);
            if (onConfirm) onConfirm();
        });
        
        dialog.querySelector('#confirmNo').addEventListener('click', () => {
            this.close(dialog);
            if (onCancel) onCancel();
        });
        
        return dialog;
    },
    
    close(dialog) {
        if (dialog) {
            dialog.classList.remove('show');
            setTimeout(() => dialog.remove(), 300);
        }
    }
};

// ===== 5. BUTTON FEEDBACK =====
window.ButtonFeedback = {
    setLoading(button, loading = true) {
        if (loading) {
            button.dataset.originalText = button.innerHTML;
            button.classList.add('loading');
            button.innerHTML = '<span style="opacity:0;">' + button.dataset.originalText + '</span>';
        } else {
            button.classList.remove('loading');
            button.innerHTML = button.dataset.originalText;
        }
    },
    
    setSuccess(button) {
        button.classList.add('success');
        setTimeout(() => button.classList.remove('success'), 1000);
    },
    
    setError(button) {
        button.classList.add('error');
        setTimeout(() => button.classList.remove('error'), 1000);
    }
};

// ===== 6. FORM VALIDATION FEEDBACK =====
window.FormFeedback = {
    validate(input, isValid, errorMessage = '') {
        input.classList.remove('valid', 'invalid');
        
        // Remove existing error message
        const existingError = input.parentElement.querySelector('.input-error');
        if (existingError) existingError.remove();
        
        if (isValid) {
            input.classList.add('valid');
        } else {
            input.classList.add('invalid');
            if (errorMessage) {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'input-error';
                errorDiv.textContent = errorMessage;
                input.parentElement.appendChild(errorDiv);
            }
        }
        
        return isValid;
    },
    
    clear(input) {
        input.classList.remove('valid', 'invalid');
        const existingError = input.parentElement.querySelector('.input-error');
        if (existingError) existingError.remove();
    }
};

// ===== 7. RIPPLE EFFECT =====
document.addEventListener('click', function(e) {
    const rippleElements = document.querySelectorAll('.ripple');
    rippleElements.forEach(element => {
        if (element.contains(e.target)) {
            const ripple = document.createElement('span');
            const rect = element.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.className = 'ripple-effect';
            
            element.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        }
    });
});

// ===== 8. PROGRESS BAR =====
window.Progress = {
    show(container, percent) {
        let progressBar = container.querySelector('.progress-bar');
        if (!progressBar) {
            progressBar = document.createElement('div');
            progressBar.className = 'progress-bar';
            progressBar.innerHTML = '<div class="progress-fill" style="width:0%"></div>';
            container.appendChild(progressBar);
        }
        
        const fill = progressBar.querySelector('.progress-fill');
        fill.style.width = percent + '%';
        
        return progressBar;
    },
    
    hide(container) {
        const progressBar = container.querySelector('.progress-bar');
        if (progressBar) progressBar.remove();
    }
};

// ===== 9. AUTO VALIDATE INPUTS =====
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('input-feedback')) {
        const value = e.target.value.trim();
        const required = e.target.hasAttribute('required');
        
        if (required && value === '') {
            FormFeedback.validate(e.target, false, 'Field ini wajib diisi');
        } else if (e.target.type === 'email' && value !== '') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            FormFeedback.validate(e.target, emailRegex.test(value), 'Format email tidak valid');
        } else if (value !== '') {
            FormFeedback.validate(e.target, true);
        } else {
            FormFeedback.clear(e.target);
        }
    }
});

// ===== 10. KEYBOARD SHORTCUTS =====
document.addEventListener('keydown', function(e) {
    // ESC to close modals
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-feedback.show, .confirm-dialog.show').forEach(modal => {
            Modal.close(modal);
            Confirm.close(modal);
        });
    }
});

console.log('✅ Visual Feedback System loaded');