// Notifications Panel JavaScript
// Path: BENCH_OJT_JOURNEY/assets/js/notifications-panel.js

let notificationsPanel;
let notificationsPanelBody;
let notificationBadge;
let isNotificationsPanelOpen = false;

// Initialize notifications
function initNotifications() {
    notificationsPanel = document.getElementById('notificationsPanel');
    notificationsPanelBody = document.getElementById('notificationsPanelBody');
    notificationBadge = document.getElementById('notificationBadge');
    
    // Set up event listeners
    document.getElementById('closePanelBtn')?.addEventListener('click', closeNotificationsPanel);
    document.getElementById('markAllReadBtn')?.addEventListener('click', markAllAsRead);
    
    // Update notification count periodically
    updateNotificationCount();
    setInterval(updateNotificationCount, 30000); // Every 30 seconds
}

// Toggle notifications panel
function toggleNotificationsPanel(event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    if (isNotificationsPanelOpen) {
        closeNotificationsPanel();
    } else {
        openNotificationsPanel();
    }
}

// Open notifications panel
function openNotificationsPanel() {
    isNotificationsPanelOpen = true;
    notificationsPanel.classList.add('open');
    loadNotifications();
    
    // Close mobile menu if open
    if (window.innerWidth <= 768) {
        closeMobileMenu();
    }
    
    // Recreate icons
    setTimeout(() => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }, 100);
}

// Close notifications panel
function closeNotificationsPanel() {
    isNotificationsPanelOpen = false;
    notificationsPanel.classList.remove('open');
}

// Load notifications from server
async function loadNotifications() {
    notificationsPanelBody.innerHTML = `
        <div class="notifications-loading">
            <i data-lucide="loader" class="spinning"></i>
            <p>Loading notifications...</p>
        </div>
    `;
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    try {
        const response = await fetch('/BENCH_OJT_JOURNEY/api/get-notifications.php');
        const data = await response.json();
        
        if (data.success && data.notifications) {
            displayNotifications(data.notifications);
        } else {
            notificationsPanelBody.innerHTML = `
                <div class="notifications-empty">
                    <i data-lucide="inbox"></i>
                    <p>No notifications yet</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
        notificationsPanelBody.innerHTML = `
            <div class="notifications-error">
                <i data-lucide="alert-circle"></i>
                <p>Failed to load notifications</p>
                <button onclick="loadNotifications()" class="retry-btn">Retry</button>
            </div>
        `;
    }
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Display notifications
function displayNotifications(notifications) {
    if (!notifications || notifications.length === 0) {
        notificationsPanelBody.innerHTML = `
            <div class="notifications-empty">
                <i data-lucide="inbox"></i>
                <p>No notifications yet</p>
            </div>
        `;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        return;
    }
    
    let html = '<div class="notifications-list-panel">';
    
    notifications.slice(0, 10).forEach(notification => {
        const metadata = notification.metadata ? JSON.parse(notification.metadata) : {};
        const icon = getNotificationIcon(notification.type);
        const iconColor = getNotificationIconColor(notification.type);
        
        html += `
            <div class="notification-item-panel ${notification.is_read == 0 ? 'unread' : ''}" data-id="${notification.id}">
                <div class="notification-icon-panel" style="background: ${iconColor}">
                    <i data-lucide="${icon}"></i>
                </div>
                <div class="notification-content-panel">
                    <div class="notification-header-panel">
                        <h4>${escapeHtml(notification.title)}</h4>
                        <span class="notification-time-panel">${getTimeAgo(notification.created_at)}</span>
                    </div>
                    <p>${escapeHtml(notification.message)}</p>
                    ${notification.is_read == 0 ? '<span class="unread-indicator"></span>' : ''}
                </div>
                <div class="notification-actions-panel">
                    ${notification.is_read == 0 ? `
                        <button class="mark-read-btn" onclick="markAsRead(${notification.id})" title="Mark as read">
                            <i data-lucide="check"></i>
                        </button>
                    ` : ''}
                    <button class="delete-notification-btn" onclick="deleteNotification(${notification.id})" title="Delete">
                        <i data-lucide="trash-2"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    notificationsPanelBody.innerHTML = html;
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Get notification icon based on type
function getNotificationIcon(type) {
    const icons = {
        'task_assigned': 'clipboard-check',
        'task_completed': 'check-circle',
        'task_approved': 'thumbs-up',
        'task_rejected': 'x-circle',
        'entry_approved': 'file-check',
        'entry_rejected': 'file-x',
        'attendance_logged': 'clock',
        'report_generated': 'file-text',
        'system': 'info',
        'reminder': 'bell'
    };
    return icons[type] || 'bell';
}

// Get notification icon color based on type
function getNotificationIconColor(type) {
    const colors = {
        'task_assigned': 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)',
        'task_completed': 'linear-gradient(135deg, #22c55e 0%, #16a34a 100%)',
        'task_approved': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
        'task_rejected': 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)',
        'entry_approved': 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)',
        'entry_rejected': 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
        'attendance_logged': 'linear-gradient(135deg, #14b8a6 0%, #0d9488 100%)',
        'report_generated': 'linear-gradient(135deg, #6366f1 0%, #4f46e5 100%)',
        'system': 'linear-gradient(135deg, #64748b 0%, #475569 100%)',
        'reminder': 'linear-gradient(135deg, #ec4899 0%, #db2777 100%)'
    };
    return colors[type] || 'linear-gradient(135deg, #9ca3af 0%, #6b7280 100%)';
}

// Mark notification as read
async function markAsRead(notificationId) {
    try {
        const response = await fetch('/BENCH_OJT_JOURNEY/api/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ notification_id: notificationId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Update UI
            const notificationItem = document.querySelector(`.notification-item-panel[data-id="${notificationId}"]`);
            if (notificationItem) {
                notificationItem.classList.remove('unread');
                const unreadIndicator = notificationItem.querySelector('.unread-indicator');
                if (unreadIndicator) {
                    unreadIndicator.remove();
                }
                const markReadBtn = notificationItem.querySelector('.mark-read-btn');
                if (markReadBtn) {
                    markReadBtn.remove();
                }
            }
            
            // Update count
            updateNotificationCount();
            showToast('Notification marked as read', 'success');
        } else {
            showToast('Failed to mark notification as read', 'error');
        }
    } catch (error) {
        console.error('Error marking notification as read:', error);
        showToast('Error marking notification as read', 'error');
    }
}

// Mark all notifications as read
async function markAllAsRead() {
    try {
        const response = await fetch('/BENCH_OJT_JOURNEY/api/mark-all-notifications-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Reload notifications
            loadNotifications();
            updateNotificationCount();
            showToast('All notifications marked as read', 'success');
        } else {
            showToast('Failed to mark all notifications as read', 'error');
        }
    } catch (error) {
        console.error('Error marking all notifications as read:', error);
        showToast('Error marking all notifications as read', 'error');
    }
}

// Delete notification
async function deleteNotification(notificationId) {
    if (!confirm('Are you sure you want to delete this notification?')) {
        return;
    }
    
    try {
        const response = await fetch('/BENCH_OJT_JOURNEY/api/delete-notification.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ notification_id: notificationId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Remove from UI with animation
            const notificationItem = document.querySelector(`.notification-item-panel[data-id="${notificationId}"]`);
            if (notificationItem) {
                notificationItem.style.animation = 'slideOutRight 0.3s ease-out';
                setTimeout(() => {
                    notificationItem.remove();
                    
                    // Check if there are any notifications left
                    const remainingNotifications = document.querySelectorAll('.notification-item-panel');
                    if (remainingNotifications.length === 0) {
                        notificationsPanelBody.innerHTML = `
                            <div class="notifications-empty">
                                <i data-lucide="inbox"></i>
                                <p>No notifications yet</p>
                            </div>
                        `;
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }
                    }
                }, 300);
            }
            
            // Update count
            updateNotificationCount();
            showToast('Notification deleted', 'success');
        } else {
            showToast('Failed to delete notification', 'error');
        }
    } catch (error) {
        console.error('Error deleting notification:', error);
        showToast('Error deleting notification', 'error');
    }
}

// Update notification count
async function updateNotificationCount() {
    try {
        const response = await fetch('/BENCH_OJT_JOURNEY/api/get-notification-count.php');
        const data = await response.json();
        
        if (notificationBadge) {
            if (data.count > 0) {
                notificationBadge.textContent = data.count;
                notificationBadge.style.display = 'flex';
            } else {
                notificationBadge.style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Error updating notification count:', error);
    }
}

// Get time ago string
function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
    if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
    if (seconds < 2592000) return Math.floor(seconds / 604800) + 'w ago';
    if (seconds < 31536000) return Math.floor(seconds / 2592000) + 'mo ago';
    return Math.floor(seconds / 31536000) + 'y ago';
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Show toast notification
function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    
    const icons = {
        success: 'check-circle',
        error: 'alert-circle',
        info: 'info',
        warning: 'alert-triangle'
    };
    
    toast.innerHTML = `
        <i data-lucide="${icons[type] || 'info'}"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">
            <i data-lucide="x"></i>
        </button>
    `;
    
    document.body.appendChild(toast);
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close panel when clicking outside
document.addEventListener('click', function(event) {
    if (isNotificationsPanelOpen) {
        const panel = document.getElementById('notificationsPanel');
        const toggleBtn = document.getElementById('notificationsToggle');
        
        if (panel && !panel.contains(event.target) && !toggleBtn.contains(event.target)) {
            closeNotificationsPanel();
        }
    }
});