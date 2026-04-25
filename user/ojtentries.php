<?php

require_once '../config/config.php';
require_login();
$is_in_user_dir = true;

try {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $_SESSION['photo'] = $user_data['profile_picture'] ? '../' . $user_data['profile_picture'] : null;
    }
} catch (Exception $e) {
  
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OJT Entries - Bench OJT Journey</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/ojtentries.css">
    <link rel="icon" type="image/x-icon" href="../assets/images/58b1de71e2c14cdd7137b1576be80fcb_o.jpg">
    <script src="https://unpkg.com/lucide@latest"></script>
   
    <style>
        :root {
            --primary-color: #10b981;
            --primary-light: #34d399;
            --primary-gradient: linear-gradient(135deg, #34d399 0%, #10b981 100%);
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
            .entries-container {
                padding: 12px;
            }
            .entries-header {
                flex-direction: column;
                gap: 12px;
            }
            .entries-header h1 {
                font-size: 20px !important;
            }
            .btn-primary {
                width: 100%;
            }
            .entries-stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
        }
        
        @media (max-width: 480px) {
            .entries-stats-grid {
                grid-template-columns: 1fr;
            }
            .entries-table th, .entries-table td {
                padding: 8px !important;
                font-size: 11px;
            }
        }
        
        .mobile-menu-button {
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 1000;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 14px;
            cursor: pointer;
            display: none;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: flex;
            }
        }
        
        * {
            transition: all 0.3s ease;
        }

        @keyframes highlightTask {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.02);
            }
        }

       
        .assigned-tasks-section {
            margin-top: 28px;
            margin-bottom: 8px;
        }
        .assigned-tasks-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            gap: 12px;
        }
        .assigned-tasks-header h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .assigned-tasks-header h2 i {
            width: 22px;
            height: 22px;
            color: var(--primary-color);
        }
        .task-count-badge {
            background: var(--primary-gradient);
            color: #fff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 20px;
            margin-left: 4px;
        }
        .assigned-tasks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 14px;
        }
        .task-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .task-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
        }
        .task-card-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: #1e293b;
            line-height: 1.35;
        }
        .task-card-desc {
            font-size: 0.82rem;
            color: #64748b;
            line-height: 1.45;
        }
        .task-card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.78rem;
            color: #64748b;
        }
        .task-card-meta span {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .task-card-meta i {
            width: 14px;
            height: 14px;
            color: var(--primary-color);
        }
        .priority-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .priority-badge.low    { background: #dbeafe; color: #1d4ed8; }
        .priority-badge.medium { background: #fef3c7; color: #b45309; }
        .priority-badge.high   { background: #fee2e2; color: #dc2626; }
        .priority-badge.urgent { background: #fce7f3; color: #db2777; }
        /* ─── Task Progress Bar Styles ─── */
.task-progress-container {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #e2e8f0;
}

.task-progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
}

.task-progress-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.task-progress-percent {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--primary-color);
}

.task-progress-bar {
    width: 100%;
    height: 8px;
    background: #f1f5f9;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 4px;
}

.task-progress-fill {
    height: 100%;
    background: var(--primary-gradient);
    border-radius: 10px;
    transition: width 0.4s ease;
}

.task-progress-stats {
    font-size: 0.7rem;
    color: #94a3b8;
    text-align: right;
}

        .btn-start-task {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
            color: #065f46;
            border: none;
            border-radius: 9px;
            padding: 8px 16px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            align-self: flex-start;
            box-shadow: 0 2px 6px rgba(16,185,129,0.25);
        }
        .btn-start-task:hover {
            background: linear-gradient(135deg, #6ee7b7 0%, #34d399 100%);
            box-shadow: 0 3px 10px rgba(16,185,129,0.35);
        }
        .btn-start-task i {
            width: 15px;
            height: 15px;
        }

        .assigned-tasks-empty {
            color: #94a3b8;
            font-size: 0.88rem;
            padding: 18px 0 4px;
            text-align: center;
        }

      
        .linked-task-hint {
            font-size: 0.76rem;
            color: #10b981;
            font-weight: 600;
            margin-top: 3px;
        }
        #linkedTaskSelect {
            border: 2px solid #10b981 !important;
            background: #f0fdf4;
        }
        #linkedTaskSelect option:first-child {
            color: #94a3b8;
        }

        @media (max-width: 480px) {
            .assigned-tasks-grid { grid-template-columns: 1fr; }
        }

        /* ─── Approval Column: badge + admin name ─── */
        .approval-badge-wrap {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .approval-admin-name {
            font-size: 0.72rem;
            color: #64748b;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 3px;
            white-space: nowrap;
        }

        /* ─── Admin Comment Column ─── */
        .admin-comment-cell {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            max-width: 220px;
        }
        .admin-comment-icon {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
            color: #f59e0b;
            margin-top: 2px;
        }
        .admin-comment-text {
            font-size: 0.8rem;
            color: #475569;
            line-height: 1.45;
            word-break: break-word;
            font-style: italic;
        }
        .admin-comment-none {
            font-size: 0.82rem;
            color: #cbd5e1;
        }

        /* Image Lightbox */
        #imageLightbox {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(0,0,0,0.88);
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 16px;
        }
        #imageLightbox.open { display: flex; }
        #lightboxImg {
            max-width: 90vw;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.6);
            object-fit: contain;
            cursor: zoom-out;
        }
        #lightboxActions {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .lightbox-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 20px;
            border-radius: 9px;
            font-size: 0.88rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        .lightbox-btn.download {
            background: linear-gradient(135deg, #34d399 0%, #10b981 100%);
            color: #fff;
            box-shadow: 0 3px 10px rgba(16,185,129,0.35);
        }
        .lightbox-btn.download:hover { filter: brightness(1.1); }
        .lightbox-btn.close-lb {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .lightbox-btn.close-lb:hover { background: rgba(255,255,255,0.22); }
        .image-preview-item img { cursor: zoom-in; }

        /* Upload choice buttons */
        .upload-choice-row {
            display: flex;
            gap: 10px;
        }
        .upload-choice-btn {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 16px 10px;
            border: 2px dashed #d1fae5;
            border-radius: 12px;
            background: #f0fdf4;
            color: #065f46;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .upload-choice-btn:hover {
            border-color: #10b981;
            background: #d1fae5;
            box-shadow: 0 2px 8px rgba(16,185,129,0.2);
        }
        .upload-choice-btn i { color: #10b981; }
        @media (max-width: 480px) {
            .upload-choice-row { flex-direction: column; }
        }

    </style>
</head>
<body>
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content" id="mainContent">
        <div class="entries-container">
            <div class="entries-header">
                <div>
                    <h1 style="font-size: 2rem; font-weight: 700; color: #1e293b; margin-bottom: 0.5rem;">OJT Entries</h1>
                    <p style="color: #64748b;">Manage and track your on-the-job training activities</p>
                </div>
                <button class="btn-primary" id="addEntryBtn">
                    <i data-lucide="plus"></i>
                    <span>Add New Entry</span>
                </button>
            </div>
            
            <div class="entries-stats-grid">
                <div class="stat-card-ojt total">
                    <div class="stat-card-content">
                        <div class="stat-card-numbers">
                            <h3 id="totalEntries">0</h3>
                            <p>Total Entries</p>
                        </div>
                        <div class="stat-card-icon total-bg">
                            <i data-lucide="file-text"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card-ojt completed">
                    <div class="stat-card-content">
                        <div class="stat-card-numbers">
                            <h3 id="completedEntries">0</h3>
                            <p>Completed</p>
                        </div>
                        <div class="stat-card-icon completed-bg">
                            <i data-lucide="check-circle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card-ojt in-progress">
                    <div class="stat-card-content">
                        <div class="stat-card-numbers">
                            <h3 id="inProgressEntries">0</h3>
                            <p>In Progress</p>
                        </div>
                        <div class="stat-card-icon progress-bg">
                            <i data-lucide="clock"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card-ojt hours">
                    <div class="stat-card-content">
                        <div class="stat-card-numbers">
                            <h3 id="totalHours">0</h3>
                            <p>Total Hours</p>
                        </div>
                        <div class="stat-card-icon hours-bg">
                            <i data-lucide="timer"></i>
                        </div>
                    </div>
                </div>
            </div>

          
            <div class="assigned-tasks-section" id="assigned-tasks">
                <div class="assigned-tasks-header">
                    <h2>
                        <i data-lucide="clipboard-check"></i>
                        Assigned Tasks
                        <span class="task-count-badge" id="taskCountBadge">0</span>
                    </h2>
                </div>
                <p class="assigned-tasks-empty" id="assignedTasksEmpty" style="display:none;">No assigned tasks at the moment.</p>
                <div class="assigned-tasks-grid" id="assignedTasksGrid"></div>
            </div>

            <div class="search-filter-container">
                <div class="search-box">
                    <i data-lucide="search"></i>
                    <input type="text" id="searchInput" placeholder="Search entries...">
                </div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="pending">Pending</button>
                    <button class="filter-btn" data-filter="in_progress">In Progress</button>
                    <button class="filter-btn" data-filter="completed">Completed</button>
                </div>
            </div>
            
            <div class="entries-table-container">
                <div class="table-responsive">
                    <table class="entries-table">
                        <thead>
                            <tr>
                                <th>Entry</th>
                                <th>Date</th>
                                <th>Hours</th>
                                <th>Status</th>
                                <th>Approval</th>
                                <th>Comment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="entriesTableBody">
                        </tbody>
                    </table>
                </div>
                
                <div class="empty-state" id="emptyState" style="display: none;">
                    <i data-lucide="folder-open"></i>
                    <h3>No entries found</h3>
                    <p>Start by adding your first OJT entry</p>
                    <button class="btn-primary" id="addFirstEntryBtn">
                        <i data-lucide="plus"></i>
                        <span>Add First Entry</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div id="entryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New OJT Entry</h2>
                <button class="modal-close" id="modalClose">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form id="entryForm">
                <div class="modal-body">
                    <input type="hidden" id="entryId">
                    
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" id="title" required placeholder="e.g., Database Design Workshop">
                    </div>

                    <div class="form-group" id="linkedTaskGroup" style="display:none;">
                        <label for="linkedTaskSelect">Link to Assigned Task</label>
                        <select id="linkedTaskSelect">
                            <option value="">— None (free entry) —</option>
                        </select>
                        <p class="linked-task-hint" id="linkedTaskHint" style="display:none;">
                            <i data-lucide="info" style="width:13px;height:13px;vertical-align:middle;"></i>
                            Selecting a task will auto-fill the title &amp; description and set status to <strong>In Progress</strong>.
                        </p>
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" required placeholder="Describe what you learned or accomplished..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="entryDate">Date Of Entry *</label>
                        <input type="date" id="entryDate" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="hoursSpent">Hours Spent *</label>
                        <input type="number" id="hoursSpent" required min="0" max="24" step="0.5" value="4" placeholder="e.g., 8">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" required>
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="supervisor">Supervisor (Optional)</label>
                        <input type="text" id="supervisor" placeholder="e.g., John Doe">
                    </div>
                    
                    <div class="form-group">
                        <label for="skills">Skills Learned (Optional)</label>
                        <input type="text" id="skills" placeholder="e.g., SQL, Python, React">
                    </div>
                    
                    <div class="form-group">
                        <label>Upload Images (Optional)</label>
                        <div class="upload-choice-row">
                            <button type="button" class="upload-choice-btn" id="btnOpenCamera">
                                <i data-lucide="camera" style="width:22px;height:22px;"></i>
                                <span>Open Camera</span>
                            </button>
                            <button type="button" class="upload-choice-btn" id="btnChooseFile">
                                <i data-lucide="image" style="width:22px;height:22px;"></i>
                                <span>Choose from Device</span>
                            </button>
                        </div>

                        <!-- gallery picker -->
                        <input type="file" id="imageUpload" multiple accept="image/*" style="display:none;">
                    </div>
                    
                    <div id="imagePreviewContainer" class="image-preview-container" style="display: none;">
                        <label>Selected Images:</label>
                        <div id="imagePreviewGrid" class="image-preview-grid"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="modalCancel">Cancel</button>
                    <button type="submit" class="btn-primary">
                        <i data-lucide="save"></i>
                        <span id="submitText">Add Entry</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="deleteModal" class="modal">
        <div class="modal-content delete-modal-content">
            <div class="modal-body">
                <div class="delete-icon">
                    <i data-lucide="trash-2" style="width: 32px; height: 32px;"></i>
                </div>
                <h3>Delete Entry?</h3>
                <p>Are you sure you want to delete this entry? This action cannot be undone.</p>
            </div>
            <div class="modal-footer" style="justify-content: center;">
                <button class="btn-secondary" id="deleteCancel">Cancel</button>
                <button class="btn-primary btn-danger" id="deleteConfirm">
                    <i data-lucide="trash-2"></i>
                    <span>Delete</span>
                </button>
            </div>
            <button class="modal-close" id="deleteModalClose" style="position: absolute; top: 1rem; right: 1rem;">
                <i data-lucide="x"></i>
            </button>
        </div>
    </div>
    
    
    <script>
        let ojtEntries = [];
        let selectedImages = []; 
        
        let currentFilter = 'all';
        let currentSearch = '';
        let isEditing = false;
        let entryToDelete = null;
        
        const entriesTableBody = document.getElementById('entriesTableBody');
        const emptyState = document.getElementById('emptyState');
        const searchInput = document.getElementById('searchInput');
        const filterButtons = document.querySelectorAll('.filter-btn');
        const addEntryBtn = document.getElementById('addEntryBtn');
        const addFirstEntryBtn = document.getElementById('addFirstEntryBtn');
        const entryModal = document.getElementById('entryModal');
        const deleteModal = document.getElementById('deleteModal');
        const entryForm = document.getElementById('entryForm');
        const mobileOverlay = document.getElementById('mobileOverlay');
        const mainContent = document.getElementById('mainContent');
        const sidebar = document.getElementById('sidebarContainer');
        
        async function initPage() {
            console.log('Initializing OJT Entries page...');
            await loadEntriesFromDB();
            loadEntries();
            await updateStats();
            setupEventListeners();
            setupMobileSidebar();
            lucide.createIcons();
            
            const params = new URLSearchParams(window.location.search);
            const action = params.get('action');
            const entryId = params.get('id');
            
            if (action && entryId) {
                if (action === 'edit') {
                    editEntry(parseInt(entryId));
                } else if (action === 'view') {
                    viewEntry(parseInt(entryId));
                }
                window.history.replaceState({}, document.title, 'ojtentries.php');
            }
            
            if (localStorage.getItem('openAddEntryModal') === 'true') {
                localStorage.removeItem('openAddEntryModal');
                openAddModal();
            }
        }
        
        async function loadEntriesFromDB() {
            try {
                const response = await fetch('../api/api_entries.php?action=fetch');
                const result = await response.json();
                
                if (result.success) {
                    ojtEntries = result.data || [];
                } else {
                    console.error('Failed to load entries:', result.message);
                    showToast('Failed to load entries', 'error');
                    ojtEntries = [];
                }
            } catch (error) {
                console.error('Error loading entries:', error);
                showToast('Error loading entries', 'error');
                ojtEntries = [];
            }
        }
        
        function setupMobileSidebar() {
            const menuButton = document.querySelector('[data-menu-toggle]');
            if (menuButton) {
                menuButton.addEventListener('click', () => {
                    sidebar.classList.toggle('mobile-open');
                    mobileOverlay.classList.toggle('active');
                    document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
                });
            }
            
            mobileOverlay.addEventListener('click', () => {
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            });
        }
        
        function loadEntries() {
            let filteredEntries = ojtEntries;
            
            if (currentFilter !== 'all') {
                filteredEntries = filteredEntries.filter(entry => entry.status === currentFilter);
            }
            
            if (currentSearch) {
                const searchLower = currentSearch.toLowerCase();
                filteredEntries = filteredEntries.filter(entry => 
                    entry.title.toLowerCase().includes(searchLower) ||
                    entry.description.toLowerCase().includes(searchLower) ||
                    (entry.supervisor && entry.supervisor.toLowerCase().includes(searchLower)) ||
                    (entry.skills && entry.skills.toLowerCase().includes(searchLower))
                );
            }
            
            if (filteredEntries.length === 0) {
                entriesTableBody.style.display = 'none';
                emptyState.style.display = 'flex';
            } else {
                entriesTableBody.style.display = '';
                emptyState.style.display = 'none';
                
                entriesTableBody.innerHTML = filteredEntries.map(entry => {
                    const entryDate = new Date(entry.entryDate + 'T00:00:00');
                    const formattedDate = entryDate.toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric'
                    });
                    
                    let statusBadge = '';
                    let rowClass = '';
                    if (entry.status === 'completed') {
                        statusBadge = '<span class="entry-status status-completed">✓ Completed</span>';
                    } else if (entry.status === 'in_progress') {
                        statusBadge = '<span class="entry-status status-in_progress">⏱ In Progress</span>';
                        rowClass = 'row-in-progress';
                    } else {
                        statusBadge = '<span class="entry-status status-pending">⏳ Pending</span>';
                    }
                    
                    // Approval status badge
                    let approvalBadge = '';
                    const approvalStatus = entry.approval_status || 'pending';
                    const adminName = entry.approved_by_name ? `<div class="approval-admin-name"><i data-lucide="user" style="width:11px;height:11px;vertical-align:middle;margin-right:3px;"></i>${escapeHtml(entry.approved_by_name)}</div>` : '';
                    if (approvalStatus === 'approved') {
                        approvalBadge = `<div class="approval-badge-wrap"><span class="entry-status status-approved" style="background: rgba(16, 185, 129, 0.15); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3);">✓ Approved</span>${adminName}</div>`;
                    } else if (approvalStatus === 'rejected') {
                        approvalBadge = `<div class="approval-badge-wrap"><span class="entry-status status-rejected" style="background: rgba(239, 68, 68, 0.15); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3);">✗ Rejected</span>${adminName}</div>`;
                    } else {
                        approvalBadge = '<span class="entry-status status-approval-pending" style="background: rgba(251, 191, 36, 0.15); color: #d97706; border: 1px solid rgba(251, 191, 36, 0.3);">⏳ Pending</span>';
                    }
                    
                    return `
                        <tr class="${rowClass}">
                            <td>
                                <div>
                                    <div class="entry-title">${escapeHtml(entry.title)}</div>
                                    <div class="entry-description">${escapeHtml(entry.description.substring(0, 60))}${entry.description.length > 60 ? '...' : ''}</div>
                                </div>
                            </td>
                            <td>${formattedDate}</td>
                            <td>${entry.hoursSpent} hrs</td>
                            <td>${statusBadge}</td>
                            <td>${approvalBadge}</td>
                            <td>
                                ${entry.approval_note
                                    ? `<div class="admin-comment-cell">
                                           <i data-lucide="message-square" class="admin-comment-icon"></i>
                                           <span class="admin-comment-text" title="${escapeHtml(entry.approval_note)}">${escapeHtml(entry.approval_note.length > 60 ? entry.approval_note.substring(0, 60) + '…' : entry.approval_note)}</span>
                                       </div>`
                                    : '<span class="admin-comment-none">—</span>'}
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-icon" onclick="viewEntry(${entry.id})" title="View">
                                        <i data-lucide="eye"></i>
                                    </button>
                                    <button class="btn-icon" onclick="editEntry(${entry.id})" title="Edit">
                                        <i data-lucide="edit"></i>
                                    </button>
                                    <button class="btn-icon btn-danger" onclick="confirmDelete(${entry.id})" title="Delete">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
                
                lucide.createIcons();
            }
        }

        
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        async function updateStats() {
            try {
                const response = await fetch('../api/api_entries.php?action=stats');
                const result = await response.json();
                
                console.log('Stats Response:', result);
                
                if (result.success && result.data) {
                    const stats = result.data;
                    document.getElementById('totalEntries').textContent = parseInt(stats.total) || 0;
                    document.getElementById('completedEntries').textContent = parseInt(stats.completed) || 0;
                    document.getElementById('inProgressEntries').textContent = parseInt(stats.in_progress) || 0;
                    document.getElementById('totalHours').textContent = parseInt(stats.total_hours) || 0;
                    
                    console.log('Stats Updated:', {
                        total: stats.total,
                        completed: stats.completed,
                        in_progress: stats.in_progress,
                        total_hours: stats.total_hours
                    });
                } else {
                    console.error('Stats error:', result.message);
                }
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }
        
   
        function openAddModal() {
            isEditing = false;
            document.getElementById('modalTitle').textContent = 'Add New OJT Entry';
            document.getElementById('submitText').textContent = 'Add Entry';
            entryForm.reset();
            document.getElementById('entryId').value = '';
            
          
            selectedImages = [];
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('imagePreviewGrid').innerHTML = '';
            
          
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const localDateString = `${yyyy}-${mm}-${dd}`;
            document.getElementById('entryDate').value = localDateString;
            
            entryModal.style.display = 'flex';
        }
        
       
        function editEntry(id) {
            const entry = ojtEntries.find(e => e.id === id);
            if (!entry) return;
            
            isEditing = true;
            document.getElementById('modalTitle').textContent = 'Edit OJT Entry';
            document.getElementById('submitText').textContent = 'Save Entry';
            document.getElementById('entryId').value = entry.id;
            document.getElementById('title').value = entry.title;
            document.getElementById('description').value = entry.description;
          
            document.getElementById('entryDate').value = entry.entryDate;
            document.getElementById('hoursSpent').value = entry.hoursSpent;
            document.getElementById('status').value = entry.status;
            document.getElementById('supervisor').value = entry.supervisor || '';
            document.getElementById('skills').value = entry.skills || '';

            // Restore the linked task dropdown to the entry's saved task_id
            const linkedTaskSelect = document.getElementById('linkedTaskSelect');
            if (linkedTaskSelect) {
                linkedTaskSelect.value = entry.task_id ? String(entry.task_id) : '';
            }
            const linkedTaskHint = document.getElementById('linkedTaskHint');
            if (linkedTaskHint) {
                linkedTaskHint.style.display = (entry.task_id) ? 'block' : 'none';
            }

            selectedImages = [];
            
          
            if (entry.image_paths) {
                try {
                    const existingImages = JSON.parse(entry.image_paths);
                    const previewContainer = document.getElementById('imagePreviewContainer');
                    const previewGrid = document.getElementById('imagePreviewGrid');
                    
                    if (existingImages.length > 0) {
                        previewContainer.style.display = 'block';
                        previewGrid.innerHTML = existingImages.map((img, index) => `
                            <div class="image-preview-item">
                                <img src="/uploads/${img}" alt="Existing image"
                                     onclick="openLightbox('/uploads/${img}', '${img}')"
                                     title="Click to zoom">
                                <button type="button" class="remove-image-btn" onclick="removeExistingImage('${img}')" title="Remove">
                                    <i data-lucide="x"></i>
                                </button>
                            </div>
                        `).join('');
                        lucide.createIcons();
                    }
                } catch (e) {
                    
                    if (entry.image_path) {
                        const previewContainer = document.getElementById('imagePreviewContainer');
                        const previewGrid = document.getElementById('imagePreviewGrid');
                        previewContainer.style.display = 'block';
                        previewGrid.innerHTML = `
                            <div class="image-preview-item">
                                <img src="/uploads/${entry.image_path}" alt="Existing image"
                                     onclick="openLightbox('/uploads/${entry.image_path}', '${entry.image_path}')"
                                     title="Click to zoom">
                                <button type="button" class="remove-image-btn" onclick="removeExistingImage('${entry.image_path}')" title="Remove">
                                    <i data-lucide="x"></i>
                                </button>
                            </div>
                        `;
                        lucide.createIcons();
                    }
                }
            }
            
            entryModal.style.display = 'flex';
        }
        
        
        function viewEntry(id) {
            const entry = ojtEntries.find(e => e.id === id);
            if (!entry) return;
            
            const entryDate = new Date(entry.entryDate + 'T00:00:00');
            const formattedDate = entryDate.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
          
            const viewModal = document.createElement('div');
            viewModal.className = 'modal';
            viewModal.style.display = 'flex';
            
           
            let images = [];
            if (entry.image_paths) {
                try {
                    images = JSON.parse(entry.image_paths);
                } catch (e) {
                    
                    if (entry.image_path) images = [entry.image_path];
                }
            } else if (entry.image_path) {
                images = [entry.image_path];
            }
            
            let imageGalleryHtml = '';
            if (images.length > 0) {
                imageGalleryHtml = `
                    <div style="margin-bottom: 1.5rem;">
                        <h4 style="color: #475569; font-weight: 600; margin-bottom: 0.75rem;">Images</h4>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
                            ${images.map(img => `
                                <img src="/uploads/${img}" alt="Entry image" style="width: 100%; height: 150px; object-fit: cover; border-radius: 8px;">
                            `).join('')}
                        </div>
                    </div>
                `;
            }
            
            viewModal.innerHTML = `
                <div class="modal-content" style="max-width: 700px;">
                    <div class="modal-header">
                        <h2>${escapeHtml(entry.title)}</h2>
                        <button class="modal-close" onclick="this.closest('.modal').remove();">
                            <i data-lucide="x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        ${imageGalleryHtml}
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                            <div>
                                <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.25rem;">Date</p>
                                <p style="color: #1e293b; font-weight: 600;">${formattedDate}</p>
                            </div>
                            <div>
                                <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.25rem;">Hours</p>
                                <p style="color: #1e293b; font-weight: 600;">${entry.hoursSpent} hours</p>
                            </div>
                            <div>
                                <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.25rem;">Status</p>
                                <p style="color: #1e293b; font-weight: 600;">${entry.status.charAt(0).toUpperCase() + entry.status.slice(1).replace('_', ' ')}</p>
                            </div>
                            <div>
                                <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.25rem;">Supervisor</p>
                                <p style="color: #1e293b; font-weight: 600;">${entry.supervisor || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.5rem;">Description</p>
                            <p style="color: #475569; line-height: 1.6;">${escapeHtml(entry.description)}</p>
                        </div>
                        
                        ${entry.skills ? `
                            <div style="margin-bottom: 1.5rem;">
                                <p style="color: #94a3b8; font-size: 0.875rem; margin-bottom: 0.5rem;">Skills Learned</p>
                                <p style="color: #475569;">${escapeHtml(entry.skills)}</p>
                            </div>
                        ` : ''}
                        
                        ${(entry.approval_status && entry.approval_status !== 'pending') ? `
                            <div style="margin-top: 1.5rem; padding: 1rem; background: ${entry.approval_status === 'approved' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)'}; border-left: 4px solid ${entry.approval_status === 'approved' ? '#10b981' : '#ef4444'}; border-radius: 8px;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <i data-lucide="${entry.approval_status === 'approved' ? 'check-circle' : 'x-circle'}" style="width: 20px; height: 20px; color: ${entry.approval_status === 'approved' ? '#10b981' : '#ef4444'};"></i>
                                    <h4 style="margin: 0; color: ${entry.approval_status === 'approved' ? '#059669' : '#dc2626'}; font-weight: 700; text-transform: uppercase; font-size: 0.875rem; letter-spacing: 0.5px;">
                                        ${entry.approval_status === 'approved' ? 'Approved' : 'Rejected'} by ${entry.approved_by_name ? escapeHtml(entry.approved_by_name) : 'Admin'}
                                    </h4>
                                </div>
                                ${entry.approved_by_name ? `
                                    <p style="color: #64748b; font-size: 0.875rem; margin: 0.25rem 0;">
                                        <strong>Reviewed by:</strong> ${escapeHtml(entry.approved_by_name)}
                                    </p>
                                ` : ''}
                                ${entry.approval_date ? `
                                    <p style="color: #64748b; font-size: 0.875rem; margin: 0.25rem 0;">
                                        <strong>Date:</strong> ${new Date(entry.approval_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' })}
                                    </p>
                                ` : ''}
                                ${entry.approval_note ? `
                                    <div style="margin-top: 0.75rem; padding: 0.75rem; background: rgba(255, 255, 255, 0.7); border-radius: 6px;">
                                        <p style="color: #64748b; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem; text-transform: uppercase; letter-spacing: 0.5px;">Admin Note:</p>
                                        <p style="color: #334155; font-size: 0.9rem; line-height: 1.5; margin: 0; font-style: italic;">${escapeHtml(entry.approval_note)}</p>
                                    </div>
                                ` : ''}
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            document.body.appendChild(viewModal);
            lucide.createIcons();
            
            viewModal.addEventListener('click', (e) => {
                if (e.target === viewModal) viewModal.remove();
            });
        }
        
   
        function confirmDelete(id) {
            entryToDelete = id;
            deleteModal.style.display = 'flex';
        }
        
    
        async function deleteEntry() {
            if (!entryToDelete) return;
            
            try {
                const response = await fetch('../api/api_entries.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        id: entryToDelete
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    await loadEntriesFromDB();
                    loadEntries();
                    await updateStats();
                    
                  
                    await loadAssignedTasks();
                    
                    showToast('Entry deleted successfully', 'success');
                } else {
                    showToast(result.message || 'Failed to delete entry', 'error');
                }
            } catch (error) {
                console.error('Error deleting entry:', error);
                showToast('Error deleting entry', 'error');
            }
            
            deleteModal.style.display = 'none';
            entryToDelete = null;
        }
        
      async function handleFormSubmit(e) {
    e.preventDefault();
    
    const hoursValue = document.getElementById('hoursSpent').value;
    const formData = {
        title: document.getElementById('title').value.trim(),
        description: document.getElementById('description').value.trim(),
        entryDate: document.getElementById('entryDate').value,
        hoursSpent: hoursValue ? parseFloat(hoursValue) : 4,
        status: document.getElementById('status').value,
        supervisor: document.getElementById('supervisor').value.trim() || null,
        skills: document.getElementById('skills').value.trim() || null,
        images: [],
        taskId: document.getElementById('linkedTaskSelect') ? (document.getElementById('linkedTaskSelect').value || null) : null  // ← NEW: Include linked task
    };
    
  
    if (!formData.title || !formData.description || !formData.entryDate) {
        showToast('Please fill in all required fields', 'error');
        return;
    }
    

    if (isNaN(formData.hoursSpent) || formData.hoursSpent < 0) {
        showToast('Hours spent must be a valid number', 'error');
        return;
    }
    
  
    const datePattern = /^\d{4}-\d{2}-\d{2}$/;
    if (!datePattern.test(formData.entryDate)) {
        showToast('Invalid date format. Please use the date picker.', 'error');
        return;
    }
    
  
    if (selectedImages.length > 0) {
        try {
            for (let image of selectedImages) {
                const base64 = await fileToBase64(image);
                formData.images.push(base64);
            }
        } catch (error) {
            showToast('Error processing images', 'error');
            console.error('Image processing error:', error);
            return;
        }
    }
    
    try {
        let url, method;
        
        if (isEditing) {
            formData.id = parseInt(document.getElementById('entryId').value);
            url = '../api/api_entries.php';
            method = 'POST';
            formData.action = 'update';
        } else {
            url = '../api/api_entries.php';
            method = 'POST';
            formData.action = 'create';
        }
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            await loadEntriesFromDB();
            loadEntries();
            updateStats();
            
           
            if (typeof loadAssignedTasks === 'function') {
                await loadAssignedTasks();
            }
            
            showToast(isEditing ? 'Entry updated successfully' : 'Entry added successfully', 'success');
            entryModal.style.display = 'none';
            
       
            entryForm.reset();
            selectedImages = [];
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('imagePreviewGrid').innerHTML = '';
            
           
            if (document.getElementById('linkedTaskSelect')) {
                document.getElementById('linkedTaskSelect').value = '';
            }
        } else {
            showToast(result.message || 'Failed to save entry', 'error');
        }
    } catch (error) {
        console.error('Error saving entry:', error);
        showToast('Error saving entry: ' + error.message, 'error');
    }
}
        
        function showToast(message, type = 'success') {
            const existingToast = document.querySelector('.toast');
            if (existingToast) {
                existingToast.remove();
            }
            
            const toast = document.createElement('div');
            toast.className = 'toast';
            
            const iconName = type === 'success' ? 'check-circle' : 'alert-circle';
            const iconColor = type === 'success' ? '#10b981' : '#ef4444';
            
            toast.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i data-lucide="${iconName}" style="color: ${iconColor};"></i>
                    <span>${message}</span>
                </div>
            `;
            
            toast.style.position = 'fixed';
            toast.style.bottom = '20px';
            toast.style.right = '20px';
            toast.style.background = 'white';
            toast.style.padding = '12px 20px';
            toast.style.borderRadius = '8px';
            toast.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
            toast.style.zIndex = '10000';
            toast.style.animation = 'fadeIn 0.3s ease';
            
            document.body.appendChild(toast);
            lucide.createIcons();
            
            setTimeout(() => {
                toast.style.animation = 'fadeIn 0.3s ease reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        function handleImageSelection(files) {
            const maxFileSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            
            for (let file of files) {
                if (file.size > maxFileSize) {
                    showToast(`${file.name} is too large (max 5MB)`, 'error');
                    continue;
                }
                
                if (!allowedTypes.includes(file.type)) {
                    showToast(`${file.name} is not a valid image format`, 'error');
                    continue;
                }
                
                selectedImages.push(file);
            }
            
            updateImagePreview();
        }
        
        function updateImagePreview() {
            const previewContainer = document.getElementById('imagePreviewContainer');
            const previewGrid = document.getElementById('imagePreviewGrid');
            
            if (selectedImages.length === 0) {
                previewContainer.style.display = 'none';
                previewGrid.innerHTML = '';
                return;
            }
            
            previewContainer.style.display = 'block';
            previewGrid.innerHTML = selectedImages.map((file, index) => {
                const objUrl = URL.createObjectURL(file);
                return `
                    <div class="image-preview-item">
                        <img src="${objUrl}" alt="Preview ${index + 1}"
                             onclick="openLightbox('${objUrl}', '${file.name.replace(/'/g, '')}')"
                             title="Click to zoom">
                        <button type="button" class="remove-image-btn" onclick="removeImage(${index})" title="Remove">
                            <i data-lucide="x"></i>
                        </button>
                    </div>
                `;
            }).join('');
            
            lucide.createIcons();
        }
        
        function removeImage(index) {
            selectedImages.splice(index, 1);
            updateImagePreview();
        }
        
        function removeExistingImage(imagePath) {
            const previewGrid = document.getElementById('imagePreviewGrid');
            const items = previewGrid.querySelectorAll('.image-preview-item');
            for (let item of items) {
                const img = item.querySelector('img');
                if (img.src.includes(imagePath)) {
                    item.remove();
                    break;
                }
            }
            
            if (previewGrid.children.length === 0) {
                document.getElementById('imagePreviewContainer').style.display = 'none';
            }
        }
        
        function fileToBase64(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }
        
        function setupEventListeners() {
            addEntryBtn.addEventListener('click', openAddModal);
            addFirstEntryBtn.addEventListener('click', openAddModal);
            
            const imageUpload = document.getElementById('imageUpload');

            // Gallery / device button
            document.getElementById('btnChooseFile').addEventListener('click', () => imageUpload.click());

            imageUpload.addEventListener('change', (e) => {
                handleImageSelection(e.target.files);
                e.target.value = '';
            });

            // ── Camera button → open browser camera ──────────────────────
            document.getElementById('btnOpenCamera').addEventListener('click', openCameraModal);
            document.getElementById('btnCameraClose').addEventListener('click', closeCameraModal);
            document.getElementById('btnCapture').addEventListener('click', capturePhoto);
            document.getElementById('btnFlipCamera').addEventListener('click', flipCamera);

            
            entryForm.addEventListener('submit', handleFormSubmit);
            
            document.getElementById('modalClose').addEventListener('click', () => {
                entryModal.style.display = 'none';
            });
            
            document.getElementById('modalCancel').addEventListener('click', () => {
                entryModal.style.display = 'none';
            });
            
            document.getElementById('deleteModalClose').addEventListener('click', () => {
                deleteModal.style.display = 'none';
            });
            
            document.getElementById('deleteCancel').addEventListener('click', () => {
                deleteModal.style.display = 'none';
            });
            
            document.getElementById('deleteConfirm').addEventListener('click', deleteEntry);
            
            window.addEventListener('click', (e) => {
                if (e.target === entryModal) {
                    entryModal.style.display = 'none';
                }
                if (e.target === deleteModal) {
                    deleteModal.style.display = 'none';
                }
            });
            
            searchInput.addEventListener('input', (e) => {
                currentSearch = e.target.value;
                loadEntries();
            });
            
            filterButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    
                    currentFilter = btn.getAttribute('data-filter');
                    loadEntries();
                });
            });
        }
        
     

        let assignedTasks = []; 

       
      
        async function loadAssignedTasks() {
            try {
                const res = await fetch('../api/api_entries.php?action=get_assigned_tasks');
                const result = await res.json();
                if (result.success && Array.isArray(result.data)) {
                    assignedTasks = result.data;
                } else {
                    assignedTasks = [];
                }
            } catch (e) {
                console.warn('Could not load assigned tasks:', e);
                assignedTasks = [];
            }
            renderAssignedTasks();
            populateLinkedTaskDropdown();
        }

     
function renderAssignedTasks() {
    const grid  = document.getElementById('assignedTasksGrid');
    const badge = document.getElementById('taskCountBadge');
    const empty = document.getElementById('assignedTasksEmpty');

    badge.textContent = assignedTasks.length;

    if (assignedTasks.length === 0) {
        grid.innerHTML = '';
        empty.style.display = 'block';
        return;
    }

    empty.style.display = 'none';

    grid.innerHTML = assignedTasks.map(task => {
        const dueLabel = task.due_date
            ? new Date(task.due_date + 'T00:00:00').toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' })
            : 'No due date';
            
        const acceptedLabel = task.accepted_at
            ? new Date(task.accepted_at).toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' })
            : 'Recently';
            
        const progress = parseInt(task.progress) || 0;
        const entryCount = parseInt(task.entry_count) || 0;
        const completedCount = parseInt(task.completed_entries) || 0;

        return `
            <div class="task-card" data-task-id="${task.id}">
                <div class="task-card-top">
                    <div>
                        <div class="task-card-title">${escapeHtml(task.title)}</div>
                        ${task.description ? `<div class="task-card-desc">${escapeHtml(task.description.substring(0,80))}${task.description.length>80?'…':''}</div>` : ''}
                    </div>
                    <span class="priority-badge ${task.priority || 'medium'}">${task.priority || 'medium'}</span>
                </div>
                <div class="task-card-meta">
                    <span><i data-lucide="calendar"></i> Due: ${dueLabel}</span>
                    <span><i data-lucide="check-circle"></i> Accepted: ${acceptedLabel}</span>
                </div>
                <div class="task-card-meta">
                    <span><i data-lucide="user"></i> ${escapeHtml(task.assigned_by_name || 'Admin')}</span>
                    <span><i data-lucide="file-text"></i> ${entryCount} entr${entryCount !== 1 ? 'ies' : 'y'}</span>
                </div>
                <div class="task-progress-container">
                    <div class="task-progress-header">
                        <span class="task-progress-label">Progress</span>
                        <span class="task-progress-percent">${progress}%</span>
                    </div>
                    <div class="task-progress-bar">
                        <div class="task-progress-fill" style="width: ${progress}%"></div>
                    </div>
                    <div class="task-progress-stats">${completedCount} of ${entryCount} completed</div>
                </div>
                <button class="btn-start-task" onclick="startTask(${task.id})">
                    <i data-lucide="plus"></i> Add Entry
                </button>
            </div>
        `;
    }).join('');

    lucide.createIcons();
}

       
        function startTask(taskId) {
            openAddModal();                         
            const select = document.getElementById('linkedTaskSelect');
            if (select) {
                select.value = String(taskId);
                select.dispatchEvent(new Event('change'));
            }
        }

        function populateLinkedTaskDropdown() {
            const select = document.getElementById('linkedTaskSelect');
            const group  = document.getElementById('linkedTaskGroup');
            const hint   = document.getElementById('linkedTaskHint');

            select.innerHTML = '<option value="">— None (free entry) —</option>';

            assignedTasks.forEach(task => {
                const opt = document.createElement('option');
                opt.value = task.id;
                opt.textContent = task.title + (task.due_date ? '  (due ' + new Date(task.due_date+'T00:00:00').toLocaleDateString('en-US',{month:'short',day:'numeric'}) + ')' : '');
                select.appendChild(opt);
            });

          
            group.style.display = assignedTasks.length > 0 ? 'block' : 'none';
        }

        
       
        function setupLinkedTaskListener() {
            const select = document.getElementById('linkedTaskSelect');
            const hint   = document.getElementById('linkedTaskHint');

            select.addEventListener('change', function () {
                const taskId = this.value;

                if (!taskId) {
                    hint.style.display = 'none';
                    return;
                }

                hint.style.display = 'block';

                // When EDITING, only link the task — do NOT overwrite the entry's own data
                if (isEditing) return;

                const task = assignedTasks.find(t => String(t.id) === String(taskId));
                if (!task) return;

                document.getElementById('title').value       = task.title;
                document.getElementById('description').value = task.description || '';
                document.getElementById('status').value      = 'in_progress';

                if (task.due_date) {
                    document.getElementById('entryDate').value = task.due_date;
                }
            });
        }

        const _origInitPage = initPage;
        initPage = async function () {
            await _origInitPage();
            await loadAssignedTasks();
            setupLinkedTaskListener();

            const urlParams = new URLSearchParams(window.location.search);
            const startTaskId = urlParams.get('start_task');
            const viewTaskId = urlParams.get('view_task');
            
            if (startTaskId) {
                setTimeout(() => startTask(parseInt(startTaskId)), 200);
                window.history.replaceState({}, document.title, 'ojtentries.php');
            } else if (viewTaskId) {
                setTimeout(() => {
                    const taskCard = document.querySelector(`.task-card[data-task-id="${viewTaskId}"]`);
                    if (taskCard) {
                        taskCard.style.animation = 'highlightTask 2s ease-in-out';
                        taskCard.style.border = '2px solid var(--primary-color)';
                        taskCard.style.boxShadow = '0 8px 24px rgba(16, 185, 129, 0.3)';
                        taskCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        
                        setTimeout(() => {
                            taskCard.style.animation = '';
                            taskCard.style.border = '';
                            taskCard.style.boxShadow = '';
                        }, 3000);
                    }
                }, 300);
                window.history.replaceState({}, document.title, 'ojtentries.php');
            }
        };


        // ── Camera Modal ─────────────────────────────────────────────
        let cameraStream = null;
        let currentFacingMode = 'environment'; // rear camera by default

        async function openCameraModal() {
            const modal = document.getElementById('cameraModal');
            const errEl = document.getElementById('cameraError');
            errEl.style.display = 'none';
            modal.style.display = 'flex';
            lucide.createIcons();
            await startCamera(currentFacingMode);
        }

        async function startCamera(facingMode) {
            const video  = document.getElementById('cameraVideo');
            const errEl  = document.getElementById('cameraError');

            // Stop any existing stream first
            if (cameraStream) {
                cameraStream.getTracks().forEach(t => t.stop());
                cameraStream = null;
            }

            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: facingMode, width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
                video.srcObject = cameraStream;
            } catch (err) {
                console.error('Camera error:', err);
                let msg = 'Could not access camera.';
                if (err.name === 'NotAllowedError')  msg = 'Camera permission denied. Please allow camera access in your browser settings.';
                if (err.name === 'NotFoundError')    msg = 'No camera found on this device.';
                if (err.name === 'NotReadableError') msg = 'Camera is already in use by another app.';
                errEl.textContent = msg;
                errEl.style.display = 'block';
            }
        }

        function closeCameraModal() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(t => t.stop());
                cameraStream = null;
            }
            document.getElementById('cameraModal').style.display = 'none';
            document.getElementById('cameraVideo').srcObject = null;
        }

        async function flipCamera() {
            currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
            await startCamera(currentFacingMode);
        }

        function capturePhoto() {
            const video  = document.getElementById('cameraVideo');
            const canvas = document.getElementById('cameraCanvas');
            if (!cameraStream) return;

            canvas.width  = video.videoWidth  || 1280;
            canvas.height = video.videoHeight || 720;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(blob => {
                if (!blob) return;
                const filename = 'camera_' + Date.now() + '.jpg';
                const file = new File([blob], filename, { type: 'image/jpeg' });
                handleImageSelection([file]);
                closeCameraModal();
            }, 'image/jpeg', 0.92);
        }

        // ── Image Lightbox ──────────────────────────────────────
        function openLightbox(src, filename) {
            const lb = document.getElementById('imageLightbox');
            const img = document.getElementById('lightboxImg');
            const dl  = document.getElementById('lightboxDownload');
            img.src = src;
            dl.href = src;
            dl.download = filename || 'image.png';
            lb.classList.add('open');
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
        }

        function closeLightboxBtn() {
            document.getElementById('imageLightbox').classList.remove('open');
            document.body.style.overflow = '';
        }

        function closeLightbox(e) {
            // Only close if clicking the backdrop itself, not the image/buttons
            if (e.target === document.getElementById('imageLightbox')) {
                closeLightboxBtn();
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeLightboxBtn();
        });

        document.addEventListener('DOMContentLoaded', initPage);
    </script>

    <!-- Camera Modal -->
    <div id="cameraModal" style="display:none;position:fixed;inset:0;z-index:99998;background:rgba(0,0,0,0.92);align-items:center;justify-content:center;flex-direction:column;gap:14px;">
        <div style="position:relative;width:min(95vw,600px);">
            <video id="cameraVideo" autoplay playsinline style="width:100%;border-radius:14px;display:block;background:#000;"></video>
            <div style="position:absolute;top:10px;right:10px;display:flex;gap:8px;">
                <button id="btnFlipCamera" title="Flip camera" style="background:rgba(0,0,0,0.5);border:none;color:#fff;border-radius:50%;width:38px;height:38px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                    <i data-lucide="refresh-cw" style="width:18px;height:18px;"></i>
                </button>
            </div>
        </div>
        <canvas id="cameraCanvas" style="display:none;"></canvas>
        <div style="display:flex;gap:12px;align-items:center;">
            <button id="btnCapture" style="background:linear-gradient(135deg,#34d399,#10b981);color:#fff;border:none;border-radius:50px;padding:12px 32px;font-size:1rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:8px;box-shadow:0 4px 16px rgba(16,185,129,0.4);">
                <i data-lucide="aperture" style="width:20px;height:20px;"></i> Capture
            </button>
            <button id="btnCameraClose" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.2);border-radius:50px;padding:12px 24px;font-size:0.9rem;font-weight:600;cursor:pointer;">
                Cancel
            </button>
        </div>
        <p id="cameraError" style="color:#f87171;font-size:0.85rem;display:none;text-align:center;padding:0 20px;"></p>
    </div>

    <!-- Image Lightbox -->
    <div id="imageLightbox" onclick="closeLightbox(event)">
        <img id="lightboxImg" src="" alt="Zoomed image">
        <div id="lightboxActions">
            <a id="lightboxDownload" class="lightbox-btn download" download>
                <i data-lucide="download"></i> Download
            </a>
            <button class="lightbox-btn close-lb" onclick="closeLightboxBtn()">
                <i data-lucide="x"></i> Close
            </button>
        </div>
    </div>
</body>
</html>