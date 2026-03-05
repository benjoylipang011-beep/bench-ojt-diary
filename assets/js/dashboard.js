// Dashboard enhancement functions
class DashboardManager {
    constructor() {
        this.updateInterval = null;
        this.updateFrequency = 30000; // 30 seconds
        this.charts = {};
    }

    init() {
        this.setupEventListeners();
        this.fetchInitialData();
        this.startAutoRefresh();
    }

    setupEventListeners() {
        // Refresh button
        document.getElementById('refreshBtn')?.addEventListener('click', () => {
            this.refreshData();
        });

        // Chart period selector
        document.getElementById('chartPeriod')?.addEventListener('change', (e) => {
            this.updateChartPeriod(e.target.value);
        });

        // Real-time toggle
        document.getElementById('realtimeToggle')?.addEventListener('change', (e) => {
            if (e.target.checked) {
                this.startAutoRefresh();
            } else {
                this.stopAutoRefresh();
            }
        });
    }

    async fetchInitialData() {
        try {
            await this.fetchDashboardData();
        } catch (error) {
            console.error('Failed to fetch initial data:', error);
            this.showNotification('Failed to load dashboard data', 'error');
        }
    }

    async fetchDashboardData() {
        const response = await fetch('../api/dashboard_data.php');
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return await response.json();
    }

    async refreshData() {
        const refreshBtn = document.getElementById('refreshBtn');
        const originalHtml = refreshBtn.innerHTML;
        
        // Add loading state
        refreshBtn.innerHTML = '<i data-lucide="loader" class="animate-spin"></i>';
        refreshBtn.disabled = true;
        
        try {
            const data = await this.fetchDashboardData();
            this.updateUI(data);
            this.showNotification('Dashboard updated successfully', 'success');
        } catch (error) {
            console.error('Failed to refresh data:', error);
            this.showNotification('Failed to update dashboard', 'error');
        } finally {
            // Restore button state
            setTimeout(() => {
                refreshBtn.innerHTML = originalHtml;
                refreshBtn.disabled = false;
                lucide.createIcons();
            }, 500);
        }
    }

    updateUI(data) {
        if (!data.success) {
            throw new Error(data.error || 'Invalid data received');
        }

        // Update stats
        this.updateStats(data);
        
        // Update charts
        this.updateCharts(data);
        
        // Update tables
        this.updateTables(data);
        
        // Update timestamp
        this.updateTimestamp(data.timestamp);
        
        // Add visual feedback
        this.highlightUpdates();
    }

    updateStats(data) {
        // Implement based on your specific stat card IDs
        // This will depend on your HTML structure
    }

    updateCharts(data) {
        // Update your Chart.js instances here
    }

    updateTables(data) {
        // Update your data tables here
    }

    updateTimestamp(timestamp) {
        const element = document.getElementById('lastUpdated');
        if (element) {
            element.textContent = `Last updated: ${new Date(timestamp).toLocaleTimeString()}`;
        }
    }

    highlightUpdates() {
        // Add highlight animation to updated elements
        const elements = document.querySelectorAll('[data-update]');
        elements.forEach(el => {
            el.classList.add('highlight');
            setTimeout(() => el.classList.remove('highlight'), 1000);
        });
    }

    startAutoRefresh() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }
        
        this.updateInterval = setInterval(() => {
            this.refreshData();
        }, this.updateFrequency);
    }

    stopAutoRefresh() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i data-lucide="${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'info'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        lucide.createIcons();
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    updateChartPeriod(period) {
        // Implement chart period updates
        console.log('Updating chart period to:', period);
        // You would typically fetch new data for the selected period
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    const dashboard = new DashboardManager();
    dashboard.init();
});