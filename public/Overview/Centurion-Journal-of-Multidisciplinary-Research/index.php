<?php
// overview.php
session_start();
require_once("../../../config/db.php");

// Fetch latest revision for R&D Overview (rd_number = 13)
$stmt = $conn->prepare("
    SELECT r.revision_data, r.status, r.created_at
    FROM rd_page_revisions r
    WHERE r.rd_number = ?
    ORDER BY r.created_at DESC
    LIMIT 1
");
$stmt->execute([13]);
$latest_revision = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch the most recent approved revision if latest is not approved
$approved_revision = null;
if ($latest_revision && $latest_revision['status'] !== 'approved') {
    $stmt = $conn->prepare("
        SELECT r.revision_data, r.status, r.created_at
        FROM rd_page_revisions r
        WHERE r.rd_number = ? AND r.status = 'approved'
        ORDER BY r.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([13]);
    $approved_revision = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Use the latest approved revision, or fallback to latest if none approved exists
$display_revision = ($approved_revision) ? $approved_revision : $latest_revision;

// Decode revision content
$page = null;
if ($display_revision) {
    $page = json_decode($display_revision['revision_data'], true);
    $page['status'] = $display_revision['status'];
    $page['is_latest'] = ($display_revision === $latest_revision);
}
?>

<?php include_once("../../../includes/header.php"); ?>

<style>
body {margin:0; font-family: Arial, sans-serif; background:#fff; color:#333;}

/* Golden Header */
.page-header {background:#b08d57; text-align:center; padding:40px 20px;}
.page-header h1 {margin:0; font-size:2.5rem; color:#fff; font-weight:700;}

/* Tabs */
.tabs {display:flex; justify-content:center; gap:10px; margin:20px 0;}
.tabs button {background:#f5f5f5; border:1px solid #ddd; padding:10px 20px; border-radius:5px; cursor:pointer; font-weight:600;}
.tabs button:hover {background:#b08d57; color:#fff; border-color:#b08d57;}

/* Filter bar */
.filter-bar {display:flex; justify-content:center; gap:10px; margin:20px 0;}
.filter-bar select, .filter-bar button {
    padding:8px 12px; border:1px solid #ccc; border-radius:5px; font-size:0.95rem;
}
.filter-bar button {background:#6c3483; color:#fff; cursor:pointer; border:none;}
.filter-bar button:hover {background:#512769;}

/* Layout */
.layout {display:flex; max-width:1200px; margin:20px auto; gap:20px;}

/* Sidebar */
/* Sidebar */
.sidebar {flex:0 0 280px;}
.sidebar .box {background:#f9f9f9; margin-bottom:20px; border-radius:8px; padding:15px; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
.sidebar h3 {margin-top:0; font-size:1.1rem; color:#444; border-bottom:2px solid #b08d57; padding-bottom:5px;}
.sidebar ul {list-style:none; padding:0; margin:0;}
.sidebar ul li {padding:8px; border-bottom:1px solid #eee;}
.sidebar ul li a {color:inherit; text-decoration:none; display:block;}
.sidebar ul li:hover {background:#b08d57;}
.sidebar ul li:hover a {color:#fff;}
.sidebar .stat {background:#ff6600; color:#fff; padding:12px; font-weight:600; border-radius:6px; margin-bottom:10px; text-align:center; font-size:1rem;}

/* Main content */
.main {flex:1; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);}

/* Red Stats Strip */
.red-strip {display:flex; justify-content:space-around; background:#c0392b; color:#fff; border-radius:8px; padding:15px; margin-bottom:20px;}
.red-strip .stat {text-align:center;}
.red-strip .stat h2 {margin:0; font-size:1.8rem;}
.red-strip .stat p {margin:5px 0 0; font-size:0.9rem;}

/* Text & Images */
.main h2 {margin-top:20px; font-size:1.4rem; color:#b08d57;}
.main p {line-height:1.6; margin:10px 0;}
.main img {width:100%; max-width:260px; border-radius:10px; margin:15px 0; display:block;}

/* Status message */
.status-msg {padding:15px; border-radius:8px; margin:15px 0; font-weight:600;}
.status-pending {background:#fff3cd; color:#856404; border:1px solid #ffeeba;}
.status-rejected {background:#f8d7da; color:#721c24; border:1px solid #f5c6cb;}
.status-notice {background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb;}

/* Image gallery */
.image-gallery {display:flex; flex-wrap:wrap; gap:15px; margin:15px 0;}
.image-gallery img {max-width:200px; height:auto; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1);}

/* PDF list */
.pdf-list {margin:15px 0;}
.pdf-item {display:flex; align-items:center; gap:10px; padding:10px; border:1px solid #eee; border-radius:6px; margin-bottom:8px;}
.pdf-icon {width:32px; height:32px; background:#6a1b9a; color:#fff; border-radius:6px; display:flex; align-items:center; justify-content:center; font-weight:bold;}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1><?= htmlspecialchars($page['title'] ?? 'Centurion Journal of Multidisciplinary Research') ?></h1>
</div>

<!-- Tabs -->
<div class="tabs">
    <button>Learn the World</button>
    <button>Experience the World</button>
    <button>Change the World</button>
</div>

<!-- Filter -->
<div class="filter-bar">
    <select><option>Select Level</option></select>
    <select><option>Select Campus</option></select>
    <select><option>Select Course</option></select>
    <button>Submit</button>
</div>

<!-- Layout -->
<div class="layout">

    <!-- Sidebar -->
     <!-- Sidebar -->
    <aside class="sidebar">
        <div class="box">
            <h3>Journal Sections</h3>
            <ul class="sidebar-nav">
                  <li><a href="/cutmodisha/public/Overview/centurion-journal-of-multidisciplinary-research/">Centurion Journal of Multidisciplinary Research</a></li>
                <li><a href="/cutmodisha/public/Overview/editorial-board/">Editorial Board</a></li>
                <li><a href="/cutmodisha/public/Overview/general-guideline-for-authors/">General Guideline for Authors</a></li>
                <li><a href="/cutmodisha/public/Overview/peer-review-process/">Peer Review Process</a></li>
                <li><a href="/cutmodisha/public/Overview/submissions/">Submissions</a></li>
                <li><a href="/cutmodisha/public/Overview/issues/">Issues</a></li></ul>
        </div>
        <div class="stat">Centurion Glimpses</div>
        
       <div class="stat">6 Campuses in Odisha</div>
       <div class="stat">100 Skill Courses across 12 sectors</div>
       <div class="stat">40 Outreach Centers in Remote Areas</div>
       <div class="stat">52 Industry Sponsored Labs</div>
       <div class="stat">2,000 Teaching & Non Teaching Staff</div>
       <div class="stat">9 Focused SDG</div>
       <div class="stat">50+ Patents</div>
       <div class="stat">20,000+ Students</div>
    </aside>

    <!-- Main -->
    <main class="main">
        <!-- Red strip stats -->
        <div class="red-strip">
            <div class="stat"><h2>10</h2><p>Schools</p></div>
            <div class="stat"><h2>12</h2><p>Departments</p></div>
            <div class="stat"><h2>16</h2><p>Disciplines</p></div>
            <div class="stat"><h2>25</h2><p>Institutes</p></div>
            <div class="stat"><h2>15</h2><p>Research Labs</p></div>
            <div class="stat"><h2>07</h2><p>Programs</p></div>
        </div>

        <!-- Status Messages -->
        <?php if ($latest_revision && !$page['is_latest']): ?>
            <div class="status-msg status-notice">
                ℹ️ This page update sotly.
            </div>
        <?php endif; ?>

        <!-- Dynamic Content from Latest Approved Revision -->
        <?php if ($page): ?>
            <?php if ($page['status'] === 'approved'): ?>
                <?= $page['content'] ?>
                
                <!-- Display Images if available -->
                <?php if (!empty($page['images'])): ?>
                    <div class="image-gallery">
                        <?php foreach ($page['images'] as $image): ?>
                            <img src="/cutmodisha/public/images/<?= htmlspecialchars($image) ?>" alt="Journal Image">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Display PDFs if available -->
                <?php if (!empty($page['pdfs'])): ?>
                    <div class="pdf-list">
                        <h3>Related Documents</h3>
                        <?php foreach ($page['pdfs'] as $pdf): ?>
                            <div class="pdf-item">
                                <div class="pdf-icon">PDF</div>
                                <a href="/cutmodisha/public/files/<?= htmlspecialchars($pdf) ?>" target="_blank">
                                    <?= htmlspecialchars($pdf) ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
            <?php elseif ($page['status'] === 'pending'): ?>
                <div class="status-msg status-pending">⏳ This page is pending approval. Please check back later.</div>
            <?php elseif ($page['status'] === 'rejected'): ?>
                <div class="status-msg status-rejected">❌ This page has been rejected and is not available.</div>
            <?php else: ?>
                <p>Content is not available yet.</p>
            <?php endif; ?>
        <?php else: ?>
            <p>Content is not available yet.</p>
        <?php endif; ?>
    </main>
</div>

<?php include_once("../../../includes/footer.php"); ?>