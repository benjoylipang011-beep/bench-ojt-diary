(function() {
    'use strict';
    

    let refreshInterval = null;
    let isRefreshing = false;
    
 
    async function refreshReportData() {
        if (isRefreshing) return;
        
        isRefreshing = true;
        const reportType = document.getElementById('reportType').value;
        const startDateEl = document.getElementById('startDate');
        const endDateEl   = document.getElementById('endDate');
        const startDate   = startDateEl ? startDateEl.value : '';
        // Always default end date to today so current-month entries are included
        const today       = new Date().toISOString().split('T')[0];
        const endDate     = (endDateEl && endDateEl.value) ? endDateEl.value : today;
        
        try {
            const response = await fetch(`reports_ajax.php?type=${reportType}&start_date=${startDate}&end_date=${endDate}&action=refresh&t=${Date.now()}`);
            const data = await response.json();
            
            if (data.success) {
                updateReportDisplay(data.data);
                updateLastRefreshTime();
            }
        } catch (error) {
            console.error('Error refreshing report data:', error);
        } finally {
            isRefreshing = false;
        }
    }
    
    function updateReportDisplay(data) {
    
        if (data.summary) {
            const summaryCards = document.querySelectorAll('.stat-card .stat-value');
            if (summaryCards.length > 0) {
                summaryCards[0].textContent = (data.summary.total_entries || 0);
                summaryCards[1].textContent = parseFloat(data.summary.total_hours || 0).toFixed(1) + ' hrs';
                summaryCards[2].textContent = parseFloat(data.summary.avg_hours_per_day || 0).toFixed(1) + ' hrs';
                
                if (summaryCards.length > 3) {
                    const completionRate = data.summary.total_entries > 0 
                        ? ((data.summary.completed_entries / data.summary.total_entries) * 100).toFixed(0)
                        : 0;
                    summaryCards[3].textContent = completionRate + '%';
                }
            }
        }
        
        if (data.attendance_data && data.attendance_data.length > 0) {
            updateAttendanceTable(data.attendance_data);
        }
        
        if (data.top_activities && data.top_activities.length > 0) {
            updateTopActivitiesTable(data.top_activities);
        }
        
   
        if (data.entries && data.entries.length > 0) {
            updateEntriesTable(data.entries);
        }
        
      
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
    
   
    function updateAttendanceTable(attendanceData) {
        // The AJAX data now refreshes summary stats only.
        // The weekly-grouped attendance table is server-rendered PHP and
        // doesn't need a client-side rebuild on auto-refresh (would lose
        // the week accordion state). Skip attendance table DOM rebuild.
        return;
    }
    
  
    function updateTopActivitiesTable(activities) {
        const tables = document.querySelectorAll('table.data-table');
        let targetTable = null;
        
        tables.forEach(table => {
            const headers = Array.from(table.querySelectorAll('th')).map(th => th.textContent.trim());
            if (headers.includes('Activity') && headers.includes('Supervisor')) {
                targetTable = table;
            }
        });
        
        if (!targetTable) return;
        
        const tbody = targetTable.querySelector('tbody');
        tbody.innerHTML = activities.map(activity => `
            <tr>
                <td>${activity.entry_date ? new Date(activity.entry_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}) : 'N/A'}</td>
                <td>
                    <strong>${escapeHtml(activity.title)}</strong>
                    ${activity.description ? '<br><small style="color: #64748b;">' + escapeHtml(activity.description) + '</small>' : ''}
                </td>
                <td>${parseFloat(activity.hours_spent).toFixed(2)} hrs</td>
                <td>${escapeHtml(activity.supervisor || 'N/A')}</td>
            </tr>
        `).join('');
    }
    
   
    function updateEntriesTable(entries) {
        const tables = document.querySelectorAll('table.data-table');
        let targetTable = null;
        
        tables.forEach(table => {
            const headers = Array.from(table.querySelectorAll('th')).map(th => th.textContent.trim());
            if (headers.includes('Title') && headers.includes('Status') && !headers.includes('Supervisor')) {
                targetTable = table;
            }
        });
        
        if (!targetTable) return;
        
        const tbody = targetTable.querySelector('tbody');
        tbody.innerHTML = entries.map(entry => `
            <tr>
                <td>${new Date(entry.entry_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'})}</td>
                <td>
                    <strong>${escapeHtml(entry.title)}</strong>
                    ${entry.description ? '<br><small style="color: #64748b;">' + escapeHtml(entry.description) + '</small>' : ''}
                </td>
                <td>${parseFloat(entry.hours_spent).toFixed(2)} hrs</td>
                <td>
                    <span class="status-badge status-${entry.status}">
                        ${entry.status.replace('_', ' ').split(' ').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ')}
                    </span>
                </td>
            </tr>
        `).join('');
    }
    
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    
    function updateLastRefreshTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString();
        
        let refreshIndicator = document.getElementById('lastRefreshTime');
        if (!refreshIndicator) {
            refreshIndicator = document.createElement('div');
            refreshIndicator.id = 'lastRefreshTime';
            refreshIndicator.style.cssText = 'font-size: 0.75rem; color: #64748b; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.25rem;';
            
            const reportContent = document.querySelector('.report-content');
            if (reportContent) {
                const firstChild = reportContent.querySelector('.summary-grid');
                if (firstChild) {
                    reportContent.insertBefore(refreshIndicator, firstChild);
                }
            }
        }
        
        refreshIndicator.innerHTML = `<i data-lucide="refresh-cw" style="width: 12px; height: 12px;"></i> Last updated: ${timeString}`;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }
    
   
    function startAutoRefresh() {
        if (refreshInterval) return;
        
        refreshInterval = setInterval(refreshReportData, 10000);
        
       
        updateLastRefreshTime();
    }
    
   
    function stopAutoRefresh() {
        if (refreshInterval) {
            clearInterval(refreshInterval);
            refreshInterval = null;
        }
    }
    
   
    document.addEventListener('DOMContentLoaded', function() {
        startAutoRefresh();
        
        
        const filterActions = document.querySelector('.filter-actions');
        if (filterActions) {
            const refreshBtn = document.createElement('button');
            refreshBtn.type = 'button';
            refreshBtn.className = 'btn-secondary';
            refreshBtn.style.cssText = 'margin-left: 0.5rem;';
            refreshBtn.innerHTML = '<i data-lucide="refresh-cw"></i> <span>Refresh Now</span>';
            refreshBtn.onclick = function() {
                this.innerHTML = '<i data-lucide="loader" class="spinning"></i> <span>Refreshing...</span>';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                refreshReportData().then(() => {
                    this.innerHTML = '<i data-lucide="refresh-cw"></i> <span>Refresh Now</span>';
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                });
            };
            
            filterActions.appendChild(refreshBtn);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        
        
        const reportForm = document.getElementById('reportForm');
        if (reportForm) {
            reportForm.addEventListener('submit', function() {
                stopAutoRefresh();
            });
        }
    });
    
 
    window.addEventListener('beforeunload', stopAutoRefresh);
    
    
    window.realtimeReports = {
        start: startAutoRefresh,
        stop: stopAutoRefresh,
        refresh: refreshReportData
    };
})();