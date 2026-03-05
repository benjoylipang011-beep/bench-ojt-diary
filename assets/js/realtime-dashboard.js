/**
 * Real-time Dashboard Manager
 * Location: bench_ojt_journey/assets/js/realtime-dashboard.js
 * 
 * Features:
 * - Real-time statistics updates
 * - Live activity feed
 * - Recent users monitoring
 * - Pending approvals tracking
 * - System status monitoring
 * - Auto-pause when page is hidden
 */

class RealtimeDashboard {
    constructor(config = {}) {
        this.config = {
            statsUpdateInterval: config.statsUpdateInterval || 10000,        // 10 seconds
            activitiesUpdateInterval: config.activitiesUpdateInterval || 15000, // 15 seconds
            usersUpdateInterval: config.usersUpdateInterval || 20000,        // 20 seconds
            approvalsUpdateInterval: config.approvalsUpdateInterval || 12000, // 12 seconds
            systemUpdateInterval: config.systemUpdateInterval || 30000,      // 30 seconds
            autoStart: config.autoStart !== false,
            enableNotifications: config.enableNotifications !== false,
            debug: config.debug || false,
            ...config
        };
        
        this.updateTimers = {};
        this.lastUpdate = {};
        this.charts = {};
        this.isPageVisible = true;
        
        if (this.config.autoStart) {
            this.init();
        }
    }

    /**
     * Initialize the dashboard
     */
    init() {
        this.log('🚀 Initializing Real-time Dashboard');
        
        // Start all polling services
        this.startStatsPolling();
        this.startActivitiesPolling();
        this.startUsersPolling();
        this.startPendingApprovalsPolling();
        this.startSystemStatusPolling();
        
        // Initialize charts if they exist
        this.initializeCharts();
        
        // Page visibility detection
        document.addEventListener('visibilitychange', () => {
            this.isPageVisible = !document.hidden;
            if (document.hidden) {
                this.pausePolling();
            } else {
                this.resumePolling();
            }
        });
        
        // Keyboard shortcuts
        this.initKeyboardShortcuts();
        
        this.log('✓ Real-time Dashboard initialized successfully');
    }

    /**
     * Initialize keyboard shortcuts
     */
    initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl+Shift+R - Force refresh
            if (e.ctrlKey && e.shiftKey && e.key === 'R') {
                e.preventDefault();
                this.forceUpdate();
                this.showToast('Dashboard refreshed manually', 'success');
            }
            
            // Ctrl+Shift+P - Pause/Resume
            if (e.ctrlKey && e.shiftKey && e.key === 'P') {
                e.preventDefault();
                if (Object.keys(this.updateTimers).length > 0) {
                    this.pausePolling();
                    this.showToast('Real-time updates paused', 'info');
                } else {
                    this.resumePolling();
                    this.showToast('Real-time updates resumed', 'success');
                }
            }
        });
    }

    // ============ STATS POLLING ============
    
    startStatsPolling() {
        this.updateStats();
        
        this.updateTimers.stats = setInterval(() => {
            if (this.isPageVisible) {
                this.updateStats();
            }
        }, this.config.statsUpdateInterval);
    }

    async updateStats() {
        try {
            const response = await fetch('../admin/api/realtime_stats.php?type=stats');
            const data = await response.json();
            
            if (data.success && data.stats) {
                this.updateStatCard('users', data.stats.total_users, data.stats.new_users_today);
                this.updateStatCard('entries', data.stats.total_entries, data.stats.new_entries_today);
                this.updateStatCard('hours', Math.round(data.stats.completed_hours), null);
                this.updateStatCard('pending', data.stats.pending_entries, null);
                
                // Update welcome section
                this.updateWelcomeStats(data.stats);
                
                this.lastUpdate.stats = new Date();
                this.log('✓ Stats updated');
            }
        } catch (error) {
            this.error('Failed to update stats', error);
        }
    }

    updateStatCard(type, value, change) {
        const card = document.querySelector(`.stat-card[data-stat="${type}"]`);
        if (!card) {
            this.warn(`Stat card not found for type: ${type}`);
            return;
        }
        
        const valueElement = card.querySelector('.stat-value');
        const changeElement = card.querySelector('.stat-change');
        
        if (valueElement) {
            const currentValue = parseInt(valueElement.textContent.replace(/,/g, '')) || 0;
            
            if (currentValue !== value) {
                this.animateNumberChange(valueElement, currentValue, value);
                card.classList.add('updating');
                setTimeout(() => card.classList.remove('updating'), 600);
            }
        }
        
        if (change !== null && change > 0 && changeElement) {
            changeElement.innerHTML = `<i class="fas fa-arrow-up"></i> ${change} new today`;
        }
    }

    updateWelcomeStats(stats) {
        const welcomeStats = document.querySelector('.welcome-stats');
        if (welcomeStats) {
            const pills = welcomeStats.querySelectorAll('.stat-pill span');
            if (pills[0]) pills[0].textContent = `${this.formatNumber(stats.total_users)} Total Users`;
            if (pills[1]) pills[1].textContent = `${this.formatNumber(Math.round(stats.completed_hours))} Hours Logged`;
            if (pills[2]) pills[2].textContent = `${stats.active_users} Active Users`;
        }
    }

    // ============ ACTIVITIES POLLING ============
    
    startActivitiesPolling() {
        this.updateActivities();
        
        this.updateTimers.activities = setInterval(() => {
            if (this.isPageVisible) {
                this.updateActivities();
            }
        }, this.config.activitiesUpdateInterval);
    }

    async updateActivities() {
        try {
            const response = await fetch('../api/realtime_stats.php?type=activities&limit=10');
            const data = await response.json();
            
            if (data.success && data.activities) {
                this.renderActivities(data.activities);
                this.lastUpdate.activities = new Date();
                this.log('✓ Activities updated');
            }
        } catch (error) {
            this.error('Failed to update activities', error);
        }
    }

    renderActivities(activities) {
        const container = document.querySelector('.activities-list');
        if (!container) {
            this.warn('Activities container not found');
            return;
        }
        
        if (activities.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-history"></i>
                    <p>No recent activities</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = activities.map((activity, index) => `
            <div class="activity-item animate-fade-in" style="animation-delay: ${index * 50}ms">
                <div class="activity-icon">
                    <i class="fas ${this.getActivityIcon(activity.action)}"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-title">${this.escapeHtml(activity.user_name || 'System')}</div>
                    <div class="activity-description">${this.escapeHtml(activity.description)}</div>
                    <div class="activity-time">${activity.time_ago}</div>
                </div>
            </div>
        `).join('');
    }

    getActivityIcon(action) {
        const icons = {
            'login': 'fa-sign-in-alt',
            'logout': 'fa-sign-out-alt',
            'create': 'fa-plus-circle',
            'update': 'fa-edit',
            'delete': 'fa-trash',
            'approve': 'fa-check-circle',
            'reject': 'fa-times-circle',
            'submit': 'fa-file-upload',
            'view': 'fa-eye'
        };
        return icons[action] || 'fa-circle';
    }

    // ============ USERS POLLING ============
    
    startUsersPolling() {
        this.updateRecentUsers();
        
        this.updateTimers.users = setInterval(() => {
            if (this.isPageVisible) {
                this.updateRecentUsers();
            }
        }, this.config.usersUpdateInterval);
    }

    async updateRecentUsers() {
        try {
            const response = await fetch('../api/realtime_stats.php?type=recent_users&limit=10');
            const data = await response.json();
            
            if (data.success && data.recent_users) {
                this.renderRecentUsers(data.recent_users);
                this.lastUpdate.users = new Date();
                this.log('✓ Recent users updated');
            }
        } catch (error) {
            this.error('Failed to update recent users', error);
        }
    }

    renderRecentUsers(users) {
        const container = document.querySelector('.recent-users-list');
        if (!container) {
            this.warn('Recent users container not found');
            return;
        }
        
        if (users.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>No users yet</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = users.map((user, index) => `
            <div class="user-item animate-fade-in" style="animation-delay: ${index * 50}ms">
                <div class="user-avatar">
                    ${this.escapeHtml(user.name.charAt(0).toUpperCase())}
                </div>
                <div class="user-info">
                    <div class="user-name">${this.escapeHtml(user.name)}</div>
                    <div class="user-meta">
                        ${this.escapeHtml(user.email)} • ${this.escapeHtml(user.department || 'N/A')}
                    </div>
                </div>
                <div class="user-badge">${user.joined_ago}</div>
            </div>
        `).join('');
    }

    // ============ PENDING APPROVALS POLLING ============
    
    startPendingApprovalsPolling() {
        this.updatePendingApprovals();
        
        this.updateTimers.approvals = setInterval(() => {
            if (this.isPageVisible) {
                this.updatePendingApprovals();
            }
        }, this.config.approvalsUpdateInterval);
    }

    async updatePendingApprovals() {
        try {
            const response = await fetch('../api/realtime_stats.php?type=pending_approvals');
            const data = await response.json();
            
            if (data.success) {
                this.renderPendingApprovals(data);
                this.lastUpdate.approvals = new Date();
                this.log('✓ Pending approvals updated');
            }
        } catch (error) {
            this.error('Failed to update pending approvals', error);
        }
    }

    renderPendingApprovals(data) {
        const badge = document.querySelector('.pending-approvals-badge');
        if (badge) {
            badge.textContent = data.pending_count;
            badge.style.display = data.pending_count > 0 ? 'inline-block' : 'none';
        }
        
        // Update pending stat card if exists
        this.updateStatCard('pending', data.pending_count, null);
    }

    // ============ SYSTEM STATUS POLLING ============
    
    startSystemStatusPolling() {
        this.updateSystemStatus();
        
        this.updateTimers.system = setInterval(() => {
            if (this.isPageVisible) {
                this.updateSystemStatus();
            }
        }, this.config.systemUpdateInterval);
    }

    async updateSystemStatus() {
        try {
            const response = await fetch('../api/realtime_stats.php?type=system_status');
            const data = await response.json();
            
            if (data.success && data.status) {
                this.lastUpdate.system = new Date();
                this.log('✓ System status updated');
            }
        } catch (error) {
            this.error('Failed to update system status', error);
        }
    }

    // ============ CHARTS ============
    
    initializeCharts() {
        // Charts are initialized in the main HTML file
        // This method can be used to update charts with new data
    }

    async updateCharts() {
        try {
            // Update activity chart
            const activityResponse = await fetch('../api/realtime_stats.php?type=user_activity_overview&days=7');
            const activityData = await activityResponse.json();
            
            if (activityData.success && this.charts.activity) {
                // Update chart data
                // Implementation depends on Chart.js setup
            }
            
            // Update hours distribution chart
            const hoursResponse = await fetch('../api/realtime_stats.php?type=hours_distribution');
            const hoursData = await hoursResponse.json();
            
            if (hoursData.success && this.charts.hours) {
                // Update chart data
                // Implementation depends on Chart.js setup
            }
        } catch (error) {
            this.error('Failed to update charts', error);
        }
    }

    // ============ ANIMATION UTILITIES ============
    
    animateNumberChange(element, from, to) {
        const duration = 600;
        const start = Date.now();
        const diff = to - from;
        
        if (diff > 0) {
            element.style.color = '#10b981';
        } else if (diff < 0) {
            element.style.color = '#ef4444';
        }
        
        const animate = () => {
            const elapsed = Date.now() - start;
            const progress = Math.min(elapsed / duration, 1);
            const easeOutQuad = 1 - (1 - progress) * (1 - progress);
            const current = Math.round(from + diff * easeOutQuad);
            
            element.textContent = this.formatNumber(current);
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                setTimeout(() => {
                    element.style.color = '';
                }, 500);
            }
        };
        
        requestAnimationFrame(animate);
    }

    // ============ CONTROL METHODS ============
    
    pausePolling() {
        this.log('⏸️ Pausing real-time updates');
        Object.values(this.updateTimers).forEach(timer => clearInterval(timer));
        this.updateTimers = {};
    }

    resumePolling() {
        this.log('▶️ Resuming real-time updates');
        this.startStatsPolling();
        this.startActivitiesPolling();
        this.startUsersPolling();
        this.startPendingApprovalsPolling();
        this.startSystemStatusPolling();
    }

    stopPolling() {
        this.log('⏹️ Stopping all real-time updates');
        Object.values(this.updateTimers).forEach(timer => clearInterval(timer));
        this.updateTimers = {};
    }

    forceUpdate() {
        this.log('🔄 Force updating all data');
        this.updateStats();
        this.updateActivities();
        this.updateRecentUsers();
        this.updatePendingApprovals();
        this.updateSystemStatus();
    }

    // ============ UTILITY METHODS ============
    
    formatNumber(num) {
        if (num === null || num === undefined) return '0';
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    showToast(message, type = 'info') {
        // Simple toast notification
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 24px;
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
            color: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    log(...args) {
        if (this.config.debug) {
            console.log('[RealtimeDashboard]', ...args);
        }
    }

    warn(...args) {
        console.warn('[RealtimeDashboard]', ...args);
    }

    error(...args) {
        console.error('[RealtimeDashboard]', ...args);
    }

    getStatus() {
        return {
            running: Object.keys(this.updateTimers).length > 0,
            lastUpdates: this.lastUpdate,
            config: this.config,
            isPageVisible: this.isPageVisible
        };
    }
}

// ============ INITIALIZATION ============

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        window.realtimeDashboard = new RealtimeDashboard({
            statsUpdateInterval: 10000,
            activitiesUpdateInterval: 15000,
            usersUpdateInterval: 20000,
            approvalsUpdateInterval: 12000,
            systemUpdateInterval: 30000,
            autoStart: true,
            debug: false
        });
        
        console.log('%c📊 OJT Journey - Real-time Dashboard', 'font-size: 16px; font-weight: bold; color: #3b82f6;');
        console.log('%c✨ Features enabled:', 'font-size: 12px; font-weight: bold;');
        console.log('  • Real-time statistics (10s interval)');
        console.log('  • Live activities feed (15s interval)');
        console.log('  • Recent users updates (20s interval)');
        console.log('  • Pending approvals (12s interval)');
        console.log('  • System status (30s interval)');
        console.log('%c💡 Keyboard Shortcuts:', 'font-size: 12px; font-weight: bold;');
        console.log('  • Ctrl+Shift+R - Force refresh');
        console.log('  • Ctrl+Shift+P - Pause/Resume updates');
    }, 500);
});

// ============ GLOBAL UTILITIES ============

window.realtimeDashboardUtils = {
    formatNumber: (num) => window.realtimeDashboard ? window.realtimeDashboard.formatNumber(num) : num,
    getStatus: () => window.realtimeDashboard ? window.realtimeDashboard.getStatus() : null,
    forceUpdate: () => window.realtimeDashboard ? window.realtimeDashboard.forceUpdate() : null,
    start: () => window.realtimeDashboard ? window.realtimeDashboard.init() : null,
    stop: () => window.realtimeDashboard ? window.realtimeDashboard.stopPolling() : null,
    pause: () => window.realtimeDashboard ? window.realtimeDashboard.pausePolling() : null,
    resume: () => window.realtimeDashboard ? window.realtimeDashboard.resumePolling() : null,
    getLastUpdates: () => window.realtimeDashboard ? window.realtimeDashboard.lastUpdate : null
};

// Add CSS animations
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
`;
document.head.appendChild(style);