<?php
// issues.php (Public View with Accordion by Volume/Type)
session_start();
require_once("../../../config/db.php");

// Fetch all approved issues grouped by type and volume
$stmt = $conn->prepare("
    SELECT i.id, i.issue_type, i.volume, i.number, i.title, i.authors, i.published_date, 
           i.is_special, i.special_title, i.pdf_path, i.status, i.created_at
    FROM issues i
    WHERE i.status = 'approved'
    ORDER BY i.issue_type, i.volume DESC, i.number DESC, i.created_at DESC
");
$stmt->execute();
$issues = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by issue type and volume
$grouped = [];
foreach ($issues as $issue) {
    $grouped[$issue['issue_type']][$issue['volume']][] = $issue;
}
?>

<?php include_once("../../../includes/header.php"); ?>

<style>
body {margin:0; font-family: 'Inter', Arial, sans-serif; background:#fff; color:#333;}

/* Golden Header */
.page-header {background:#b08d57; text-align:center; padding:40px 20px;}
.page-header h1 {margin:0; font-size:2.5rem; color:#fff; font-weight:700;}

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

/* Main */
.main {flex:1; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);}
.main h2 {margin-top:20px; font-size:1.4rem; color:#b08d57;}

/* Accordion */
.accordion {margin-top:15px;}
.accordion-item {border:1px solid #ddd; border-radius:6px; margin-bottom:8px; overflow:hidden;}
.accordion-header {
    background:#f8f9fa; 
    padding:14px; 
    cursor:pointer; 
    font-weight:600; 
    font-size:1rem; 
    color:#c00; 
    display:flex; 
    justify-content:space-between; 
    align-items:center;
}
.accordion-header.active {background:#f1f1f1; border-left:4px solid #b08d57;}
.accordion-header span {font-size:1.2rem; color:#666;}
.accordion-content {display:none; padding:15px; background:#fff;}

/* Issue Card */
.issue-card {
    border:1px solid #eee; 
    border-radius:6px; 
    padding:15px; 
    margin-bottom:15px; 
    background:#fafafa;
    transition: all 0.3s ease;
}
.issue-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}
.issue-card h3 {
    margin:0 0 10px; 
    font-size:1.1rem; 
    color:#6c3483;
    border-bottom: 1px solid #eee;
    padding-bottom: 8px;
}
.issue-meta {font-size:0.85rem; margin:5px 0; color:#444; line-height:1.4;}
.issue-meta strong {color:#6a1b9a;}
.download-btn {
    background:#6a1b9a; 
    color:#fff; 
    padding:8px 14px; 
    border:none; 
    border-radius:6px; 
    text-decoration:none; 
    font-size:0.85rem; 
    display:inline-block;
    margin-top: 10px;
    transition: all 0.3s ease;
}
.download-btn:hover {
    background:#4a126e;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(106, 27, 154, 0.3);
}

/* Special Issue Badge */
.special-badge {
    background: #ff9900;
    color: white;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    margin-left: 8px;
    vertical-align: middle;
}

/* Volume Header */
.volume-header {
    background: #e8f4f8;
    padding: 10px 15px;
    margin: 15px 0 10px 0;
    border-radius: 6px;
    border-left: 4px solid #2c7da0;
    font-weight: 600;
    color: #2c5c73;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}
.empty-state i {
    font-size: 3rem;
    color: #ccc;
    margin-bottom: 15px;
    display: block;
}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1>Journal Issues</h1>
</div>

<!-- Layout -->
<div class="layout">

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
        <h2>📚 Journal Issues Archive</h2>
        <p>Browse through our collection of published journal issues, organized by type and volume.</p>

        <?php if ($grouped): ?>
            <div class="accordion">
            <?php foreach ($grouped as $issue_type => $volumes): ?>
                <div class="accordion-item">
                    <div class="accordion-header">
                        <h3><?= htmlspecialchars($issue_type); ?></h3>
                        <span>➕</span>
                    </div>
                    <div class="accordion-content">
                        <?php foreach ($volumes as $volume => $issue_list): ?>
                            <div class="volume-header">
                                Volume <?= htmlspecialchars($volume); ?>
                            </div>
                            <?php foreach ($issue_list as $issue): ?>
                                <div class="issue-card">
                                    <h3>
                                        <?= htmlspecialchars($issue['title']); ?>
                                        <?php if ($issue['is_special']): ?>
                                            <span class="special-badge">Special Issue</span>
                                        <?php endif; ?>
                                    </h3>
                                    
                                    <?php if (!empty($issue['special_title']) && $issue['is_special']): ?>
                                        <div class="issue-meta">
                                            <strong>Special Issue:</strong> <?= htmlspecialchars($issue['special_title']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    
                                
                                    
                                    <?php if (!empty($issue['pdf_path'])): ?>
                                        <a class="download-btn" href="<?= htmlspecialchars("/cutmodisha/" . $issue['pdf_path']); ?>" target="_blank">
                                            📄 View/Download Issue
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i>📚</i>
                <h3>No issues available yet</h3>
                <p>Please check back later for published journal issues.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
// Accordion JS
document.querySelectorAll(".accordion-header").forEach(header => {
    header.addEventListener("click", () => {
        let content = header.nextElementSibling;
        let icon = header.querySelector("span");
        let isOpen = content.style.display === "block";
        
        document.querySelectorAll(".accordion-content").forEach(c => c.style.display = "none");
        document.querySelectorAll(".accordion-header span").forEach(s => s.textContent = "➕");
        document.querySelectorAll(".accordion-header").forEach(h => h.classList.remove("active"));
        
        if (!isOpen) {
            content.style.display = "block";
            icon.textContent = "➖";
            header.classList.add("active");
        }
    });
});

// Open first accordion by default
document.querySelector(".accordion-header")?.click();
</script>

<?php include_once("../../../includes/footer.php"); ?>