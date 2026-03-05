// File: assets/js/tasks.js
// Task Management JavaScript

let currentTaskId = null;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    initTaskManagement();
});

// Initialize task management
function initTaskManagement() {
    // Update task stats
    updateTaskStats();
    
    // Set up event listeners
    setupEventListeners();
    
    // Check for URL parameters
    checkUrlParams();
}

// Set up event listeners
function setupEventListeners() {
    // Task form submission
    const taskForm = document.getElementById('newTaskForm');
    if (taskForm) {
        taskForm.addEventListener('submit', handleTaskSubmit);
    }
    
    // Filter form submission
    const filterForm = document.getElementById('taskFilters');
    if (filterForm) {
        filterForm.addEventListener('submit', handleFilterSubmit);
    }
    
    // Modal close on overlay click
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target.id);
        }
    });
    
    // Escape key to close modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
}

// Check URL parameters for filters
function checkUrlParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const hasFilters = ['status', 'priority', 'assignee', 'search'].some(
        param => urlParams.has(param)
    );
    
    if (hasFilters) {
        // Apply active filter indicators
        updateFilterIndicators();
    }
}

// Update task statistics
function updateTaskStats() {
    fetch('../admin/api/task-stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('pendingCount').textContent = data.stats.pending || 0;
                document.getElementById('progressCount').textContent = data.stats.in_progress || 0;
                document.getElementById('completedCount').textContent = data.stats.completed || 0;
                document.getElementById('overdueCount').textContent = data.stats.overdue || 0;
            }
        })
        .catch(error => console.error('Error loading task stats:', error));
}

// Handle task form submission
function handleTaskSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    submitBtn.disabled = true;
    
    fetch('../admin/api/create-task.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task created successfully!', 'success');
            closeModal('newTaskModal');
            form.reset();
            
            // Refresh the page to show new task
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to create task', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred. Please try again.', 'error');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// Handle filter form submission
function handleFilterSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    // Update URL without page reload
    const newUrl = window.location.pathname + '?' + params.toString();
    window.history.pushState({}, '', newUrl);
    
    // Submit form normally to reload with filters
    form.submit();
}

// Reset all filters
function resetFilters() {
    window.location.href = window.location.pathname;
}

// Open new task modal
function openNewTaskModal() {
    const modal = document.getElementById('newTaskModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Set minimum date for due date
    const dueDateInput = document.getElementById('taskDueDate');
    const today = new Date().toISOString().split('T')[0];
    dueDateInput.min = today;
}

// View task details
function viewTask(taskId) {
    currentTaskId = taskId;
    
    // Show loading state
    const modalContent = document.getElementById('taskDetailsContent');
    modalContent.innerHTML = `
        <div class="loading-state">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading task details...</p>
        </div>
    `;
    
    // Open modal
    const modal = document.getElementById('taskDetailsModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Load task details
    fetch(`../admin/api/get-task.php?id=${taskId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderTaskDetails(data.task, data.comments);
            } else {
                modalContent.innerHTML = `
                    <div class="error-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>${data.message || 'Failed to load task details'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            modalContent.innerHTML = `
                <div class="error-state">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>An error occurred. Please try again.</p>
                </div>
            `;
        });
}

// Render task details
function renderTaskDetails(task, comments) {
    const modalContent = document.getElementById('taskDetailsContent');
    
    // Format date
    const formatDate = (dateString) => {
        if (!dateString) return 'Not set';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    };
    
    // Format tags
    const formatTags = (tags) => {
        if (!tags) return '';
        return tags.split(',').map(tag => 
            `<span class="tag">${tag.trim()}</span>`
        ).join('');
    };
    
    // Render comments
    const renderComments = () => {
        if (!comments || comments.length === 0) {
            return `<p class="text-muted">No comments yet.</p>`;
        }
        
        return comments.map(comment => `
            <div class="comment">
                <div class="comment-avatar">
                    ${comment.user_name ? comment.user_name.charAt(0).toUpperCase() : 'U'}
                </div>
                <div class="comment-content">
                    <div class="comment-header">
                        <span class="comment-author">${comment.user_name || 'Unknown User'}</span>
                        <span class="comment-time">${new Date(comment.created_at).toLocaleString()}</span>
                    </div>
                    <div class="comment-text">${comment.comment}</div>
                </div>
            </div>
        `).join('');
    };
    
    modalContent.innerHTML = `
        <div class="task-details">
            <!-- Task Header -->
            <div class="detail-section">
                <div class="detail-header">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h4>${task.title}</h4>
                        <div>
                            <span class="priority-badge priority-${task.priority}">
                                ${task.priority.charAt(0).toUpperCase() + task.priority.slice(1)}
                            </span>
                            <span class="status-badge status-${task.status}" style="margin-left: 0.5rem;">
                                ${task.status.replace('_', ' ').charAt(0).toUpperCase() + task.status.slice(1).replace('_', ' ')}
                            </span>
                        </div>
                    </div>
                    <p>${task.description || 'No description provided.'}</p>
                </div>
            </div>
            
            <!-- Task Info Grid -->
            <div class="detail-section">
                <h4><i class="fas fa-info-circle"></i> Task Information</h4>
                <div class="detail-grid">
                    <div class="detail-item">
                        <label>Assignee</label>
                        <div class="value">${task.assignee_name || 'Unassigned'}</div>
                    </div>
                    <div class="detail-item">
                        <label>Assigned By</label>
                        <div class="value">${task.assigned_by_name || 'Unknown'}</div>
                    </div>
                    <div class="detail-item">
                        <label>Created</label>
                        <div class="value">${formatDate(task.created_at)}</div>
                    </div>
                    <div class="detail-item">
                        <label>Due Date</label>
                        <div class="value ${task.due_date && new Date(task.due_date) < new Date() && task.status !== 'completed' ? 'text-danger' : ''}">
                            ${formatDate(task.due_date)}
                            ${task.due_date && new Date(task.due_date) < new Date() && task.status !== 'completed' ? ' (Overdue)' : ''}
                        </div>
                    </div>
                    <div class="detail-item">
                        <label>Estimated Hours</label>
                        <div class="value">${task.estimated_hours || 0} hours</div>
                    </div>
                    <div class="detail-item">
                        <label>Actual Hours</label>
                        <div class="value">${task.actual_hours || 0} hours</div>
                    </div>
                    <div class="detail-item">
                        <label>Progress</label>
                        <div class="value">
                            <div class="progress-container" style="width: 100%;">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: ${task.progress || 0}%"></div>
                                </div>
                                <span class="progress-text">${task.progress || 0}%</span>
                            </div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <label>Tags</label>
                        <div class="value">${formatTags(task.tags) || 'No tags'}</div>
                    </div>
                </div>
            </div>
            
            <!-- Comments Section -->
            <div class="detail-section">
                <h4><i class="fas fa-comments"></i> Comments</h4>
                <div class="comments-section">
                    ${renderComments()}
                </div>
                <div style="margin-top: 1rem;">
                    <textarea id="newComment" placeholder="Add a comment..." rows="3" style="width: 100%;"></textarea>
                    <button onclick="addComment(${task.id})" class="btn btn-primary" style="margin-top: 0.5rem;">
                        <i class="fas fa-paper-plane"></i> Add Comment
                    </button>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="detail-section">
                <h4><i class="fas fa-cog"></i> Actions</h4>
                <div style="display: flex; gap: 0.5rem;">
                    <button onclick="editTask(${task.id})" class="btn btn-secondary">
                        <i class="fas fa-edit"></i> Edit Task
                    </button>
                    <button onclick="updateTaskStatus(${task.id}, 'in_progress')" class="btn btn-primary" ${task.status === 'in_progress' ? 'disabled' : ''}>
                        <i class="fas fa-play"></i> Start Task
                    </button>
                    <button onclick="updateTaskStatus(${task.id}, 'completed')" class="btn btn-success" ${task.status === 'completed' ? 'disabled' : ''}>
                        <i class="fas fa-check"></i> Mark Complete
                    </button>
                    <button onclick="deleteTask(${task.id})" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Task
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Edit task
function editTask(taskId) {
    // Close details modal if open
    closeModal('taskDetailsModal');
    
    // Load task data into edit form
    fetch(`../admin/api/get-task.php?id=${taskId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateEditForm(data.task);
                openEditModal();
            } else {
                showNotification('Failed to load task data', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred', 'error');
        });
}

// Populate edit form
function populateEditForm(task) {
    currentTaskId = task.id;
    
    // Fill form fields
    document.getElementById('editTaskTitle').value = task.title;
    document.getElementById('editTaskDescription').value = task.description || '';
    document.getElementById('editTaskPriority').value = task.priority;
    document.getElementById('editTaskAssignee').value = task.assignee_id || '';
    document.getElementById('editTaskDueDate').value = task.due_date || '';
    document.getElementById('editTaskEstimatedHours').value = task.estimated_hours || '';
    document.getElementById('editTaskProgress').value = task.progress || 0;
    document.getElementById('editTaskTags').value = task.tags || '';
    document.getElementById('editTaskStatus').value = task.status;
}

// Open edit modal
function openEditModal() {
    const modal = document.getElementById('editTaskModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Update task status
function updateTaskStatus(taskId, status) {
    if (!confirm(`Are you sure you want to mark this task as ${status.replace('_', ' ')}?`)) {
        return;
    }
    
    fetch(`../admin/api/update-task-status.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            task_id: taskId,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`Task marked as ${status.replace('_', ' ')}`, 'success');
            // Reload task details
            if (document.getElementById('taskDetailsModal').classList.contains('active')) {
                viewTask(taskId);
            }
            // Update table row
            updateTaskRow(taskId, status);
            // Update stats
            updateTaskStats();
        } else {
            showNotification(data.message || 'Failed to update task', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Add comment to task
function addComment(taskId) {
    const commentInput = document.getElementById('newComment');
    const comment = commentInput.value.trim();
    
    if (!comment) {
        showNotification('Please enter a comment', 'warning');
        return;
    }
    
    fetch(`../admin/api/add-comment.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            task_id: taskId,
            comment: comment
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Comment added', 'success');
            commentInput.value = '';
            // Reload task details
            viewTask(taskId);
        } else {
            showNotification(data.message || 'Failed to add comment', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Delete task
function deleteTask(taskId) {
    if (!confirm('Are you sure you want to delete this task? This action cannot be undone.')) {
        return;
    }
    
    fetch(`../admin/api/delete-task.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            task_id: taskId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task deleted successfully', 'success');
            // Remove from table
            const row = document.querySelector(`tr[data-task-id="${taskId}"]`);
            if (row) {
                row.remove();
            }
            // Update stats
            updateTaskStats();
            // Close modal if open
            closeModal('taskDetailsModal');
        } else {
            showNotification(data.message || 'Failed to delete task', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Export tasks
function exportTasks() {
    const params = new URLSearchParams(window.location.search);
    window.open(`../admin/api/export-tasks.php?${params.toString()}`, '_blank');
}

// Close modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Close all modals
function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.classList.remove('active');
    });
    document.body.style.overflow = '';
}

// Show notification
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existing = document.querySelector('.notification');
    if (existing) {
        existing.remove();
    }
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Update filter indicators
function updateFilterIndicators() {
    const urlParams = new URLSearchParams(window.location.search);
    const activeFilters = [];
    
    if (urlParams.get('status') && urlParams.get('status') !== 'all') {
        activeFilters.push(`Status: ${urlParams.get('status')}`);
    }
    
    if (urlParams.get('priority') && urlParams.get('priority') !== 'all') {
        activeFilters.push(`Priority: ${urlParams.get('priority')}`);
    }
    
    if (urlParams.get('assignee') && urlParams.get('assignee') !== 'all') {
        const assigneeSelect = document.getElementById('assignee');
        if (assigneeSelect) {
            const selectedOption = assigneeSelect.options[assigneeSelect.selectedIndex];
            activeFilters.push(`Assignee: ${selectedOption.text}`);
        }
    }
    
    if (urlParams.get('search')) {
        activeFilters.push(`Search: "${urlParams.get('search')}"`);
    }
    
    if (activeFilters.length > 0) {
        // You can show active filters in a badge or indicator
        console.log('Active filters:', activeFilters);
    }
}

// Toggle sidebar (for mobile)
function toggleSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    sidebar.classList.toggle('mobile-open');
}