/**
 * Main JavaScript - InternConnect Portal
 * Global functionality and utilities
 */

// Global application object
const InternConnect = {
    // Configuration
    config: {
        apiUrl: '/internship-portal/api/',
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        debug: window.location.hostname === 'localhost'
    },

    // Utilities
    utils: {
        // Debounce function
        debounce(func, wait, immediate) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    timeout = null;
                    if (!immediate) func(...args);
                };
                const callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func(...args);
            };
        },

        // Throttle function
        throttle(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },

        // Format currency
        formatCurrency(amount, currency = 'USD') {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: currency,
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        },

        // Format date
        formatDate(date, options = {}) {
            const defaultOptions = {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            };
            return new Date(date).toLocaleDateString('en-US', { ...defaultOptions, ...options });
        },

        // Format relative time
        formatRelativeTime(date) {
            const now = new Date();
            const diffInHours = (now - new Date(date)) / (1000 * 60 * 60);
            
            if (diffInHours < 24) {
                if (diffInHours < 1) {
                    const diffInMinutes = Math.floor(diffInHours * 60);
                    return diffInMinutes <= 1 ? 'just now' : `${diffInMinutes} minutes ago`;
                }
                return `${Math.floor(diffInHours)} hours ago`;
            } else if (diffInHours < 168) { // 7 days
                const diffInDays = Math.floor(diffInHours / 24);
                return `${diffInDays} day${diffInDays > 1 ? 's' : ''} ago`;
            } else {
                return this.formatDate(date);
            }
        },

        // Truncate text
        truncateText(text, maxLength = 100) {
            if (text.length <= maxLength) return text;
            return text.substring(0, maxLength).trim() + '...';
        },

        // Generate random ID
        generateId(prefix = 'id') {
            return `${prefix}-${Math.random().toString(36).substr(2, 9)}`;
        },

        // Get query parameter
        getQueryParam(param) {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get(param);
        },

        // Set query parameter
        setQueryParam(param, value) {
            const url = new URL(window.location);
            url.searchParams.set(param, value);
            window.history.replaceState({}, '', url);
        },

        // Remove query parameter
        removeQueryParam(param) {
            const url = new URL(window.location);
            url.searchParams.delete(param);
            window.history.replaceState({}, '', url);
        }
    },

    // HTTP requests
    http: {
        async request(url, options = {}) {
            const defaultOptions = {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };

            // Add CSRF token if available
            if (InternConnect.config.csrfToken) {
                defaultOptions.headers['X-CSRF-Token'] = InternConnect.config.csrfToken;
            }

            const config = { ...defaultOptions, ...options };
            
            // Convert relative URLs to absolute
            if (!url.startsWith('http')) {
                url = InternConnect.config.apiUrl + url.replace(/^\//, '');
            }

            try {
                const response = await fetch(url, config);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return await response.json();
                }
                
                return await response.text();
            } catch (error) {
                console.error('Request failed:', error);
                throw error;
            }
        },

        async get(url, params = {}) {
            const queryString = new URLSearchParams(params).toString();
            const fullUrl = queryString ? `${url}?${queryString}` : url;
            return this.request(fullUrl);
        },

        async post(url, data = {}) {
            return this.request(url, {
                method: 'POST',
                body: JSON.stringify(data)
            });
        },

        async put(url, data = {}) {
            return this.request(url, {
                method: 'PUT',
                body: JSON.stringify(data)
            });
        },

        async delete(url) {
            return this.request(url, {
                method: 'DELETE'
            });
        }
    },

    // UI components and helpers
    ui: {
        // Show notification
        showNotification(message, type = 'info', duration = 5000) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-content">
                    <span class="notification-message">${message}</span>
                    <button class="notification-close" onclick="this.parentElement.parentElement.remove()">×</button>
                </div>
            `;

            const container = this.getNotificationContainer();
            container.appendChild(notification);

            // Auto-remove after duration
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, duration);

            return notification;
        },

        // Get or create notification container
        getNotificationContainer() {
            let container = document.getElementById('notification-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'notification-container';
                container.className = 'notification-container';
                document.body.appendChild(container);
            }
            return container;
        },

        // Show loading state
        showLoading(element, text = 'Loading...') {
            const spinner = document.createElement('div');
            spinner.className = 'loading-spinner';
            spinner.innerHTML = `
                <div class="spinner"></div>
                <span class="loading-text">${text}</span>
            `;

            element.classList.add('loading');
            element.appendChild(spinner);
        },

        // Hide loading state
        hideLoading(element) {
            element.classList.remove('loading');
            const spinner = element.querySelector('.loading-spinner');
            if (spinner) {
                spinner.remove();
            }
        },

        // Show modal
        showModal(content, options = {}) {
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title">${options.title || ''}</h3>
                        <button class="modal-close">×</button>
                    </div>
                    <div class="modal-body">
                        ${content}
                    </div>
                    ${options.footer ? `<div class="modal-footer">${options.footer}</div>` : ''}
                </div>
            `;

            // Close modal handlers
            const closeModal = () => {
                modal.remove();
                document.body.classList.remove('modal-open');
            };

            modal.querySelector('.modal-close').addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });

            document.addEventListener('keydown', function escHandler(e) {
                if (e.key === 'Escape') {
                    closeModal();
                    document.removeEventListener('keydown', escHandler);
                }
            });

            document.body.classList.add('modal-open');
            document.body.appendChild(modal);

            return modal;
        },

        // Confirm dialog
        confirm(message, title = 'Confirm') {
            return new Promise((resolve) => {
                const modal = this.showModal(`
                    <p>${message}</p>
                `, {
                    title: title,
                    footer: `
                        <button class="btn btn-outline" data-action="cancel">Cancel</button>
                        <button class="btn btn-danger" data-action="confirm">Confirm</button>
                    `
                });

                modal.addEventListener('click', (e) => {
                    if (e.target.dataset.action === 'confirm') {
                        modal.remove();
                        document.body.classList.remove('modal-open');
                        resolve(true);
                    } else if (e.target.dataset.action === 'cancel') {
                        modal.remove();
                        document.body.classList.remove('modal-open');
                        resolve(false);
                    }
                });
            });
        },

        // Form validation
        validateForm(form) {
            const errors = [];
            const inputs = form.querySelectorAll('[required]');

            inputs.forEach(input => {
                const value = input.value.trim();
                const label = input.labels?.[0]?.textContent || input.name;

                if (!value) {
                    errors.push(`${label} is required`);
                    input.classList.add('error');
                } else {
                    input.classList.remove('error');

                    // Email validation
                    if (input.type === 'email' && !this.isValidEmail(value)) {
                        errors.push(`${label} must be a valid email address`);
                        input.classList.add('error');
                    }
                }
            });

            return {
                isValid: errors.length === 0,
                errors: errors
            };
        },

        // Email validation
        isValidEmail(email) {
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return regex.test(email);
        },

        // Copy to clipboard
        async copyToClipboard(text) {
            try {
                await navigator.clipboard.writeText(text);
                this.showNotification('Copied to clipboard!', 'success');
            } catch (err) {
                console.error('Failed to copy:', err);
                this.showNotification('Failed to copy to clipboard', 'error');
            }
        }
    },

    // Local storage helpers
    storage: {
        set(key, value) {
            try {
                localStorage.setItem(key, JSON.stringify(value));
            } catch (e) {
                console.warn('Failed to save to localStorage:', e);
            }
        },

        get(key, defaultValue = null) {
            try {
                const item = localStorage.getItem(key);
                return item ? JSON.parse(item) : defaultValue;
            } catch (e) {
                console.warn('Failed to read from localStorage:', e);
                return defaultValue;
            }
        },

        remove(key) {
            try {
                localStorage.removeItem(key);
            } catch (e) {
                console.warn('Failed to remove from localStorage:', e);
            }
        },

        clear() {
            try {
                localStorage.clear();
            } catch (e) {
                console.warn('Failed to clear localStorage:', e);
            }
        }
    }
};

// Initialize application when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dropdown functionality
    const dropdowns = document.querySelectorAll('.nav-dropdown');
    dropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.dropdown-toggle');
        const menu = dropdown.querySelector('.dropdown-menu');
        
        if (toggle && menu) {
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                menu.classList.toggle('show');
            });
        }
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', () => {
        const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
        openDropdowns.forEach(menu => menu.classList.remove('show'));
    });

    // Initialize form enhancements
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        // Add loading states to submit buttons
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                InternConnect.ui.showLoading(submitBtn);
            }
        });
    });

    // Auto-dismiss alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    });

    // Initialize tooltips (if needed)
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.dataset.tooltip;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            
            this._tooltip = tooltip;
        });
        
        element.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
                this._tooltip = null;
            }
        });
    });

    // Log initialization in debug mode
    if (InternConnect.config.debug) {
        console.log('InternConnect initialized successfully');
    }
});

// Handle unhandled promise rejections
window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled promise rejection:', event.reason);
    
    if (InternConnect.config.debug) {
        InternConnect.ui.showNotification(
            'An unexpected error occurred. Please try again.',
            'error'
        );
    }
    
    event.preventDefault();
});

// Export for global use
window.InternConnect = InternConnect;