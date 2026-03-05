// charts.js - Chart configurations

// Initialize Activity Chart
function initActivityChart() {
    const ctx = document.getElementById('activityChart');
    if (!ctx) return;

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'User Logins',
                data: [65, 78, 66, 84, 105, 92, 78],
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                tension: 0.4,
                fill: true,
                borderWidth: 2
            }, {
                label: 'OJT Entries',
                data: [45, 58, 46, 64, 85, 72, 58],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.7)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 6
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            },
            elements: {
                point: {
                    radius: 4,
                    hoverRadius: 6,
                    backgroundColor: '#fff'
                }
            }
        }
    });

    // Store chart reference
    window.activityChart = chart;
}

// Initialize Hours Chart with ApexCharts
function initHoursChart() {
    const el = document.getElementById('hoursChart');
    if (!el) return;

    const options = {
        series: [{
            name: 'Hours Completed',
            data: [40, 55, 57, 56, 61, 58, 63, 60, 66, 70]
        }],
        chart: {
            type: 'bar',
            height: 300,
            toolbar: {
                show: false
            },
            zoom: {
                enabled: false
            }
        },
        plotOptions: {
            bar: {
                borderRadius: 4,
                horizontal: false,
                columnWidth: '55%',
                dataLabels: {
                    position: 'top'
                }
            }
        },
        dataLabels: {
            enabled: false
        },
        stroke: {
            show: true,
            width: 2,
            colors: ['transparent']
        },
        xaxis: {
            categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'],
            axisBorder: {
                show: false
            },
            axisTicks: {
                show: false
            },
            labels: {
                style: {
                    colors: '#64748b',
                    fontSize: '12px'
                }
            }
        },
        yaxis: {
            title: {
                text: 'Hours',
                style: {
                    color: '#64748b',
                    fontSize: '12px'
                }
            },
            labels: {
                style: {
                    colors: '#64748b',
                    fontSize: '12px'
                }
            }
        },
        fill: {
            opacity: 1,
            colors: ['#6366f1']
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return val + " hours";
                }
            }
        },
        grid: {
            borderColor: '#f1f5f9',
            strokeDashArray: 4
        },
        responsive: [{
            breakpoint: 640,
            options: {
                chart: {
                    height: 250
                }
            }
        }]
    };

    const chart = new ApexCharts(el, options);
    chart.render();
    window.hoursChart = chart;
}

// Update charts on period change
document.addEventListener('DOMContentLoaded', function() {
    const activityPeriod = document.getElementById('activityPeriod');
    const hoursPeriod = document.getElementById('hoursPeriod');

    if (activityPeriod) {
        activityPeriod.addEventListener('change', function(e) {
            updateActivityChartData(e.target.value);
        });
    }

    if (hoursPeriod) {
        hoursPeriod.addEventListener('change', function(e) {
            updateHoursChartData(e.target.value);
        });
    }
});

// Update activity chart data
async function updateActivityChartData(period) {
    try {
        const response = await fetch(`/admin/api/charts/activity.php?period=${period}`);
        const data = await response.json();

        if (window.activityChart && data) {
            window.activityChart.data.labels = data.labels;
            window.activityChart.data.datasets[0].data = data.user_logins;
            window.activityChart.data.datasets[1].data = data.ojt_entries;
            window.activityChart.update();
        }
    } catch (error) {
        console.error('Failed to update activity chart:', error);
    }
}

// Update hours chart data
async function updateHoursChartData(period) {
    try {
        const response = await fetch(`/admin/api/charts/hours.php?period=${period}`);
        const data = await response.json();

        if (window.hoursChart && data) {
            window.hoursChart.updateSeries([{
                data: data.hours
            }]);

            window.hoursChart.updateOptions({
                xaxis: {
                    categories: data.labels
                }
            });
        }
    } catch (error) {
        console.error('Failed to update hours chart:', error);
    }
}

// Dashboard animations
function initDashboardAnimations() {
    // Add staggered animation to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 100}ms`;
        card.classList.add('animate-fade-in');
    });

    // Add hover animation to dashboard cards
    const dashboardCards = document.querySelectorAll('.dashboard-card');
    dashboardCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-2px)';
            card.style.boxShadow = 'var(--shadow-xl)';
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = 'translateY(0)';
            card.style.boxShadow = 'none';
        });
    });

    // Initialize tooltips
    initTooltips();
}

// Tooltip functionality
function initTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(event) {
    const tooltipText = event.target.getAttribute('data-tooltip');
    if (!tooltipText) return;

    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = tooltipText;
    
    document.body.appendChild(tooltip);
    
    const rect = event.target.getBoundingClientRect();
    tooltip.style.left = `${rect.left + rect.width / 2 - tooltip.offsetWidth / 2}px`;
    tooltip.style.top = `${rect.top - tooltip.offsetHeight - 10}px`;
    
    event.target.tooltipElement = tooltip;
}

function hideTooltip(event) {
    if (event.target.tooltipElement) {
        event.target.tooltipElement.remove();
        event.target.tooltipElement = null;
    }
}

// Add custom tooltip styles
const tooltipStyle = document.createElement('style');
tooltipStyle.textContent = `
    .custom-tooltip {
        position: fixed;
        background: var(--bg-card);
        color: var(--text-primary);
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        font-weight: 500;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--border-light);
        z-index: 9999;
        pointer-events: none;
        white-space: nowrap;
        animation: tooltipFadeIn 0.2s ease;
    }
    
    @keyframes tooltipFadeIn {
        from {
            opacity: 0;
            transform: translateY(5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(tooltipStyle);