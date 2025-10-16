<?php
// working_papers.php (Public View with Accordion by Department)
session_start();
require_once("../../../config/db.php");

// Fetch all approved working papers grouped by department
$stmt = $conn->prepare("
    SELECT w.id, w.department, w.title, w.authors, w.pdf_path, w.status, w.created_at
    FROM working_papers w
    WHERE w.status = 'approved'
    ORDER BY w.department ASC, w.created_at DESC
");
$stmt->execute();
$papers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by department
$grouped = [];
foreach ($papers as $p) {
    $grouped[$p['department']][] = $p;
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
.sidebar ul li {padding:8px; border-bottom:1px solid #eee; cursor:pointer;}
.sidebar ul li:hover {background:#b08d57; color:#fff;}
.sidebar .stat {background:#ff6600; color:#fff; padding:12px; font-weight:600; border-radius:6px; margin-bottom:10px; text-align:center; font-size:1rem;}

/* Main */
.main {flex:1; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1);}
.main h2 {margin-top:20px; font-size:1.4rem; color:#b08d57;}
.paper-card {border:1px solid #ddd; border-radius:8px; padding:15px; margin:10px 0; background:#fafafa; box-shadow:0 1px 4px rgba(0,0,0,0.1);}
.paper-card h3 {margin:0 0 10px; font-size:1.1rem; color:#6c3483;}
.download-btn {background:#6a1b9a; color:#fff; padding:6px 12px; border:none; border-radius:6px; text-decoration:none; font-size:0.85rem;}
.download-btn:hover {background:#4a126e;}

/* Accordion */
.accordion {margin-top:15px;}
.accordion-item {border:1px solid #ddd; border-radius:6px; margin-bottom:8px; overflow:hidden;}
.accordion-header {background:#eee; padding:12px; cursor:pointer; font-weight:600; font-size:1rem; color:#6a1b9a;}
.accordion-header:hover {background:#d9c2ec;}
.accordion-content {display:none; padding:12px; background:#fff;}
</style>

<!-- Golden Header -->
<div class="page-header">
    <h1>Working Papers</h1>
</div>

<!-- Layout -->
<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
         <div class="box">
            <h3>Overview</h3>
            <ul class="sidebar-nav">
                <li><a href="/cutmodish/public/Overview/">Overview</a></li>
                <li><a href="/cutmodish/public/Overview/ph-d-programme/">Ph.D Programme</a></li>
                <li><a href="/cutmodish/public/Overview/ph-d-awarded-scholars/">Ph.D Awarded Scholars</a></li>
                <li><a href="/cutmodish/public/Overview/ph-d-guidelines/">Ph.D Guidelines</a></li>
                <li><a href="/cutmodish/public/Overview/institute-ethics-committee/">Institute Ethics Committee</a></li>
                <li><a href="/cutmodish/public/Overview/working-papers/">Working Papers</a></li>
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
    </aside>

    <!-- Main -->
    <main class="main">
        <h2>📑 Department-wise Working Papers</h2>

        <?php if ($grouped): ?>
            <div class="accordion">
            <?php foreach ($grouped as $dept => $list): ?>
                <div class="accordion-item">
                    <div class="accordion-header"><?= htmlspecialchars($dept); ?> ➕</div>
                    <div class="accordion-content">
                        <?php foreach ($list as $paper): ?>
                            <div class="paper-card">
                                <!-- <h3><?= htmlspecialchars($paper['title']); ?></h3>
                                <p><b>Authors:</b> <?= htmlspecialchars($paper['authors']); ?></p>
                                <p><b>Published:</b> <?= date("F j, Y", strtotime($paper['created_at'])); ?></p> -->
                                <a class="download-btn" href="<?= htmlspecialchars("/cutmodish/" . $paper['pdf_path']); ?>" target="_blank">⬇️ Download PDF</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No working papers available yet. Please check back later.</p>
        <?php endif; ?>
    </main>
</div>

<script>
// Accordion JS
document.querySelectorAll(".accordion-header").forEach(header => {
    header.addEventListener("click", () => {
        let content = header.nextElementSibling;
        let isOpen = content.style.display === "block";
        document.querySelectorAll(".accordion-content").forEach(c => c.style.display = "none");
        document.querySelectorAll(".accordion-header").forEach(h => h.innerHTML = h.innerHTML.replace("➖","➕"));
        if (!isOpen) {
            content.style.display = "block";
            header.innerHTML = header.innerHTML.replace("➕","➖");
        }
    });
});
</script>

<?php include_once("../../../includes/footer.php"); ?>
