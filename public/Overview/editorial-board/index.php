<?php
// overview.php
session_start();
require_once("../../../config/db.php");

// ✅ Fetch all revisions for R&D Overview (rd_number = 14)
$stmt = $conn->prepare("
    SELECT r.revision_data, r.status, r.created_at
    FROM rd_page_revisions r
    WHERE r.rd_number = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([14]);
$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Decode revisions and keep only latest per title
$pages = [];
if ($revisions) {
    foreach ($revisions as $rev) {
        $decoded = json_decode($rev['revision_data'], true);
        if ($decoded && !empty($decoded['title'])) {
            $title = $decoded['title'];
            // If title not seen before → save this (latest because we sorted DESC by created_at)
            if (!isset($pages[$title])) {
                $decoded['status'] = $rev['status'];
                $decoded['created_at'] = $rev['created_at'];
                $pages[$title] = $decoded;
            }
        }
    }
    // Reset array to normal index
    $pages = array_values($pages);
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

/* Accordion */
.accordion {
  border:1px solid #ddd;
  border-radius:8px;
  margin-bottom:15px;
  box-shadow:0 2px 6px rgba(0,0,0,0.1);
  overflow:hidden;
}
.accordion-header {
  padding:15px;
  background:#f9f9f9;
  cursor:pointer;
  display:flex;
  justify-content:space-between;
  align-items:center;
  font-weight:600;
  font-size:1rem;
}
.accordion-header:hover {background:#b08d57; color:#fff;}
.accordion-icon {font-size:1.2rem; transition:transform 0.3s;}
.accordion-content {display:none; padding:15px; background:#fff;}
.accordion.active .accordion-content {display:block;}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1><?= htmlspecialchars($pages[0]['title'] ?? 'Overview') ?></h1>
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

        <!-- ✅ Show only latest Approved Revisions per title -->
        <?php if ($pages): ?>
            <?php foreach ($pages as $page): ?>
                <?php if ($page['status'] === 'approved'): ?>
                    <div class="accordion">
                        <div class="accordion-header">
                            <?= htmlspecialchars($page['title']) ?>
                            <span class="accordion-icon">+</span>
                        </div>
                        <div class="accordion-content">
                            <?= $page['content'] ?>
                        </div>
                    </div>
                <?php elseif ($page['status'] === 'pending'): ?>
                    <div class="status-msg status-pending">⏳ Pending approval (<?= htmlspecialchars($page['title']) ?>)</div>
                <?php elseif ($page['status'] === 'rejected'): ?>
                    <div class="status-msg status-rejected">❌ Rejected (<?= htmlspecialchars($page['title']) ?>)</div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Content is not available yet.</p>
        <?php endif; ?>
    </main>
</div>

<script>
// ✅ Accordion Toggle (one open at a time, icon change)
document.querySelectorAll('.accordion-header').forEach(header => {
  header.addEventListener('click', () => {
    const currentAccordion = header.parentElement;
    const allAccordions = document.querySelectorAll('.accordion');

    allAccordions.forEach(acc => {
      const icon = acc.querySelector('.accordion-icon');
      if (acc === currentAccordion) {
        acc.classList.toggle('active');
        icon.textContent = acc.classList.contains('active') ? '−' : '+';
      } else {
        acc.classList.remove('active');
        if (icon) icon.textContent = '+';
      }
    });
  });
});
</script>

<?php include_once("../../../includes/footer.php"); ?>
