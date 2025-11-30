/**
 * IUST Complaint Portal - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize theme
    initTheme();
    
    // Initialize notifications
    if (document.getElementById('notificationList')) {
        loadNotifications();
    }
    
    // Initialize file upload
    initFileUpload();
    
    // Initialize form validation
    initFormValidation();
    
    // Initialize tooltips
    initTooltips();
    
    // Initialize sidebar toggle for mobile
    initSidebarToggle();
});

/**
 * Theme Management
 */
function initTheme() {
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const html = document.documentElement;
    
    // Get current theme from cookie or default
    let currentTheme = getCookie('theme') || 'light';
    updateThemeIcon(currentTheme);
    
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            currentTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', currentTheme);
            setCookie('theme', currentTheme, 365);
            updateThemeIcon(currentTheme);
        });
    }
}

function updateThemeIcon(theme) {
    const themeIcon = document.getElementById('themeIcon');
    if (themeIcon) {
        themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
}

/**
 * Cookie Helpers
 */
function setCookie(name, value, days) {
    const expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires + '; path=/';
}

function getCookie(name) {
    return document.cookie.split('; ').reduce((r, v) => {
        const parts = v.split('=');
        return parts[0] === name ? decodeURIComponent(parts[1]) : r;
    }, '');
}

/**
 * Notifications
 */
function loadNotifications() {
    const notificationList = document.getElementById('notificationList');
    
    fetch(BASE_URL + '/api/notifications.php?action=recent')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.notifications.length > 0) {
                notificationList.innerHTML = data.notifications.map(n => `
                    <a href="${n.link}" class="notification-item ${n.is_read ? '' : 'unread'} d-block">
                        <div class="d-flex align-items-start">
                            <div class="flex-shrink-0">
                                <i class="fas ${getNotificationIcon(n.type)} text-${getNotificationColor(n.type)}"></i>
                            </div>
                            <div class="flex-grow-1 ms-2">
                                <p class="mb-0 small fw-bold">${n.title}</p>
                                <p class="mb-0 small text-muted">${n.message.substring(0, 50)}...</p>
                                <small class="text-muted">${n.time_ago}</small>
                            </div>
                        </div>
                    </a>
                `).join('');
            } else {
                notificationList.innerHTML = '<div class="text-center py-3 text-muted">No notifications</div>';
            }
        })
        .catch(error => {
            notificationList.innerHTML = '<div class="text-center py-3 text-muted">Failed to load</div>';
        });
}

function getNotificationIcon(type) {
    const icons = {
        'complaint_submitted': 'fa-file-alt',
        'status_change': 'fa-exchange-alt',
        'comment': 'fa-comment',
        'assignment': 'fa-user-check',
        'resolution': 'fa-check-circle',
        'info_request': 'fa-question-circle',
        'system': 'fa-bell'
    };
    return icons[type] || 'fa-bell';
}

function getNotificationColor(type) {
    const colors = {
        'complaint_submitted': 'primary',
        'status_change': 'info',
        'comment': 'secondary',
        'assignment': 'warning',
        'resolution': 'success',
        'info_request': 'warning',
        'system': 'dark'
    };
    return colors[type] || 'primary';
}

function markNotificationRead(id) {
    fetch(BASE_URL + '/api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_read', id: id })
    });
}

function markAllNotificationsRead() {
    fetch(BASE_URL + '/api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_all_read' })
    }).then(() => {
        loadNotifications();
        const badge = document.querySelector('.badge-notification');
        if (badge) badge.remove();
    });
}

/**
 * File Upload
 */
function initFileUpload() {
    const uploadArea = document.querySelector('.file-upload-area');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.querySelector('.file-preview');
    
    if (!uploadArea || !fileInput) return;
    
    // Click to upload
    uploadArea.addEventListener('click', () => fileInput.click());
    
    // Drag and drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });
    
    // File input change
    fileInput.addEventListener('change', () => {
        handleFiles(fileInput.files);
    });
    
    function handleFiles(files) {
        const maxSize = 5 * 1024 * 1024; // 5MB
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                              'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        
        Array.from(files).forEach(file => {
            if (file.size > maxSize) {
                showAlert('File ' + file.name + ' is too large. Maximum size is 5MB.', 'danger');
                return;
            }
            
            if (!allowedTypes.includes(file.type)) {
                showAlert('File type not allowed: ' + file.name, 'danger');
                return;
            }
            
            addFilePreview(file);
        });
    }
    
    function addFilePreview(file) {
        const preview = document.createElement('div');
        preview.className = 'file-preview-item';
        preview.innerHTML = `
            <i class="fas ${getFileIcon(file.type)} me-1"></i>
            ${file.name}
            <span class="remove-file" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </span>
        `;
        preview.dataset.file = file.name;
        filePreview.appendChild(preview);
    }
    
    function getFileIcon(type) {
        if (type.includes('image')) return 'fa-image';
        if (type.includes('pdf')) return 'fa-file-pdf';
        if (type.includes('word')) return 'fa-file-word';
        return 'fa-file';
    }
}

/**
 * Form Validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

/**
 * Tooltips
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-mdb-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new mdb.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Sidebar Toggle
 */
function initSidebarToggle() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 992 && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
}

/**
 * Alert Helper
 */
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alertContainer') || createAlertContainer();
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    `;
    
    alertContainer.appendChild(alert);
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        alert.remove();
    }, 5000);
}

function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alertContainer';
    container.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 9999; max-width: 400px;';
    document.body.appendChild(container);
    return container;
}

/**
 * Confirm Dialog
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Loading Overlay
 */
function showLoading() {
    const overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.className = 'loading-overlay';
    overlay.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3">Please wait...</p>
        </div>
    `;
    document.body.appendChild(overlay);
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.remove();
}

/**
 * AJAX Helper
 */
async function apiRequest(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    if (data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * Format Date
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-IN', options);
}

/**
 * Format DateTime
 */
function formatDateTime(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleDateString('en-IN', options);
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
 * Search Filter
 */
function initSearchFilter(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    
    if (!input || !table) return;
    
    input.addEventListener('keyup', debounce(function() {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }, 300));
}

// Global BASE_URL (set from PHP)
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';
