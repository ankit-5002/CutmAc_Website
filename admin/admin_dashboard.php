<?php
session_start();
require_once("../config/db.php");

// --- Only Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// --- Titles ---
$sdg_titles = [ 1 => "SDG" ];
$rd_titles  = [ 1 => "r&d" ];
$placement_titles = [
    1 => "Our Placement",
    2 => "Training",
    3 => "Student Verification",
    4 => "Job Readiness Training",
    5 => "Testimonials"
];

// Handle rejection with reason
if (isset($_POST['reject_submit'])) {
    $item_id = intval($_POST['item_id']);
    $item_type = $_POST['item_type'];
    $reject_reason = trim($_POST['reject_reason']);
    
    if ($item_id > 0 && !empty($reject_reason)) {
        try {
            $conn->beginTransaction();
            
            switch ($item_type) {
                case 'sdg_request':
                    $stmt = $conn->prepare("UPDATE sdg_requests SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    break;
                    
                case 'sdg_project':
                    $stmt = $conn->prepare("UPDATE sdg_project_revisions SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    
                    // Also update the project status
                    $stmt2 = $conn->prepare("UPDATE sdg_projects SET status='rejected' WHERE id=(SELECT project_id FROM sdg_project_revisions WHERE id=?)");
                    $stmt2->execute([$item_id]);
                    break;
                    
                case 'rd_revision':
                    $stmt = $conn->prepare("UPDATE rd_page_revisions SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    
                    // Also update the rd page status
                    $stmt2 = $conn->prepare("UPDATE rd_pages SET status='rejected' WHERE rd_number=(SELECT rd_number FROM rd_page_revisions WHERE id=?)");
                    $stmt2->execute([$item_id]);
                    break;
                    
                case 'rd_paper':
                    $stmt = $conn->prepare("UPDATE working_papers SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    break;
                    
                case 'patent':
                    $stmt = $conn->prepare("UPDATE patents SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    break;
                    
                case 'issue':
                    $stmt = $conn->prepare("UPDATE issues SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    break;
                    
                case 'placement':
                    $stmt = $conn->prepare("UPDATE placement_projects SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
                    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
                    break;

                case 'facility':
    $stmt = $conn->prepare("UPDATE facilities_projects 
        SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() 
        WHERE id=?");
    $stmt->execute([$reject_reason, $_SESSION['user_id'], $item_id]);
    break;

            }
            
            $conn->commit();
            header("Location: admin_dashboard.php?rejected=1");
            exit;
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Error rejecting item: " . $e->getMessage();
        }
    } else {
        $error = "Please provide a rejection reason";
    }
}

/* -----------------------------
   HANDLE SDG CONTENT UNDO
--------------------------------*/
if (isset($_GET['sdg_undo_id'])) {
    $undo_id = intval($_GET['sdg_undo_id']);
    if ($undo_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM sdg_requests WHERE id=?");
        $stmt->execute([$undo_id]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($req) {
            $conn->prepare("UPDATE sdg_requests SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$undo_id]);
            $conn->prepare("UPDATE sdg_pages SET status='pending' WHERE sdg_number=?")->execute([$req['sdg_number']]);
        }
        header("Location: admin_dashboard.php"); exit;
    }
}

/* -----------------------------
   HANDLE R&D UNDO
--------------------------------*/
if (isset($_GET['rd_undo_id'])) {
    $undo_id = intval($_GET['rd_undo_id']);
    if ($undo_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM rd_page_revisions WHERE id=?");
        $stmt->execute([$undo_id]);
        $rev = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($rev) {
            $conn->prepare("UPDATE rd_page_revisions SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$undo_id]);
            $conn->prepare("UPDATE rd_pages SET status='pending' WHERE rd_number=?")->execute([$rev['rd_number']]);
        }
        header("Location: admin_dashboard.php"); exit;
    }
}

/* -----------------------------
   HANDLE SDG PROJECT UNDO
--------------------------------*/
if (isset($_GET['project_undo_id'])) {
    $undo_id = intval($_GET['project_undo_id']);
    if ($undo_id > 0) {
        $stmt = $conn->prepare("SELECT project_id FROM sdg_project_revisions WHERE id=?");
        $stmt->execute([$undo_id]);
        $rev = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($rev) {
            $project_id = $rev['project_id'];
            $conn->prepare("UPDATE sdg_project_revisions 
                            SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL 
                            WHERE id=?")->execute([$undo_id]);
            $conn->prepare("UPDATE sdg_projects SET status='pending' WHERE id=?")->execute([$project_id]);
        }
        header("Location: admin_dashboard.php"); exit;
    }
}

/* -----------------------------
   HANDLE PATENT UNDO
--------------------------------*/
if (isset($_GET['patent_undo_id'])) {
    $undo_id = intval($_GET['patent_undo_id']);
    if ($undo_id > 0) {
        $conn->prepare("UPDATE patents SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$undo_id]);
        header("Location: admin_dashboard.php"); exit;
    }
}

/* -----------------------------
   HANDLE ISSUE UNDO
--------------------------------*/
if (isset($_GET['issue_undo_id'])) {
    $undo_id = intval($_GET['issue_undo_id']);
    if ($undo_id > 0) {
        $conn->prepare("UPDATE issues SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$undo_id]);
        header("Location: admin_dashboard.php"); exit;
    }
}

/* -----------------------------
   HANDLE PLACEMENT UNDO
--------------------------------*/
if (isset($_GET['placement_undo_id'])) {
    $undo_id = intval($_GET['placement_undo_id']);
    if ($undo_id > 0) {
        $conn->prepare("UPDATE placement_projects SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$undo_id]);
        header("Location: admin_dashboard.php"); exit;
    }
}


/* -----------------------------
   HANDLE FACILITY UNDO
--------------------------------*/
if (isset($_GET['facility_undo_id'])) {
    $undo_id = intval($_GET['facility_undo_id']);
    if ($undo_id > 0) {
        $conn->prepare("UPDATE facilities_projects 
            SET status='pending', reject_reason=NULL, reviewed_by=NULL, reviewed_at=NULL 
            WHERE id=?")->execute([$undo_id]);
        header("Location: admin_dashboard.php"); exit;
    }
}


/* -----------------------------
   FETCH DATA
--------------------------------*/
// SDG content requests
$sdg_requests = $conn->query("SELECT * FROM sdg_requests WHERE status='pending' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// R&D revisions
$rd_requests = $conn->prepare("SELECT rr.*, u.username 
    FROM rd_page_revisions rr 
    LEFT JOIN users u ON rr.created_by = u.id 
    WHERE rr.status='pending'
    ORDER BY rr.created_at DESC");
$rd_requests->execute();
$rd_requests = $rd_requests->fetchAll(PDO::FETCH_ASSOC);

// R&D working papers
$rd_papers = $conn->prepare("SELECT wp.*, u.username 
    FROM working_papers wp
    LEFT JOIN users u ON wp.created_by = u.id
    WHERE wp.status='pending'
    ORDER BY wp.created_at DESC");
$rd_papers->execute();
$rd_papers = $rd_papers->fetchAll(PDO::FETCH_ASSOC);

// SDG project revisions
$sdg_projects = $conn->prepare("
    SELECT r.id AS rev_id, r.project_id, r.status, r.created_at,
           p.sdg_number, p.project_title, u.username AS created_by
    FROM sdg_project_revisions r
    JOIN sdg_projects p ON r.project_id = p.id
    LEFT JOIN users u ON r.created_by = u.id
    WHERE r.status='pending'
    ORDER BY r.created_at DESC
");
$sdg_projects->execute();
$sdg_projects = $sdg_projects->fetchAll(PDO::FETCH_ASSOC);

// Pending Patents
$patents = $conn->prepare("SELECT p.*, u.username 
    FROM patents p
    LEFT JOIN users u ON p.created_by = u.id
    WHERE p.status='pending'
    ORDER BY p.created_at DESC");
$patents->execute();
$patents = $patents->fetchAll(PDO::FETCH_ASSOC);

// Pending Issues
$issues = $conn->prepare("SELECT i.*, u.username 
    FROM issues i
    LEFT JOIN users u ON i.created_by = u.id
    WHERE i.status='pending'
    ORDER BY i.created_at DESC");
$issues->execute();
$issues = $issues->fetchAll(PDO::FETCH_ASSOC);

// Pending Placement
$placements = $conn->prepare("SELECT pl.*, u.username 
    FROM placement_projects pl
    LEFT JOIN users u ON pl.created_by = u.id
    WHERE pl.status='pending'
    ORDER BY pl.created_at DESC");
$placements->execute();
$placements = $placements->fetchAll(PDO::FETCH_ASSOC);

// Pending Facility Projects
$facilities = $conn->prepare("SELECT f.*, u.username 
    FROM facilities_projects f
    LEFT JOIN users u ON f.created_by = u.id
    WHERE f.status='pending'
    ORDER BY f.created_at DESC");
$facilities->execute();
$facilities = $facilities->fetchAll(PDO::FETCH_ASSOC);


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - SDG, R&D & Placement Management</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #667eea, #764ba2);
    min-height: 100vh;
    color: #2c3e50;
    padding: 20px;
}

.header {
    background: #fff;
    padding: 1.5rem;
    margin-bottom: 2rem;
    border-radius: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    position: relative;
}

.logout-btn {
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 8px 25px rgba(238, 90, 82, 0.3);
}

.logout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(238, 90, 82, 0.4);
}

.logout-btn::before {
    content: "\f2f5";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
}

.section-title {
    color: white;
    margin: 2rem 0 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid rgba(255, 255, 255, 0.3);
}

.table-wrap {
    background: #fff;
    padding: 1.5rem;
    border-radius: 16px;
    margin: 1rem auto 2.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
}

th {
    background: #6a1b9a;
    color: #fff;
    text-align: left;
    position: sticky;
    top: 0;
}

tr:hover {
    background-color: #f8f9fa;
}

.status-pending {
    background: #fff3cd;
    padding: 6px 12px;
    border-radius: 20px;
    color: #856404;
    font-size: 0.85rem;
    display: inline-block;
}

.action-btn {
    padding: 8px 14px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.85rem;
    display: inline-block;
    margin-right: 5px;
    transition: all 0.2s ease;
}

.view-btn {
    background: #7e48be;
    color: #fff;
}

.view-btn:hover {
    background: #6b3da3;
    transform: translateY(-2px);
}

.undo-btn {
    background: #e67e22;
    color: #fff;
}

.undo-btn:hover {
    background: #d35400;
    transform: translateY(-2px);
}

.reject-btn {
    background: #e74c3c;
    color: #fff;
}

.reject-btn:hover {
    background: #c0392b;
    transform: translateY(-2px);
}

.section-wrapper {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.section-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    transition: 0.3s;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.section-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
}

.section-card .icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    display: inline-block;
    color: #6a1b9a;
}

.sdgs-wrapper {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.sdg-card {
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    transition: 0.3s;
}

.sdg-card:hover {
    transform: translateY(-4px);
    border: 2px solid #667eea;
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.2);
}

.sdg-num {
    font-size: 1.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.sdg-title {
    margin-top: 0.5rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: #4a5568;
}

.empty-row {
    text-align: center;
    padding: 20px;
    color: #7f8c8d;
    font-style: italic;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 10% auto;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    width: 50%;
    max-width: 500px;
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

.form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    resize: vertical;
    min-height: 100px;
}

.submit-btn {
    background: #e74c3c;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 600;
}

.submit-btn:hover {
    background: #c0392b;
}

.error {
    color: #e74c3c;
    margin-bottom: 15px;
    padding: 10px;
    background: #ffeaea;
    border-radius: 4px;
}

.success {
    color: #27ae60;
    margin-bottom: 15px;
    padding: 10px;
    background: #eaffea;
    border-radius: 4px;
}

@media (max-width: 1200px) {
    .section-wrapper {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
    .modal-content {
        width: 70%;
    }
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    .logout-btn {
        position: static;
        margin-top: 1rem;
    }
    
    .section-wrapper {
        grid-template-columns: 1fr;
    }
    
    table {
        font-size: 0.9rem;
    }
    
    th, td {
        padding: 8px 10px;
    }
    
    .modal-content {
        width: 90%;
        margin: 20% auto;
    }
}
</style>
</head>
<body>
    
<div class="header">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['username']) ?> (<?= $_SESSION['role'] ?>)</h2>
    <button class="logout-btn" onclick="window.location.href='logout.php'">Logout</button>
</div>

<?php if (isset($error)): ?>
<div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if (isset($_GET['rejected'])): ?>
<div class="success">Item has been rejected successfully.</div>
<?php endif; ?>

<div class="section-wrapper">
    <!-- SDG Content Requests -->
    <div class="section-card" onclick="window.location.href='#sdg-requests'">
        <div class="icon">📄</div>
        <h3>SDG Content Requests</h3>
        <p><?= count($sdg_requests) ?> pending</p>
    </div>
    
    <!-- SDG Project Approvals -->
    <div class="section-card" onclick="window.location.href='#sdg-projects'">
        <div class="icon">✅</div>
        <h3>SDG Project Approvals</h3>
        <p><?= count($sdg_projects) ?> pending</p>
    </div>

    <!-- R&D Project Approvals -->
    <div class="section-card" onclick="window.location.href='#rd-revisions'">
        <div class="icon">📊</div>
        <h3>R&D Project Approvals</h3>
        <p><?= count($rd_requests) ?> pending</p>
    </div>

    <!-- R&D Working Papers -->
    <div class="section-card" onclick="window.location.href='#rd-papers'">
        <div class="icon">📂</div>
        <h3>R&D Working Papers</h3>
        <p><?= count($rd_papers) ?> pending</p>
    </div>

    <!-- Patents -->
    <div class="section-card" onclick="window.location.href='#patents'">
        <div class="icon">📝</div>
        <h3>Patents</h3>
        <p><?= count($patents) ?> pending</p>
    </div>

    <!-- Issues -->
    <div class="section-card" onclick="window.location.href='#issues'">
        <div class="icon">📚</div>
        <h3>Issues</h3>
        <p><?= count($issues) ?> pending</p>
    </div>

    <!-- Placement -->
    <div class="section-card" onclick="window.location.href='#placement'">
        <div class="icon">🎓</div>
        <h3>Placement Projects</h3>
        <p><?= count($placements) ?> pending</p>
    </div>

    <!-- Facilities -->
<div class="section-card" onclick="window.location.href='#facilities'">
    <div class="icon">🏢</div>
    <h3>Facilities Projects</h3>
    <p><?= count($facilities) ?> pending</p>
</div>

</div>

<!-- SDG Requests -->
<h2 id="sdg-requests" class="section-title">📑 Pending SDG Requests</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>SDG</th><th>Title</th><th>Requested By</th><th>Status</th><th>Requested At</th><th>Action</th></tr>
    <?php if(empty($sdg_requests)): ?>
    <tr><td colspan="7" class="empty-row">No pending SDG requests</td></tr>
    <?php else: foreach($sdg_requests as $r): ?>
    <tr>
        <td>#<?=$r['id']?></td>
        <td>SDG-<?=$r['sdg_number']?></td>
        <td><?=htmlspecialchars($r['title'])?></td>
        <td><?=htmlspecialchars($r['requested_by'])?></td>
        <td><span class="status-pending"><?=$r['status']?></span></td>
        <td><?=date('M d, Y H:i', strtotime($r['created_at']))?></td>
        <td>
            <a class="action-btn view-btn" href="sdg_request_view.php?id=<?=$r['id']?>">👁 View</a>
            <a class="action-btn undo-btn" href="?sdg_undo_id=<?=$r['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$r['id']?>, 'sdg_request')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- SDG Project Approvals -->
<h2 id="sdg-projects" class="section-title">📑 Pending SDG Project Approvals</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>SDG</th><th>Project Title</th><th>Submitted By</th><th>Submitted At</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($sdg_projects)): ?>
    <tr><td colspan="7" class="empty-row">No pending project approvals</td></tr>
    <?php else: foreach($sdg_projects as $p): ?>
    <tr>
        <td>#<?=$p['rev_id']?></td>
        <td>SDG-<?=$p['sdg_number']?></td>
        <td><?=htmlspecialchars($p['project_title'])?></td>
        <td><?=htmlspecialchars($p['created_by'] ?? 'Unknown')?></td>
        <td><?=date('M d, Y H:i', strtotime($p['created_at']))?></td>
        <td><span class="status-pending"><?=$p['status']?></span></td>
        <td>
            <a class="action-btn view-btn" href="super_admin_request.php?rev_id=<?=$p['rev_id']?>">👁 View</a>
            <a class="action-btn undo-btn" href="?project_undo_id=<?=$p['rev_id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$p['rev_id']?>, 'sdg_project')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- R&D Revisions -->
<h2 id="rd-revisions" class="section-title">📑 Pending R&D Revisions</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Section</th><th>Submitted By</th><th>Submitted At</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($rd_requests)): ?>
    <tr><td colspan="6" class="empty-row">No pending revisions</td></tr>
    <?php else: foreach($rd_requests as $r): ?>
    <tr>
        <td>#<?=$r['id']?></td>
        <td><?=htmlspecialchars($rd_titles[$r['rd_number']] ?? 'Unknown')?></td>
        <td><?=htmlspecialchars($r['username'] ?? 'Unknown')?></td>
        <td><?=date('M d, Y H:i', strtotime($r['created_at']))?></td>
        <td><span class="status-pending"><?=$r['status']?></span></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_rd_reviews.php?rev_id=<?=$r['id']?>">👁 View</a>
            <a class="action-btn undo-btn" href="?rd_undo_id=<?=$r['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$r['id']?>, 'rd_revision')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- R&D Working Papers -->
<h2 id="rd-papers" class="section-title">📂 Pending R&D Working Papers</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Department</th><th>Title</th><th>Authors</th><th>Submitted By</th><th>Uploaded At</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($rd_papers)): ?>
    <tr><td colspan="8" class="empty-row">No pending working papers</td></tr>
    <?php else: foreach($rd_papers as $p): ?>
    <tr>
        <td>#<?=$p['id']?></td>
        <td><?=htmlspecialchars($p['department'])?></td>
        <td><?=htmlspecialchars($p['title'])?></td>
        <td><?=htmlspecialchars($p['authors'])?></td>
        <td><?=htmlspecialchars($p['username'] ?? 'Unknown')?></td>
        <td><?=date('M d, Y H:i', strtotime($p['created_at']))?></td>
        <td><span class="status-pending"><?=$p['status']?></span></td>
        <td>
            <?php if($p['pdf_path']): ?>
                <a class="action-btn view-btn" href="../<?=htmlspecialchars($p['pdf_path'])?>" target="_blank">📄 View</a>
            <?php endif; ?>
            <a class="action-btn undo-btn" href="?rd_undo_id=<?=$p['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$p['id']?>, 'rd_paper')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- PATENTS -->
<h2 id="patents" class="section-title">📝 Pending Patents</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Type</th><th>Title</th><th>Inventors</th><th>Submitted By</th><th>Filing Date</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($patents)): ?>
    <tr><td colspan="10" class="empty-row">No pending patents</td></tr>
    <?php else: foreach($patents as $pt): ?>
    <tr>
        <td>#<?=$pt['id']?></td>
        <td><?=htmlspecialchars($pt['patent_type'])?></td>
        <td><?=htmlspecialchars($pt['title'])?></td>
        <td><?=htmlspecialchars($pt['inventors'])?></td>
        <td><?=htmlspecialchars($pt['username'] ?? 'Unknown')?></td>
        <td><?= $pt['filing_date'] ? date('M d, Y', strtotime($pt['filing_date'])) : '-' ?></td>
        <td><span class="status-pending"><?=$pt['status']?></span></td>
        <td>
            <?php if($pt['pdf_path']): ?>
                <a class="action-btn view-btn" href="../<?=htmlspecialchars($pt['pdf_path'])?>" target="_blank">📄 View</a>
            <?php endif; ?>
            <a class="action-btn undo-btn" href="?patent_undo_id=<?=$pt['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$pt['id']?>, 'patent')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- ISSUES -->
<h2 id="issues" class="section-title">📚 Pending Issues</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Type</th><th>Volume</th><th>Number</th><th>Title</th><th>Authors</th><th>Submitted By</th><th>Published Date</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($issues)): ?>
    <tr><td colspan="10" class="empty-row">No pending issues</td></tr>
    <?php else: foreach($issues as $issue): ?>
    <tr>
        <td>#<?=$issue['id']?></td>
        <td><?=htmlspecialchars($issue['issue_type'])?></td>
        <td><?=htmlspecialchars($issue['volume'])?></td>
        <td><?=htmlspecialchars($issue['number'])?></td>
        <td><?=htmlspecialchars($issue['title'])?></td>
        <td><?=htmlspecialchars($issue['authors'])?></td>
        <td><?=htmlspecialchars($issue['username'] ?? 'Unknown')?></td>
        <td><?= $issue['published_date'] ? date('M d, Y', strtotime($issue['published_date'])) : '-' ?></td>
        <td><span class="status-pending"><?=$issue['status']?></span></td>
        <td>
            <?php if($issue['pdf_path']): ?>
                <a class="action-btn view-btn" href="../<?=htmlspecialchars($issue['pdf_path'])?>" target="_blank">📄 View</a>
            <?php endif; ?>
            <a class="action-btn undo-btn" href="?issue_undo_id=<?=$issue['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$issue['id']?>, 'issue')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>

<!-- PLACEMENT PROJECTS -->
<h2 id="placement" class="section-title">🎓 Pending Placement Projects</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Section</th><th>Project Title</th><th>Submitted By</th><th>Submitted At</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($placements)): ?>
    <tr><td colspan="7" class="empty-row">No pending placement projects</td></tr>
    <?php else: foreach($placements as $pl): ?>
    <tr>
        <td>#<?=$pl['id']?></td>
        <td><?=htmlspecialchars($placement_titles[$pl['placement_no']] ?? 'Unknown')?></td>
        <td><?=htmlspecialchars($pl['project_title'])?></td>
        <td><?=htmlspecialchars($pl['username'] ?? 'Unknown')?></td>
        <td><?=date('M d, Y H:i', strtotime($pl['created_at']))?></td>
        <td><span class="status-pending"><?=$pl['status']?></span></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_placement_request.php?id=<?=$pl['id']?>">👁 View</a>
            <a class="action-btn undo-btn" href="?placement_undo_id=<?=$pl['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$pl['id']?>, 'placement')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>


<!-- FACILITY PROJECTS -->
<h2 id="facilities" class="section-title">🏢 Pending Facility Projects</h2>
<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Facility</th><th>Project Title</th><th>Submitted By</th><th>Submitted At</th><th>Status</th><th>Action</th></tr>
    <?php if(empty($facilities)): ?>
    <tr><td colspan="7" class="empty-row">No pending facility projects</td></tr>
    <?php else: foreach($facilities as $f): ?>
    <tr>
        <td>#<?=$f['id']?></td>
        <td>Facility-<?=$f['facility_no']?></td>
        <td><?=htmlspecialchars($f['project_title'])?></td>
        <td><?=htmlspecialchars($f['username'] ?? 'Unknown')?></td>
        <td><?=date('M d, Y H:i', strtotime($f['created_at']))?></td>
        <td><span class="status-pending"><?=$f['status']?></span></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_facility_request.php?id=<?=$f['id']?>">👁 View</a>
            <a class="action-btn undo-btn" href="?facility_undo_id=<?=$f['id']?>">↩ Undo</a>
            <button class="action-btn reject-btn" onclick="openRejectModal(<?=$f['id']?>, 'facility')">❌ Reject</button>
        </td>
    </tr>
    <?php endforeach; endif; ?>
</table>
</div>


<!-- Rejection Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Reject Item</h2>
        <form method="post" action="">
            <input type="hidden" id="reject_item_id" name="item_id">
            <input type="hidden" id="reject_item_type" name="item_type">
            
            <div class="form-group">
                <label for="reject_reason">Reason for Rejection:</label>
                <textarea id="reject_reason" name="reject_reason" required></textarea>
            </div>
            
            <button type="submit" name="reject_submit" class="submit-btn">Submit Rejection</button>
        </form>
    </div>
</div>

<script>
// Add smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth'
            });
        }
    });
});

// Add highlight effect when navigating to a section
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.background = 'rgba(255, 255, 255, 0.1)';
            entry.target.style.padding = '1rem';
            entry.target.style.borderRadius = '8px';
            setTimeout(() => {
                entry.target.style.background = '';
                entry.target.style.padding = '';
                entry.target.style.borderRadius = '';
            }, 2000);
        }
    });
}, { threshold: 0.5 });

document.querySelectorAll('.section-title').forEach(title => {
    observer.observe(title);
});

// Modal functionality
const modal = document.getElementById("rejectModal");
const span = document.getElementsByClassName("close")[0];

function openRejectModal(itemId, itemType) {
    document.getElementById("reject_item_id").value = itemId;
    document.getElementById("reject_item_type").value = itemType;
    modal.style.display = "block";
}

span.onclick = function() {
    modal.style.display = "none";
}

window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>


<div class="section-wrapper">
    <!-- SDG Content Requests -->
    <div class="section-card">
        <div class="icon">📄</div>
        <h3>SDG Content Requests</h3>
        <div class="sdgs-wrapper">
            <?php foreach($sdg_titles as $i=>$title): ?>
            <div class="sdg-card" onclick="window.location.href='requests.php?no=<?=$i?>'">
                <div class="sdg-num">SDG</div>
                <div class="sdg-title">Pending Approvals</div>
             
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- SDG Project Approvals -->
    <div class="section-card">
        <div class="icon">✅</div>
        <h3>SDG Project Approvals</h3>
        <div class="sdgs-wrapper">
            <?php foreach($sdg_titles as $i=>$title): ?>
            <div class="sdg-card" onclick="window.location.href='super_admin_request.php?sdg_no=<?=$i?>'">
                <div class="sdg-num">SDG</div>
                <div class="sdg-title">Pending Approvals</div>
                
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- R&D Project Approvals -->
    <div class="section-card">
        <div class="icon">📊</div>
        <h3>R&D Project Approvals</h3>
        <div class="sdg-card" onclick="window.location.href='superadmin_rd_requests.php'">
            <div class="sdg-num">R&D</div>
            <div class="sdg-title">Pending Approvals</div>
        </div>
    </div>

    <div class="section-card">
        <div class="icon">📊</div>
        <h3>Placement</h3>
        <div class="sdg-card" onclick="window.location.href='superadmin_placement_requests.php'">
            <div class="sdg-num">Placement</div>
            <div class="sdg-title">Pending Approvals</div>
        </div>
    </div>

    <div class="section-card">
        <div class="icon">📊</div>
        <h3>Facility Projects</h3>
        <div class="sdg-card" onclick="window.location.href='superadmin_facility_requests.php'">
            <div class="sdg-num">Facility</div>
            <div class="sdg-title">Pending Approvals</div>
        </div>
    </div>


    
</div>

</body>
</html>