<?php
// categories.php - Task Categories Management
require_once '../../includes/session.php';
requireAdmin();

$user_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';
$admin_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin';
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $user_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Categories - Bench OJT Journey</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../assets/css/admin-main.css">
    <link rel="stylesheet" href="../../assets/css/task-management.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- JavaScript -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body data-theme="<?php echo $user_theme; ?>">
    <div class="admin-container">
        <?php include '../admin_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content-wrapper" id="mainContent">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <div class="mobile-header-title">
                    <h1>Task Categories</h1>
                </div>
            </div>
            
            <!-- Categories Dashboard -->
            <div class="dashboard-container">
                <div class="page-header">
                    <div class="header-content">
                        <h1 class="page-title">Task Categories</h1>
                        <p class="page-subtitle">Organize tasks into categories for better management</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn-secondary" onclick="window.location.href='manage-tasks.php'">
                            <i class="fas fa-arrow-left"></i>
                            Back to Tasks
                        </button>
                        <button class="btn-primary" onclick="openAddCategoryModal()">
                            <i class="fas fa-plus"></i>
                            Add Category
                        </button>
                    </div>
                </div>
                
                <!-- Loading State -->
                <div id="loadingState" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <p style="margin-top: 1rem; color: var(--text-secondary);">Loading categories...</p>
                </div>
                
                <!-- Categories Grid -->
                <div class="task-grid-view" id="categoriesGrid" style="display: none;">
                    <!-- Categories will be loaded here dynamically -->
                </div>
                
                <!-- Empty State -->
                <div id="emptyState" style="display: none; text-align: center; padding: 3rem;">
                    <i class="fas fa-folder-open" style="font-size: 4rem; color: var(--text-secondary); opacity: 0.5;"></i>
                    <h3 style="margin-top: 1rem; color: var(--text-primary);">No Categories Found</h3>
                    <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Create your first category to get started</p>
                    <button class="btn-primary" onclick="openAddCategoryModal()">
                        <i class="fas fa-plus"></i>
                        Add Category
                    </button>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Category Modal -->
    <div class="task-details-modal" id="addCategoryModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Category</h3>
                <button class="action-btn" onclick="closeAddCategoryModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="addCategoryForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Category Name <span style="color: red;">*</span></label>
                            <input type="text" class="form-input" name="name" placeholder="Enter category name" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Color <span style="color: red;">*</span></label>
                            <input type="color" class="form-input" name="color" value="#6366f1" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-textarea" name="description" placeholder="Enter category description..." rows="3"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="closeAddCategoryModal()">
                            Cancel
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i>
                            Save Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="task-details-modal" id="editCategoryModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Category</h3>
                <button class="action-btn" onclick="closeEditCategoryModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="editCategoryForm">
                    <input type="hidden" name="id" id="editCategoryId">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Category Name <span style="color: red;">*</span></label>
                            <input type="text" class="form-input" name="name" id="editCategoryName" placeholder="Enter category name" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Color <span style="color: red;">*</span></label>
                            <input type="color" class="form-input" name="color" id="editCategoryColor" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-textarea" name="description" id="editCategoryDescription" placeholder="Enter category description..." rows="3"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="closeEditCategoryModal()">
                            Cancel
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i>
                            Update Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Load categories on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
        });
        
        // Load categories from API
        function loadCategories() {
            fetch('../../api/get-categories.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loadingState').style.display = 'none';
                    
                    if (data.success && data.categories.length > 0) {
                        displayCategories(data.categories);
                    } else {
                        document.getElementById('emptyState').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error loading categories:', error);
                    document.getElementById('loadingState').style.display = 'none';
                    showToast('Error loading categories', 'error');
                });
        }
        
        // Display categories in grid
        function displayCategories(categories) {
            const grid = document.getElementById('categoriesGrid');
            grid.innerHTML = '';
            grid.style.display = 'grid';
            
            categories.forEach(category => {
                const card = document.createElement('div');
                card.className = 'task-card';
                card.innerHTML = `
                    <div class="task-card-header">
                        <span class="category-color" style="background: ${category.color};"></span>
                    </div>
                    <h3 class="task-title">${escapeHtml(category.name)}</h3>
                    <p class="task-description">${escapeHtml(category.description || 'No description')}</p>
                    <div class="task-meta">
                        <div class="task-meta-item">
                            <i class="fas fa-tasks"></i>
                            <span>${category.task_count} Task${category.task_count !== 1 ? 's' : ''}</span>
                        </div>
                    </div>
                    <div class="task-footer">
                        <div class="task-actions">
                            <button class="action-btn edit" title="Edit" onclick='editCategory(${JSON.stringify(category)})'>
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn delete" title="Delete" onclick="deleteCategory(${category.id}, '${escapeHtml(category.name)}', ${category.task_count})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
                grid.appendChild(card);
            });
        }
        
        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Modal functions
        function openAddCategoryModal() {
            document.getElementById('addCategoryModal').style.display = 'flex';
        }
        
        function closeAddCategoryModal() {
            document.getElementById('addCategoryModal').style.display = 'none';
            document.getElementById('addCategoryForm').reset();
        }
        
        function openEditCategoryModal() {
            document.getElementById('editCategoryModal').style.display = 'flex';
        }
        
        function closeEditCategoryModal() {
            document.getElementById('editCategoryModal').style.display = 'none';
            document.getElementById('editCategoryForm').reset();
        }
        
        // Add category form submission
        document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('../../api/create-category.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Category created successfully!', 'success');
                    closeAddCategoryModal();
                    setTimeout(() => {
                        loadCategories();
                    }, 500);
                } else {
                    showToast(data.message || 'Error creating category', 'error');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error creating category', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Edit category form submission
        document.getElementById('editCategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('../../api/update-category.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Category updated successfully!', 'success');
                    closeEditCategoryModal();
                    setTimeout(() => {
                        loadCategories();
                    }, 500);
                } else {
                    showToast(data.message || 'Error updating category', 'error');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error updating category', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
        
        // Category actions
        function editCategory(category) {
            document.getElementById('editCategoryId').value = category.id;
            document.getElementById('editCategoryName').value = category.name;
            document.getElementById('editCategoryColor').value = category.color;
            document.getElementById('editCategoryDescription').value = category.description || '';
            openEditCategoryModal();
        }
        
        function deleteCategory(categoryId, categoryName, taskCount) {
            if (taskCount > 0) {
                showToast(`Cannot delete "${categoryName}". It is being used by ${taskCount} task(s).`, 'error');
                return;
            }
            
            if (confirm(`Are you sure you want to delete "${categoryName}"?`)) {
                // AJAX call to delete category
                fetch(`../../api/delete-category.php?id=${categoryId}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Category deleted successfully', 'success');
                        setTimeout(() => loadCategories(), 500);
                    } else {
                        showToast(data.message || 'Error deleting category', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error deleting category', 'error');
                });
            }
        }
        
        // Toast notification
        function showToast(message, type = 'info') {
            // Remove any existing toasts
            const existingToast = document.querySelector('.toast');
            if (existingToast) {
                existingToast.remove();
            }
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()">&times;</button>
            `;
            
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 5000);
        }
        
        // Close modal when clicking outside
        document.getElementById('addCategoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddCategoryModal();
            }
        });
        
        document.getElementById('editCategoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditCategoryModal();
            }
        });
    </script>
    
    <style>
        /* Additional styles for categories.php */
        .category-color {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            display: inline-block;
        }
        
        .task-card .category-color {
            width: 100%;
            height: 4px;
            border-radius: 2px;
            margin-bottom: 1rem;
        }
        
        input[type="color"] {
            width: 100%;
            height: 40px;
            border: none;
            border-radius: 0.5rem;
            padding: 0;
            cursor: pointer;
        }
        
        input[type="color"]::-webkit-color-swatch-wrapper {
            padding: 0;
        }
        
        input[type="color"]::-webkit-color-swatch {
            border: none;
            border-radius: 0.5rem;
        }
        
        /* Toast styles */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        }
        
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
        
        .toast.success {
            border-left: 4px solid #10b981;
        }
        
        .toast.error {
            border-left: 4px solid #ef4444;
        }
        
        .toast.info {
            border-left: 4px solid #3b82f6;
        }
        
        .toast i {
            font-size: 1.25rem;
        }
        
        .toast.success i {
            color: #10b981;
        }
        
        .toast.error i {
            color: #ef4444;
        }
        
        .toast.info i {
            color: #3b82f6;
        }
        
        .toast button {
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0;
            margin-left: 1rem;
        }
        
        .toast button:hover {
            color: var(--text-primary);
        }
    </style>
</body>
</html>