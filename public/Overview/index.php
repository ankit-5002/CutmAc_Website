<?php
// overview.php
session_start();
require_once("../../config/db.php");

/*
    This page renders the public Overview section (R&D - 1).
    It shows the latest APPROVED revision, or falls back to pending/rejected if no approved exists.
*/

// --------------- Config ---------------
$RD_NUMBER   = 1;
$imagesKey   = 'images'; // JSON key in revision_data that holds image filenames
$pdfsKey     = 'pdfs';   // JSON key in revision_data that holds pdf filenames

$imgBaseUrl  = "/cutmodisha/public/images/";
$pdfBaseUrl  = "/cutmodisha/public/files/";

// --------------- Smart Revision Selection ---------------
// First: Fetch the latest revision
$stmt = $conn->prepare("
    SELECT r.revision_data, r.status, r.created_at
    FROM rd_page_revisions r
    WHERE r.rd_number = ?
    ORDER BY r.created_at DESC
    LIMIT 1
");
$stmt->execute([$RD_NUMBER]);
$latest_revision = $stmt->fetch(PDO::FETCH_ASSOC);

// Second: If latest is not approved, look for most recent approved revision
$approved_revision = null;
if ($latest_revision && $latest_revision['status'] !== 'approved') {
    $stmt = $conn->prepare("
        SELECT r.revision_data, r.status, r.created_at
        FROM rd_page_revisions r
        WHERE r.rd_number = ? AND r.status = 'approved'
        ORDER BY r.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$RD_NUMBER]);
    $approved_revision = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Third: Use the latest approved revision, or fallback to latest if none approved exists
$display_revision = ($approved_revision) ? $approved_revision : $latest_revision;

// Fourth: If no revisions at all, check rd_pages table
$fallback_content = null;
if (!$display_revision) {
    $pstmt = $conn->prepare("SELECT title, content FROM rd_pages WHERE rd_number = ? LIMIT 1");
    $pstmt->execute([$RD_NUMBER]);
    $fallback_content = $pstmt->fetch(PDO::FETCH_ASSOC);
}

// --------------- Process Content ---------------
$title = "Overview";
$content = "";
$status = null;
$images = [];
$pdfs = [];
$is_latest = false;
$has_newer_pending = false;

if ($display_revision) {
    $page = json_decode($display_revision['revision_data'] ?? "{}", true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($page)) {
        $title   = !empty($page['title']) ? $page['title'] : $title;
        $content = $page['content'] ?? "";
        $images  = isset($page[$imagesKey]) && is_array($page[$imagesKey]) ? $page[$imagesKey] : [];
        $pdfs    = isset($page[$pdfsKey]) && is_array($page[$pdfsKey]) ? $page[$pdfsKey] : [];
    }
    $status = $display_revision['status'] ?? null;
    $is_latest = ($display_revision === $latest_revision);
    $has_newer_pending = ($latest_revision && $latest_revision['status'] === 'pending' && !$is_latest);
} elseif ($fallback_content) {
    // Fallback to rd_pages content
    $title   = $fallback_content['title']   ?? $title;
    $content = $fallback_content['content'] ?? "";
    $status  = 'approved';
}

include_once("../../includes/header.php");
?>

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
.sidebar {flex:0 0 280px;}
.sidebar .box {background:#f9f9f9; margin-bottom:20px; border-radius:8px; padding:15px; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
.sidebar h3 {margin-top:0; font-size:1.1rem; color:#444; border-bottom:2px solid #b08d57; padding-bottom:5px;}
.sidebar ul {list-style:none; padding:0; margin:0;}
.sidebar ul li {padding:8px; border-bottom:1px solid #eee; cursor:pointer;}
.sidebar ul li:hover {background:#b08d57; color:#fff;}
.sidebar .stat {background:#ff6600; color:#fff; padding:12px; font-weight:600; border-radius:6px; margin-bottom:10px; text-align:center; font-size:1rem;}

/* Main content */
.main {flex:1; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);}

/* Red Stats Strip */
.red-strip {display:flex; justify-content:space-around; background:#c0392b; color:#fff; border-radius:8px; padding:15px; margin-bottom:20px;}
.red-strip .stat {text-align:center;}
.red-strip .stat h2 {margin:0; font-size:1.8rem;}
.red-strip .stat p {margin:5px 0 0; font-size:0.9rem;}

/* Dynamic content */
.main h2 {margin-top:20px; font-size:1.4rem; color:#b08d57;}
.main p {line-height:1.6; margin:10px 0;}
.main img {width:100%; max-width:260px; border-radius:10px; margin:15px 0; display:block;}

/* Status message */
.status-msg {padding:15px; border-radius:8px; margin:15px 0; font-weight:600;}
.status-pending {background:#fff3cd; color:#856404; border:1px solid #ffeeba;}
.status-rejected {background:#f8d7da; color:#721c24; border:1px solid #f5c6cb;}
.status-notice {background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb;}

/* Media block */
.media-block {margin-top:25px; border-top:1px dashed #e3e3e3; padding-top:20px;}
.media-block h3 {margin:0 0 10px; color:#b08d57; font-size:1.2rem;}
.media-grid {display:flex; flex-wrap:wrap; gap:10px;}
.media-thumb {width:140px; height:100px; border:1px solid #eee; border-radius:8px; overflow:hidden; cursor:pointer; background:#fafafa; display:flex; align-items:center; justify-content:center;}
.media-thumb img {max-width:100%; max-height:100%; display:block;}

/* PDF list */
.pdf-list {list-style:none; padding:0; margin:10px 0 0;}
.pdf-list li {margin:8px 0;}
.pdf-list a {text-decoration:none; color:#6c3483; font-weight:600;}
.pdf-list a:hover {text-decoration:underline;}

/* Lightbox */
.lightbox {position:fixed; inset:0; background:rgba(0,0,0,0.8); display:none; align-items:center; justify-content:center; z-index:9999;}
.lightbox img {max-width:90vw; max-height:85vh; border-radius:8px; box-shadow:0 10px 40px rgba(0,0,0,0.5);}
.lightbox.close-zone {cursor:pointer;}
.lightbox .close-btn {position:absolute; top:20px; right:25px; background:#000; color:#fff; border:none; font-size:1.2rem; padding:8px 12px; border-radius:6px; cursor:pointer;}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1><?= htmlspecialchars($title) ?></h1>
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
    <aside class="sidebar">
        <div class="box">
            <h3>Overview</h3>
            <ul class="sidebar-nav">
                <li><a href="/cutmodisha/public/Overview/">Overview</a></li>
                <li><a href="/cutmodisha/public/Overview/ph-d-programme/">Ph.D Programme</a></li>
                <li><a href="/cutmodisha/public/Overview/ph-d-awarded-scholars/">Ph.D Awarded Scholars</a></li>
                <li><a href="/cutmodisha/public/Overview/ph-d-guidelines/">Ph.D Guidelines</a></li>
                <li><a href="/cutmodisha/public/Overview/institute-ethics-committee/">Institute Ethics Committee</a></li>
                <li><a href="/cutmodisha/public/Overview/working-papers/">Working Papers</a></li>
            </ul>
        </div>

        <div class="stat">104 Research Scholars</div>
        <div class="stat">27 Research Centers</div>
        <div class="stat">120+ Books Published</div>
        <div class="stat">1700+ Job Offers</div>
        <div class="stat">200+ Recruiters</div>
        <div class="stat">52 Industry Sponsored Labs</div>
        <div class="stat">100 Skill Courses</div>
        <div class="stat">100+ High Profile Visitors</div>
        <div class="stat">120+ Skill Course Students</div>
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

        <!-- Status Notifications -->
        <?php if ($has_newer_pending): ?>
            <div class="status-msg status-notice">
                ℹ️ Showing the latest approved content. A newer version is pending review.
            </div>
        <?php endif; ?>

        <!-- Dynamic Content -->
        <?php if ($status === 'approved'): ?>
            <?= $content ?>
            
            <!-- Media (Images & PDFs) -->
            <?php if (!empty($images) || !empty($pdfs)): ?>
                <div class="media-block">
                    <h3>Media</h3>

                    <?php if (!empty($images)): ?>
                        <div class="media-grid">
                            <?php foreach ($images as $img): 
                                $safeImg = basename($img);
                                $imgPath = $imgBaseUrl . $safeImg;
                            ?>
                                <div class="media-thumb" data-full="<?= htmlspecialchars($imgPath) ?>">
                                    <img src="<?= htmlspecialchars($imgPath) ?>" alt="">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($pdfs)): ?>
                        <ul class="pdf-list">
                            <?php foreach ($pdfs as $pdf): 
                                $safePdf = basename($pdf);
                                $pdfPath = $pdfBaseUrl . $safePdf;
                            ?>
                                <li>📄 <a href="<?= htmlspecialchars($pdfPath) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($safePdf) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php elseif ($status === 'pending'): ?>
            <div class="status-msg status-pending">⏳ This page is pending approval. Please check back later.</div>
        <?php elseif ($status === 'rejected'): ?>
            <div class="status-msg status-rejected">❌ This page has been rejected and is not available.</div>
        <?php else: ?>
            <p>Content is not available yet.</p>
        <?php endif; ?>
    </main>
</div>

<!-- Lightbox -->
<div id="lightbox" class="lightbox">
    <button class="close-btn" aria-label="Close">✕ Close</button>
    <img id="lightbox-img" src="" alt="">
</div>

<script>
(function(){
    // Image Lightbox
    const lb = document.getElementById('lightbox');
    const lbImg = document.getElementById('lightbox-img');
    document.querySelectorAll('.media-thumb').forEach(el => {
        el.addEventListener('click', () => {
            const full = el.getAttribute('data-full');
            if (full) {
                lbImg.src = full;
                lb.style.display = 'flex';
            }
        });
    });
    lb.addEventListener('click', (e) => {
        if (e.target === lb || e.target.classList.contains('close-btn')) {
            lb.style.display = 'none';
            lbImg.src = '';
        }
    });
})();
</script>

<?php include_once("../../includes/footer.php"); ?>