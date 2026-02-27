/**
 * Employee Manager - Main JavaScript File
 * Handles all client-side functionality
 */

// Global Variables
let currentModal = null;
let currentTab = 'login';
let selectedRole = 'employee';

/**
 * Initialize on DOM ready
 */
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize Application
 */
function initializeApp() {
    // Initialize login tabs
    initLoginTabs();
    
    // Initialize role selector
    initRoleSelector();
    
    // Initialize modals
    initModals();
    
    // Initialize form validations
    initFormValidations();
    
    // Initialize mobile menu
    initMobileMenu();
    
    // Initialize tooltips
    initTooltips();
    
    // Initialize auto-hide alerts
    initAutoHideAlerts();
    
    // Initialize task completion
    initTaskCompletion();
    
    // Initialize attendance calendar
    initAttendanceCalendar();
    
    // Initialize date pickers
    initDatePickers();
    
    console.log('Employee Manager initialized successfully');
}

/**
 * Login Tabs Functionality
 */
function initLoginTabs() {
    const tabs = document.querySelectorAll('.login-tab');
    const forms = document.querySelectorAll('.auth-form');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetForm = this.dataset.tab;
            
            // Update tabs
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            // Update forms
            forms.forEach(form => {
                form.classList.add('hidden');
                if (form.id === targetForm + '-form') {
                    form.classList.remove('hidden');
                    form.classList.add('animate-fadeIn');
                }
            });
            
            currentTab = targetForm;
        });
    });
}

/**
 * Role Selector Functionality
 */
function initRoleSelector() {
    const roleOptions = document.querySelectorAll('.role-option');
    const roleInputs = document.querySelectorAll('input[name="role"]');
    
    roleOptions.forEach(option => {
        option.addEventListener('click', function() {
            const role = this.dataset.role;
            
            // Update visual selection
            roleOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            
            // Update hidden inputs
            roleInputs.forEach(input => {
                input.value = role;
            });
            
            selectedRole = role;
            
            // Show/hide admin code field if needed
            const adminCodeFields = document.querySelectorAll('.admin-code-field');
            adminCodeFields.forEach(field => {
                if (role === 'admin') {
                    field.classList.remove('hidden');
                } else {
                    field.classList.add('hidden');
                }
            });
        });
    });
}

/**
 * Modal Functionality
 */
function initModals() {
    // Open modal buttons
    const modalTriggers = document.querySelectorAll('[data-modal]');
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            const modalId = this.dataset.modal;
            openModal(modalId);
        });
    });
    
    // Close modal buttons
    const closeButtons = document.querySelectorAll('.modal-close, [data-close-modal]');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            closeCurrentModal();
        });
    });
    
    // Close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                closeCurrentModal();
            }
        });
    });
    
    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && currentModal) {
            closeCurrentModal();
        }
    });
}

/**
 * Open Modal
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        currentModal = modal;
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Close Current Modal
 */
function closeCurrentModal() {
    if (currentModal) {
        currentModal.classList.remove('active');
        currentModal = null;
        document.body.style.overflow = '';
    }
}

/**
 * Form Validations
 */
function initFormValidations() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            // Remove existing errors
            form.querySelectorAll('.form-error').forEach(el => el.remove());
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    showFieldError(field, 'This field is required');
                }
            });
            
            // Email validation
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value && !isValidEmail(field.value)) {
                    isValid = false;
                    showFieldError(field, 'Please enter a valid email address');
                }
            });
            
            // Password confirmation
            const passwordConfirm = form.querySelector('input[data-confirm-password]');
            if (passwordConfirm) {
                const password = form.querySelector('input[name="password"]');
                if (password && password.value !== passwordConfirm.value) {
                    isValid = false;
                    showFieldError(passwordConfirm, 'Passwords do not match');
                }
            }
            
            // Password strength
            const passwordField = form.querySelector('input[name="password"]');
            if (passwordField && passwordField.value.length < 6) {
                isValid = false;
                showFieldError(passwordField, 'Password must be at least 6 characters');
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Show Field Error
 */
function showFieldError(field, message) {
    field.classList.add('is-invalid');
    const error = document.createElement('span');
    error.className = 'form-error text-danger text-sm';
    error.textContent = message;
    field.parentNode.appendChild(error);
}

/**
 * Validate Email
 */
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Mobile Menu
 */
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', function(e) {
            if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }
}

/**
 * Tooltips
 */
function initTooltips() {
    const tooltipTriggers = document.querySelectorAll('[data-tooltip]');
    
    tooltipTriggers.forEach(trigger => {
        trigger.addEventListener('mouseenter', function(e) {
            const text = this.dataset.tooltip;
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = text;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
            
            this._tooltip = tooltip;
        });
        
        trigger.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
                this._tooltip = null;
            }
        });
    });
}

/**
 * Auto-hide Alerts
 */
function initAutoHideAlerts() {
    const alerts = document.querySelectorAll('.alert[data-auto-hide]');
    
    alerts.forEach(alert => {
        const delay = parseInt(alert.dataset.autoHide) || 5000;
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, delay);
    });
}

/**
 * Task Completion
 */
function initTaskCompletion() {
    const completeButtons = document.querySelectorAll('.btn-complete-task');
    
    completeButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const taskId = this.dataset.taskId;
            completeTask(taskId, this);
        });
    });
}

/**
 * Complete Task (AJAX)
 */
function completeTask(taskId, button) {
    if (!confirm('Mark this task as completed?')) {
        return;
    }
    
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    
    fetch('ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=complete_task&task_id=' + encodeURIComponent(taskId)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const taskItem = button.closest('.task-item');
            taskItem.classList.add('task-completed');
            taskItem.style.opacity = '0.6';
            
            const statusBadge = taskItem.querySelector('.task-status');
            if (statusBadge) {
                statusBadge.className = 'badge badge-success';
                statusBadge.textContent = 'Completed';
            }
            
            button.remove();
            showNotification('success', 'Task marked as completed!');
        } else {
            throw new Error(data.message || 'Failed to complete task');
        }
    })
    .catch(error => {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-check"></i> Complete';
        showNotification('error', error.message);
    });
}

/**
 * Attendance Calendar
 */
function initAttendanceCalendar() {
    const calendarDays = document.querySelectorAll('.calendar-day[data-date]');
    
    calendarDays.forEach(day => {
        day.addEventListener('click', function() {
            const date = this.dataset.date;
            const userId = this.dataset.userId;
            
            if (date && userId) {
                openAttendanceModal(date, userId);
            }
        });
    });
}

/**
 * Open Attendance Modal
 */
function openAttendanceModal(date, userId) {
    const modal = document.getElementById('attendance-modal');
    if (modal) {
        const dateInput = modal.querySelector('input[name="date"]');
        const userInput = modal.querySelector('input[name="user_id"]');
        
        if (dateInput) dateInput.value = date;
        if (userInput) userInput.value = userId;
        
        openModal('attendance-modal');
    }
}

/**
 * Date Pickers
 */
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    
    dateInputs.forEach(input => {
        // Set min date for due dates
        if (input.name === 'due_date') {
            const today = new Date().toISOString().split('T')[0];
            input.min = today;
        }
    });
}

/**
 * Show Notification
 */
function showNotification(type, message) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} notification`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        ${message}
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 4000);
}

/**
 * Confirm Action
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Toggle Password Visibility
 */
function togglePasswordVisibility(inputId, toggleBtn) {
    const input = document.getElementById(inputId);
    const icon = toggleBtn.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

/**
 * Filter Table
 */
function filterTable(tableId, searchTerm) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    const term = searchTerm.toLowerCase();
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
    });
}

/**
 * Sort Table
 */
function sortTable(tableId, columnIndex) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aVal = a.cells[columnIndex].textContent.trim();
        const bVal = b.cells[columnIndex].textContent.trim();
        return aVal.localeCompare(bVal);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

/**
 * Print Page
 */
function printPage() {
    window.print();
}

/**
 * Export to CSV
 */
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        let rowData = [];
        row.querySelectorAll('td, th').forEach(cell => {
            rowData.push('"' + cell.textContent.replace(/"/g, '""') + '"');
        });
        csv.push(rowData.join(','));
    });
    
    const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', filename + '.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/**
 * Load More Content (AJAX)
 */
function loadMore(url, containerId, button) {
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            const container = document.getElementById(containerId);
            container.insertAdjacentHTML('beforeend', html);
            button.remove();
        })
        .catch(error => {
            button.disabled = false;
            button.innerHTML = 'Load More';
            showNotification('error', 'Failed to load more content');
        });
}

/**
 * Update Query String
 */
function updateQueryString(key, value) {
    const url = new URL(window.location);
    if (value) {
        url.searchParams.set(key, value);
    } else {
        url.searchParams.delete(key);
    }
    window.history.pushState({}, '', url);
}

/**
 * Debounce Function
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
 * Format Date
 */
function formatDate(date, format = 'MMM DD, YYYY') {
    const d = new Date(date);
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    return format
        .replace('YYYY', d.getFullYear())
        .replace('MM', String(d.getMonth() + 1).padStart(2, '0'))
        .replace('MMM', months[d.getMonth()])
        .replace('DD', String(d.getDate()).padStart(2, '0'));
}

/**
 * Calculate Duration
 */
function calculateDuration(startDate, endDate) {
    const start = new Date(startDate);
    const end = new Date(endDate);
    const diff = end - start;
    
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    
    if (days > 0) {
        return `${days} day${days > 1 ? 's' : ''}`;
    }
    return `${hours} hour${hours > 1 ? 's' : ''}`;
}

// Add CSS animations dynamically
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .notification {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .notification.alert-success {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    
    .notification.alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    .is-invalid {
        border-color: #ef4444 !important;
    }
    
    .form-error {
        display: block;
        margin-top: 0.25rem;
        color: #ef4444;
        font-size: 0.875rem;
    }
    
    .tooltip {
        position: absolute;
        background: #1e293b;
        color: white;
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        white-space: nowrap;
        z-index: 10000;
        pointer-events: none;
    }
    
    .task-completed {
        background: #f0fdf4 !important;
    }
`;
document.head.appendChild(style);
