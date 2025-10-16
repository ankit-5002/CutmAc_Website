<?php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

// --- Handle Undo (reset status to pending) ---
if (isset($_GET['undo_id'])) {
    $undo_id = intval($_GET['undo_id']);
    if ($undo_id > 0) {
        // First get project_id for this revision
        $stmt = $conn->prepare("SELECT project_id FROM sdg_project_revisions WHERE id=?");
        $stmt->execute([$undo_id]);
        $rev = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rev) {
            $project_id = $rev['project_id'];

            // Update revision back to pending
            $stmt = $conn->prepare("UPDATE sdg_project_revisions 
                                    SET status='pending', reviewed_by=NULL, reviewed_at=NULL 
                                    WHERE id=?");
            $stmt->execute([$undo_id]);

            // Also update main project back to pending
            $stmt = $conn->prepare("UPDATE sdg_projects SET status='pending' WHERE id=?");
            $stmt->execute([$project_id]);
        }

        header("Location: super_admin_request.php"); // reload page
        exit;
    }
}

// --- Fetch ALL revisions ---
$stmt = $conn->prepare("
    SELECT r.id AS rev_id, r.project_id, r.status, r.created_at,
           p.sdg_number, p.project_title, u.username AS created_by
    FROM sdg_project_revisions r
    JOIN sdg_projects p ON r.project_id = p.id
    LEFT JOIN users u ON r.created_by = u.id
    ORDER BY r.created_at DESC
");
$stmt->execute();
$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Super Admin – SDG Revisions</title>
<?php include_once("../includes/header.php"); ?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    color: #2d3748;
    line-height: 1.6;
    min-height: 100vh;
}

/* Header Navigation */
.admin-header {
    background: #ffffff;
    box-shadow: 0 2px 20px rgba(0,0,0,0.08);
    padding: 1rem 0;
    position: sticky;
    top: 0;
    z-index: 100;
    border-bottom: 1px solid #e2e8f0;
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.header-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.5rem;
    font-weight: 700;
    color: #2563eb;
}

.header-brand i {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 1.75rem;
}

/* Banner */
.project-banner-wrap {
    position: relative;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 4rem 2rem;
    margin-bottom: 3rem;
    overflow: hidden;
}

.project-banner-wrap::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="50" r="1" fill="white" opacity="0.05"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    opacity: 0.3;
}

.banner-content {
    max-width: 1400px;
    margin: 0 auto;
    text-align: center;
    position: relative;
    z-index: 2;
}

.project-banner-title {
    color: #ffffff;
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.banner-subtitle {
    color: #e2e8f0;
    font-size: 1.1rem;
    font-weight: 400;
    opacity: 0.9;
}

/* Main Container */
.main-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem 4rem;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 25px rgba(0,0,0,0.08);
    border: 1px solid #f1f5f9;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 35px rgba(0,0,0,0.12);
}

.stat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: #ffffff;
}

.stat-icon.pending { background: linear-gradient(135deg, #f59e0b, #d97706); }
.stat-icon.approved { background: linear-gradient(135deg, #10b981, #059669); }
.stat-icon.rejected { background: linear-gradient(135deg, #ef4444, #dc2626); }
.stat-icon.total { background: linear-gradient(135deg, #6366f1, #4f46e5); }

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
}

.stat-label {
    color: #6b7280;
    font-size: 0.875rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Table Container */
.table-container {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 4px 25px rgba(0,0,0,0.08);
    border: 1px solid #f1f5f9;
    overflow: hidden;
}

.table-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 2rem;
    text-align: center;
    color: #ffffff;
}

.table-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.table-description {
    opacity: 0.9;
    font-size: 1rem;
}

/* Table */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

th {
    background: #f8fafc;
    padding: 1.25rem 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e2e8f0;
}

th:first-child { padding-left: 2rem; }
th:last-child { padding-right: 2rem; text-align: center; }

td {
    padding: 1.25rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

td:first-child { 
    padding-left: 2rem;
    font-weight: 600;
    color: #4f46e5;
}
td:last-child { padding-right: 2rem; text-align: center; }

tr:hover {
    background: linear-gradient(135deg, #fafaff 0%, #f0f4ff 100%);
}

/* Status badges */
.status {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: capitalize;
}

.status i {
    font-size: 0.75rem;
}

.status-pending {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
}

.status-approved {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

.status-rejected {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
}

.status-draft {
    background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
    color: #374151;
}

/* Action buttons */
.action-buttons {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    text-align: center;
    white-space: nowrap;
}

.btn-view {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.btn-view:hover {
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}

.btn-undo {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);
}

.btn-undo:hover {
    background: linear-gradient(135deg, #d97706, #b45309);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #6b7280;
}

.empty-state i {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #374151;
}

/* Project title styling */
.project-title {
    max-width: 300px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 500;
}

/* SDG number styling */
.sdg-number {
    font-weight: 600;
    color: #4f46e5;
    background: #eef2ff;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
}

/* Created by styling */
.created-by {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.created-by i {
    color: #6b7280;
    font-size: 0.875rem;
}

/* Date styling */
.date-time {
    color: #6b7280;
    font-size: 0.875rem;
    font-family: 'Monaco', 'Consolas', monospace;
}

/* Responsive design */
@media (max-width: 768px) {
    .main-container {
        padding: 0 1rem 2rem;
    }
    
    .project-banner-wrap {
        padding: 2rem 1rem;
    }
    
    .project-banner-title {
        font-size: 1.75rem;
    }
    
    .table-container {
        border-radius: 12px;
    }
    
    .table-header {
        padding: 1.5rem 1rem;
    }
    
    th, td {
        padding: 1rem 0.75rem;
        font-size: 0.875rem;
    }
    
    th:first-child, td:first-child {
        padding-left: 1rem;
    }
    
    th:last-child, td:last-child {
        padding-right: 1rem;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .btn {
        font-size: 0.8rem;
        padding: 0.5rem 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .project-title {
        max-width: 200px;
    }
}

/* Loading animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.table-container {
    animation: fadeIn 0.5s ease-out;
}

/* Custom scrollbar */
.table-wrapper::-webkit-scrollbar {
    height: 8px;
}

.table-wrapper::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.table-wrapper::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

.table-wrapper::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
</head>
<body>

<!-- Header -->
<div class="admin-header">
    <div class="header-container">
        <div class="header-brand">
            <i class="fas fa-chart-line"></i>
            <span>SDG Admin Portal</span>
        </div>
    </div>
</div>

<!-- Banner -->
<div class="project-banner-wrap">
    <div class="banner-content">
        <div class="project-banner-title">
            <i class="fas fa-clipboard-list"></i> Super Admin – SDG Revisions
        </div>
        <div class="banner-subtitle">
            Manage and review all SDG project revisions
        </div>
    </div>
</div>

<!-- Main Container -->
<div class="main-container">
    <!-- Stats Cards -->
    <?php
    $stats = [
        'total' => count($revisions),
        'pending' => count(array_filter($revisions, fn($r) => $r['status'] === 'pending')),
        'approved' => count(array_filter($revisions, fn($r) => $r['status'] === 'approved')),
        'rejected' => count(array_filter($revisions, fn($r) => $r['status'] === 'rejected'))
    ];
    ?>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-number"><?= $stats['total']; ?></div>
                    <div class="stat-label">Total Revisions</div>
                </div>
                <div class="stat-icon total">
                    <i class="fas fa-list"></i>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-number"><?= $stats['pending']; ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-number"><?= $stats['approved']; ?></div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="stat-icon approved">
                    <i class="fas fa-check"></i>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-number"><?= $stats['rejected']; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
                <div class="stat-icon rejected">
                    <i class="fas fa-times"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Container -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-title">Project Revisions</div>
            <div class="table-description">Review and manage all SDG project revision requests</div>
        </div>
        
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>SDG</th>
                        <th>Project Title</th>
                        <th>Created By</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($revisions)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <h3>No Revisions Found</h3>
                                    <p>There are no project revisions to display at this time.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($revisions as $rev): ?>
                        <tr>
                            <td><?= $rev['rev_id']; ?></td>
                            <td>
                                <span class="sdg-number">SDG-<?= htmlspecialchars($rev['sdg_number']); ?></span>
                            </td>
                            <td>
                                <div class="project-title" title="<?= htmlspecialchars($rev['project_title']); ?>">
                                    <?= htmlspecialchars($rev['project_title']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="created-by">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($rev['created_by'] ?? "Unknown"); ?>
                                </div>
                            </td>
                            <td>
                                <span class="status status-<?= strtolower($rev['status']); ?>">
                                    <?php
                                    $icons = [
                                        'pending' => 'fas fa-clock',
                                        'approved' => 'fas fa-check',
                                        'rejected' => 'fas fa-times',
                                        'draft' => 'fas fa-edit'
                                    ];
                                    ?>
                                    <i class="<?= $icons[strtolower($rev['status'])] ?? 'fas fa-question'; ?>"></i>
                                    <?= ucfirst($rev['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="date-time"><?= date('M j, Y g:i A', strtotime($rev['created_at'])); ?></div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="approve_sdgs.php?rev_id=<?= $rev['rev_id']; ?>" class="btn btn-view">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <?php if ($rev['status'] !== 'pending'): ?>
                                        <a href="?undo_id=<?= $rev['rev_id']; ?>" class="btn btn-undo" onclick="return confirm('Are you sure you want to reset this revision and project to Pending?');">
                                            <i class="fas fa-undo"></i> Undo
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
