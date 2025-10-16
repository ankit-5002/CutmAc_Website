<?php
// patents.php (Public View with Accordion by Year)
session_start();
require_once("../../../config/db.php");

// Fetch all approved patents grouped by year
$stmt = $conn->prepare("
    SELECT p.id, p.patent_type, p.title, p.inventors, YEAR(p.filing_date) AS year, 
           p.pdf_path, p.status, p.created_at
    FROM patents p
    WHERE p.status = 'approved'
    ORDER BY year DESC, p.created_at DESC
");
$stmt->execute();
$patents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by year
$grouped = [];
foreach ($patents as $pt) {
    $grouped[$pt['year']][] = $pt;
}
?>

<?php include_once("../../../includes/header.php"); ?>

<style>
body {margin:0; font-family: Arial, sans-serif; background:#fff; color:#333;}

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

/* Patent Card */
.patent-card {border:1px solid #eee; border-radius:6px; padding:12px; margin-bottom:12px; background:#fafafa;}
.patent-card h3 {margin:0 0 8px; font-size:1rem; color:#6c3483;}
.patent-meta {font-size:0.85rem; margin:3px 0; color:#444;}
.download-btn {
    background:#6a1b9a; 
    color:#fff; 
    padding:8px 14px; 
    border:none; 
    border-radius:6px; 
    text-decoration:none; 
    font-size:0.85rem; 
    display:inline-block;
}
.download-btn:hover {background:#4a126e;}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1>Patents</h1>
</div>

<!-- Layout -->
<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
         <div class="box">
            <h3>Overview</h3>
            <ul class="sidebar-nav">
                <li><a href="/cutmodisha/public/Overview/research/">CUTM Research Centers</a></li>
                <li><a href="/cutmodisha/public/Overview/research-policies/">Research Policies & Guidelines</a></li>
                <li><a href="/cutmodisha/public/Overview/support-research-facilities/">Support for research facilities</a></li>
                <li><a href="/cutmodisha/public/Overview/research-labs-equipment/">Research Labs and Equipment</a></li>
                <li><a href="/cutmodisha/public/Overview/patents/">Patents</a></li>
            </ul>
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
        <h2>📜 Year-wise Approved Patents</h2>

        <?php if ($grouped): ?>
            <div class="accordion">
            <?php foreach ($grouped as $year => $list): ?>
                <div class="accordion-item">
                    <div class="accordion-header">
                         <h3><?= htmlspecialchars($pt['patent_type']); ?></h3>
                        <span>➕</span>
                    </div>
                    <div class="accordion-content">
                        <?php foreach ($list as $pt): ?>
                            <div class="patent-card">
                               <?php if (!empty($pt['pdf_path'])): ?>
                                    <a class="download-btn" href="<?= htmlspecialchars("/cutmodisha/" . $pt['pdf_path']); ?>" target="_blank">⬇️ View/Download PDF</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No patents available yet. Please check back later.</p>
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
</script>

<?php include_once("../../../includes/footer.php"); ?>
