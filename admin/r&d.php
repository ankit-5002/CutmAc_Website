<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// R&D titles
$rd_titles = [
     1 => "Overview", 
     2 => "Ph.D Programme", 
     3 => "Ph.D Awarded Scholars", 
     4 => "Ph.D Guidelines", 
     5 => "Institute Ethics Committee", 
     6 => "Working Papers",

     
     7 => "Research",
     8 => "CUTM Research Centers",
     9 => "Research Policies & Guidelines",
     10 => "Support for research facilities",
     11 => "Research Labs and Equipment",
     12 => "Patents",


     13 => "Centurion Journal of Multidisciplinary Research",
     14 => "Editorial Board",
     15 => "General Guideline for Authors",
     16 => "Peer Review Process",
     17 => "Submissions",
     18 => "Issues"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - R&D Editor</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { background:#f0f2f5; }

/* Top Navigation Bar */
.navbar {
    background:#6a1b9a;
    color:#fff;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0.8rem 2rem;
    box-shadow:0 4px 10px rgba(0,0,0,0.1);
    position:sticky;
    top:0;
    z-index:1000;
}
.navbar h1 { font-size:1.6rem; font-weight:600; }
.navbar .nav-links { display:flex; gap:1rem; align-items:center; }
.navbar .nav-links a { color:#fff; text-decoration:none; padding:8px 15px; border-radius:6px; transition:0.3s; font-weight:500; }
.navbar .nav-links a:hover { background:#4a126e; }

/* Page Title */
.page-title { text-align:center; margin:2rem 0 1rem 0; color:#2c3e50; font-size:1.8rem; font-weight:600; }

/* Sections */
.section-title { text-align:center; margin:2rem 0 1rem 0; font-weight:600; color:#2c3e50; font-size:1.4rem; }
.sdgs-wrapper { max-width:1200px; margin:0 auto 2rem auto; display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.8rem; }

/* SDG Cards */
.sdg-card { background:white; border:2px solid #eee; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.08); 
    text-align:center; padding:2.2rem 1rem; cursor:pointer; transition:0.3s; position:relative; overflow:hidden; }
.sdg-card:hover { border-color:#8e4d8e; box-shadow:0 8px 28px rgba(156,48,197,0.25); transform:translateY(-5px) scale(1.05);}
.sdg-num { font-size:2rem; color:#8e4d8e; font-weight:700; }
.sdg-title { margin-top:0.9rem; font-size:1.14rem; color:#4d354d; font-weight:500; }
.sdg-card .icon { font-size:1.5rem; margin-top:1rem; }

/* Responsive */
@media (max-width:768px) { .sdgs-wrapper { grid-template-columns:repeat(auto-fit, minmax(160px,1fr)); } }
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <h1>Admin Dashboard</h1>
    <div class="nav-links">
        <a href="edit_sdgs.php">R&D Pages</a>
        <a href="#">R&D Pages</a>
        <a href="logout.php" style="background:#e74c3c;">Logout</a>
    </div>
</div>

<!-- Page Header -->
<div class="page-title">Manage Research and Development (R&D)</div>

<!-- R&D Pages Section -->
<div class="section-title" id="sdg-pages">Ph.D Programme</div>
<div class="sdgs-wrapper">
    <?php for ($i = 1; $i <= 6; $i++): ?>
        <div class="sdg-card" onclick="window.location.href='admin_rd_pages.php?no=<?php echo $i ?>'">
            <div class="sdg-num">R&D-<?php echo $i ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($rd_titles[$i]); ?></div>
            <div class="icon">✏️</div>
        </div>
    <?php endfor; ?>
</div>

<!-- R&D Pages Section -->
<div class="section-title" id="sdg-pages">Research</div>
<div class="sdgs-wrapper">
    <?php for ($i = 7; $i <= 12; $i++): ?>
        <div class="sdg-card" onclick="window.location.href='admin_rd_pages.php?no=<?php echo $i ?>'">
            <div class="sdg-num">R&D-<?php echo $i ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($rd_titles[$i]); ?></div>
            <div class="icon">✏️</div>
        </div>
    <?php endfor; ?>
</div>

<!-- R&D Pages Section -->
<div class="section-title" id="sdg-pages">Centurion Journal of Multidisciplinary Research</div>
<div class="sdgs-wrapper">
    <?php for ($i = 13; $i <= 18; $i++): ?>
        <div class="sdg-card" onclick="window.location.href='admin_rd_pages.php?no=<?php echo $i ?>'">
            <div class="sdg-num">R&D-<?php echo $i ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($rd_titles[$i]); ?></div>
            <div class="icon">✏️</div>
        </div>
    <?php endfor; ?>
</div>
</body>
</html>
