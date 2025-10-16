<?php
require_once("../config/db.php");

// --- Handle Undo (reset status to pending in both requests + pages) ---
if (isset($_GET['undo_id'])) {
    $undo_id = intval($_GET['undo_id']);
    if ($undo_id > 0) {
        // 1. Get request details
        $stmt = $conn->prepare("SELECT * FROM sdg_requests WHERE id=?");
        $stmt->execute([$undo_id]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($req) {
            // 2. Reset request status
            $stmt = $conn->prepare("UPDATE sdg_requests SET status='pending' WHERE id=?");
            $stmt->execute([$undo_id]);

            // 3. Also reset corresponding sdg_pages status
            $sdg_number = $req['sdg_number'];
            $stmt2 = $conn->prepare("UPDATE sdg_pages SET status='pending' WHERE sdg_number=?");
            $stmt2->execute([$sdg_number]);
        }

        // reload
        header("Location: requests.php");
        exit;
    }
}

// --- Fetch all requests ---
$requests = $conn->query("SELECT * FROM sdg_requests ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SDG Management - Requests Dashboard</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    color: #2c3e50;
    line-height: 1.6;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

/* Header Section */
.header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.header h1 {
    font-size: 2.5rem;
    font-weight: 700;
    color: #2c3e50;
    text-align: center;
    margin-bottom: 10px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.header p {
    text-align: center;
    color: #64748b;
    font-size: 1.1rem;
    font-weight: 400;
}

/* Stats Cards */
.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 16px;
    padding: 25px;
    text-align: center;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 5px;
}

.stat-label {
    color: #64748b;
    font-weight: 500;
}

/* Main Content */
.main-content {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.content-header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 25px 30px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.content-header h2 {
    font-size: 1.8rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
}

/* Table Styles */
.table-container {
    overflow-x: auto;
    background: white;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    padding: 20px 16px;
    text-align: left;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e2e8f0;
}

td {
    padding: 18px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

tr {
    transition: background-color 0.2s ease;
}

tr:hover {
    background: #f8fafc;
}

/* Status Badges */
.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: linear-gradient(135deg, #fef3c7, #fbbf24);
    color: #92400e;
    box-shadow: 0 2px 8px rgba(251, 191, 36, 0.3);
}

.status-approved {
    background: linear-gradient(135deg, #d1fae5, #34d399);
    color: #065f46;
    box-shadow: 0 2px 8px rgba(52, 211, 153, 0.3);
}

.status-rejected {
    background: linear-gradient(135deg, #fee2e2, #f87171);
    color: #991b1b;
    box-shadow: 0 2px 8px rgba(248, 113, 113, 0.3);
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    min-width: 90px;
    justify-content: center;
}

.view-btn {
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    color: white;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.view-btn:hover {
    background: linear-gradient(135deg, #1e40af, #1e3a8a);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
}

.undo-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.undo-btn:hover {
    background: linear-gradient(135deg, #d97706, #b45309);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(245, 158, 11, 0.4);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #64748b;
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 20px;
    color: #cbd5e1;
}

.empty-state h3 {
    font-size: 1.5rem;
    margin-bottom: 10px;
    color: #475569;
}

/* SDG Badge */
.sdg-badge {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.85rem;
    display: inline-block;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 15px;
    }
    
    .header h1 {
        font-size: 2rem;
    }
    
    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }
    
    th, td {
        padding: 12px 8px;
        font-size: 0.875rem;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-btn {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .stats-container {
        grid-template-columns: 1fr;
    }
}

/* Loading animation for smooth transitions */
.fade-in {
    animation: fadeIn 0.6s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.logout-btn { 
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    color: white; 
    border: none; 
    padding: 12px 24px; 
    border-radius: 50px; 
    cursor: pointer; 
    margin-left: 1200px;
    magin-below: 100px;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 4px 15px rgba(238, 90, 82, 0.3);
}

.logout-btn:hover { 
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(238, 90, 82, 0.4);
}

.logout-btn::before {
    content: "\f2f5";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
}
</style>
</head>
<body>

<div class="container fade-in">
    <!-- Header Section -->
    <div class="header">
        <h1><i class="fas fa-leaf"></i> SDG Management System</h1>
        <p>Sustainable Development Goals Request Management Dashboard</p>
         <button class="logout-btn" onclick="window.location.href='logout.php'">Logout</button>
    </div>
    

    <!-- Stats Cards -->
    <?php
    $total_requests = count($requests);
    $pending_count = count(array_filter($requests, function($r) { return $r['status'] === 'pending'; }));
    $approved_count = count(array_filter($requests, function($r) { return $r['status'] === 'approved'; }));
    $rejected_count = count(array_filter($requests, function($r) { return $r['status'] === 'rejected'; }));
    ?>
    
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon" style="color: #3b82f6;"><i class="fas fa-clipboard-list"></i></div>
            <div class="stat-number"><?= $total_requests; ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: #f59e0b;"><i class="fas fa-clock"></i></div>
            <div class="stat-number"><?= $pending_count; ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: #10b981;"><i class="fas fa-check-circle"></i></div>
            <div class="stat-number"><?= $approved_count; ?></div>
            <div class="stat-label">Approved</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: #ef4444;"><i class="fas fa-times-circle"></i></div>
            <div class="stat-number"><?= $rejected_count; ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="content-header">
            <h2><i class="fas fa-list-alt"></i> Request Management</h2>
        </div>
        
        <div class="table-container">
            <?php if (empty($requests)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No Requests Found</h3>
                    <p>There are currently no SDG update requests in the system.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID</th>
                            <th><i class="fas fa-leaf"></i> SDG</th>
                            <th><i class="fas fa-heading"></i> Title</th>
                            <th><i class="fas fa-user"></i> Requested By</th>
                            <th><i class="fas fa-flag"></i> Status</th>
                            <th><i class="fas fa-calendar"></i> Requested At</th>
                            <th><i class="fas fa-cogs"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                        <tr>
                            <td><strong>#<?= $r['id']; ?></strong></td>
                            <td>
                                <span class="sdg-badge">SDG-<?= htmlspecialchars($r['sdg_number']); ?></span>
                            </td>
                            <td>
                                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                    <strong><?= htmlspecialchars($r['title']); ?></strong>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-user-circle" style="color: #64748b;"></i>
                                    <?= htmlspecialchars($r['requested_by']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="status status-<?= strtolower($r['status']); ?>">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <i class="fas fa-clock"></i>
                                    <?php elseif ($r['status'] === 'approved'): ?>
                                        <i class="fas fa-check"></i>
                                    <?php else: ?>
                                        <i class="fas fa-times"></i>
                                    <?php endif; ?>
                                    <?= ucfirst($r['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="color: #64748b; font-size: 0.875rem;">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= date('M d, Y', strtotime($r['created_at'])); ?>
                                    <br>
                                    <small><?= date('H:i', strtotime($r['created_at'])); ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a class="action-btn view-btn" href="sdg_request_view.php?id=<?= $r['id']; ?>">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <?php if ($r['status'] !== 'pending'): ?>
                                        <a class="action-btn undo-btn" 
                                           href="?undo_id=<?= $r['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to reset this request and page to Pending?');">
                                            <i class="fas fa-undo"></i> Undo
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>