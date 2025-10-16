<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Facilities titles
$facilities_titles = [
     1 => "Our Schools",
     2 => "Production Labs",
     3 => "Campus Facilities",
     4 => "Transportation Facilities",
     5 => "Residential Facilities",
     6 => "Sports Facilities",
     7 => "Good Health and Wellbeing",
     8 => "Culture Sports and Responsibility (CSaR)",
     9 => "Library Facilities"
     
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Facilities Editor</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { background:#f0f2f5; }

/* Top Navigation Bar */
.navbar {
    background:#2c3e50;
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
.navbar .nav-links a:hover { background:#1a252f; }

/* Page Title */
.page-title { text-align:center; margin:2rem 0 1rem 0; color:#2c3e50; font-size:1.8rem; font-weight:600; }

/* Sections */
.section-title { text-align:center; margin:2rem 0 1rem 0; font-weight:600; color:#2c3e50; font-size:1.4rem; }
.sdgs-wrapper { max-width:1200px; margin:0 auto 2rem auto; display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1.8rem; }

/* Facility Cards */
.sdg-card { background:white; border:2px solid #eee; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.08); 
    text-align:center; padding:2.2rem 1rem; cursor:pointer; transition:0.3s; position:relative; overflow:hidden; }
.sdg-card:hover { border-color:#34495e; box-shadow:0 8px 28px rgba(44,62,80,0.25); transform:translateY(-5px) scale(1.05);}
.sdg-num { font-size:1.2rem; color:#34495e; font-weight:700; }
.sdg-title { margin-top:0.9rem; font-size:1.1rem; color:#4d354d; font-weight:500; }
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
        <a href="edit_sdgs.php">SDG Pages</a>
        <a href="placement.php">Placement Pages</a>
        <a href="facilities.php" style="background:#16a085;">Facilities</a>
        <a href="logout.php" style="background:#e74c3c;">Logout</a>
    </div>
</div>

<!-- Page Header -->
<div class="page-title">Manage University Facilities</div>

<div class="sdgs-wrapper">
    <?php foreach ($facilities_titles as $i => $title): ?>
        <div class="sdg-card" onclick="window.location.href='edit_facility.php?no=<?php echo $i ?>'">
            <div class="sdg-num">Facility <?php echo $i; ?></div>
            <div class="sdg-title"><?php echo htmlspecialchars($title); ?></div>
            <div class="icon">🏫</div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
