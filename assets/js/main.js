/**
 * Voting System - Main JavaScript
 * Handles UI interactions and dynamic functionality
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    
    // ============================================
    // FORM VALIDATION
    // ============================================
    
    /**
     * Validate forms before submission
     */
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showNotification('Please fill in all required fields', 'error');
            }
        });
    });
    
    function validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('error');
                isValid = false;
            } else {
                field.classList.remove('error');
            }
        });
        
        return isValid;
    }
    
    // ============================================
    // CONFIRMATION DIALOGS
    // ============================================
    
    /**
     * Add confirmation to delete/destructive actions
     */
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // ============================================
    // VOTING INTERFACE
    // ============================================
    
    /**
     * Highlight selected candidate
     */
    const candidateCards = document.querySelectorAll('.candidate-card');
    candidateCards.forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        
        if (radio) {
            radio.addEventListener('change', function() {
                // Remove highlight from all cards
                candidateCards.forEach(c => c.classList.remove('selected'));
                
                // Highlight selected card
                if (this.checked) {
                    card.classList.add('selected');
                }
            });
            
            // Click anywhere on card to select
            card.addEventListener('click', function(e) {
                if (e.target.tagName !== 'INPUT') {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change'));
                }
            });
        }
    });
    
    // ============================================
    // SEARCH & FILTER
    // ============================================
    
    /**
     * Live search functionality
     */
    const searchInputs = document.querySelectorAll('[data-search]');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const targetSelector = this.getAttribute('data-search');
            const items = document.querySelectorAll(targetSelector);
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
    
    // ============================================
    // TABS
    // ============================================
    
    /**
     * Tab navigation
     */
    const tabButtons = document.querySelectorAll('[data-tab]');
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            // Remove active class from all tabs
            tabButtons.forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Add active class to clicked tab
            this.classList.add('active');
            document.getElementById(tabId)?.classList.add('active');
        });
    });
    
    // ============================================
    // TOOLTIPS
    // ============================================
    
    /**
     * Show tooltips on hover
     */
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltipText = this.getAttribute('data-tooltip');
            const tooltip = createTooltip(tooltipText);
            document.body.appendChild(tooltip);
            positionTooltip(tooltip, this);
        });
        
        element.addEventListener('mouseleave', function() {
            document.querySelectorAll('.tooltip').forEach(t => t.remove());
        });
    });
    
    function createTooltip(text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        return tooltip;
    }
    
    function positionTooltip(tooltip, element) {
        const rect = element.getBoundingClientRect();
        tooltip.style.position = 'absolute';
        tooltip.style.top = (rect.top - 35) + 'px';
        tooltip.style.left = (rect.left + rect.width / 2) + 'px';
        tooltip.style.transform = 'translateX(-50%)';
    }
    
    // ============================================
    // NOTIFICATIONS
    // ============================================
    
    /**
     * Show toast notification
     */
    window.showNotification = function(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => notification.classList.add('show'), 10);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    };
    
    // ============================================
    // AUTO-SAVE DRAFT
    // ============================================
    
    /**
     * Auto-save form data to localStorage
     */
    const autoSaveForms = document.querySelectorAll('[data-autosave]');
    autoSaveForms.forEach(form => {
        const formId = form.getAttribute('data-autosave');
        
        // Load saved data
        loadFormData(form, formId);
        
        // Save on input
        form.addEventListener('input', debounce(function() {
            saveFormData(form, formId);
        }, 1000));
        
        // Clear on submit
        form.addEventListener('submit', function() {
            clearFormData(formId);
        });
    });
    
    function saveFormData(form, formId) {
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        
        localStorage.setItem('form_' + formId, JSON.stringify(data));
    }
    
    function loadFormData(form, formId) {
        const savedData = localStorage.getItem('form_' + formId);
        
        if (savedData) {
            const data = JSON.parse(savedData);
            
            for (let [key, value] of Object.entries(data)) {
                const field = form.querySelector(`[name="${key}"]`);
                if (field) {
                    field.value = value;
                }
            }
        }
    }
    
    function clearFormData(formId) {
        localStorage.removeItem('form_' + formId);
    }
    
    // ============================================
    // COUNTDOWN TIMER
    // ============================================
    
    /**
     * Display countdown for elections
     */
    const countdownElements = document.querySelectorAll('[data-countdown]');
    countdownElements.forEach(element => {
        const endDate = new Date(element.getAttribute('data-countdown'));
        
        updateCountdown(element, endDate);
        
        setInterval(() => {
            updateCountdown(element, endDate);
        }, 1000);
    });
    
    function updateCountdown(element, endDate) {
        const now = new Date().getTime();
        const distance = endDate.getTime() - now;
        
        if (distance < 0) {
            element.textContent = 'Ended';
            return;
        }
        
        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        element.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
    }
    
    // ============================================
    // LOADING STATES
    // ============================================
    
    /**
     * Show loading spinner on form submit
     */
    const loadingForms = document.querySelectorAll('form[data-loading]');
    loadingForms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
            }
        });
    });
    
    // ============================================
    // SMOOTH SCROLL
    // ============================================
    
    /**
     * Smooth scroll to anchor links
     */
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // ============================================
    // IMAGE PREVIEW
    // ============================================
    
    /**
     * Preview image before upload
     */
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = input.nextElementSibling;
                    
                    if (!preview || !preview.classList.contains('image-preview')) {
                        preview = document.createElement('img');
                        preview.className = 'image-preview';
                        input.parentNode.insertBefore(preview, input.nextSibling);
                    }
                    
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    });
    
    // ============================================
    // COPY TO CLIPBOARD
    // ============================================
    
    /**
     * Copy text to clipboard
     */
    window.copyToClipboard = function(text) {
        navigator.clipboard.writeText(text).then(() => {
            showNotification('Copied to clipboard!', 'success');
        }).catch(err => {
            showNotification('Failed to copy', 'error');
        });
    };
    
    // ============================================
    // UTILITY FUNCTIONS
    // ============================================
    
    /**
     * Debounce function to limit function calls
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    /**
     * Format number with commas
     */
    window.formatNumber = function(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    };
    
    /**
     * Truncate text
     */
    window.truncateText = function(text, length) {
        if (text.length <= length) return text;
        return text.substr(0, length) + '...';
    };
    
    // ============================================
    // ACCESSIBILITY
    // ============================================
    
    /**
     * Keyboard navigation for custom elements
     */
    document.addEventListener('keydown', function(e) {
        // ESC key closes modals/dropdowns
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal, .dropdown').forEach(el => {
                el.classList.remove('active');
            });
        }
    });
    
    /**
     * Focus trap for modals
     */
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                trapFocus(modal, e);
            }
        });
    });
    
    function trapFocus(element, event) {
        const focusableElements = element.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        
        if (event.shiftKey && document.activeElement === firstElement) {
            lastElement.focus();
            event.preventDefault();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            firstElement.focus();
            event.preventDefault();
        }
    }
    
    // ============================================
    // CONSOLE BRANDING
    // ============================================
    
    console.log('%c🗳️ Voting System', 'font-size: 20px; font-weight: bold; color: #667eea;');
    console.log('%cDeveloped with ❤️', 'font-size: 14px; color: #764ba2;');
    
});

// ============================================
// GLOBAL FUNCTIONS
// ============================================

/**
 * Refresh page after delay
 */
window.refreshPage = function(delay = 0) {
    setTimeout(() => {
        location.reload();
    }, delay);
};

/**
 * Redirect to URL
 */
window.redirectTo = function(url, delay = 0) {
    setTimeout(() => {
        window.location.href = url;
    }, delay);
};

/**
 * Print page
 */
window.printPage = function() {
    window.print();
};