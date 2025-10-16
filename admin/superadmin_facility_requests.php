<?php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

/* -----------------------------
   FETCH FACILITY PROJECTS
------------------------------ */
$stmt = $conn->query("SELECT fp.*, u.username 
    FROM facilities_projects fp
    LEFT JOIN users u ON fp.created_by = u.id
    ORDER BY fp.created_at DESC");
$facilities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Facility section titles
$facility_titles = [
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

// Admin info
$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$role = htmlspecialchars($_SESSION['role']);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Facility Requests</title>
<style>
body { font-family:"Segoe UI", Arial, sans-serif; background:#f4f6f9; margin:0; padding-top:110px; }

/* Navbar */
.navbar {
    position:fixed; top:0; left:0; width:100%; background:#482264; 
    display:flex; justify-content:center; align-items:center;
    box-shadow:0 2px 8px rgba(0,0,0,0.2); z-index:1000; padding:12px 0;
}
.navbar a {
    color:#fff; text-decoration:none; font-weight:600; margin:0 15px; font-size:15px;
}
.navbar a:hover { text-decoration:underline; }

/* Header */
.header {
    position:fixed; top:50px; left:0; width:100%; 
    background:#6a1b9a; color:#fff; text-align:center; 
    padding:10px; font-size:18px; z-index:999;
}

h2 { text-align:center; color:#482264; margin-top:30px; }

/* Section cards */
.section-wrap { 
    max-width:1100px; margin:20px auto; display:grid; 
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:1.2rem; 
}
.section-card {
    background:#fff; border:2px solid #eee; border-radius:10px; 
    box-shadow:0 2px 8px rgba(0,0,0,0.08); text-align:center; 
    padding:1.5rem 1rem; transition:0.3s;
}
.section-card:hover { border-color:#6a1b9a; transform:translateY(-4px); box-shadow:0 6px 20px rgba(106,27,154,0.25);}
.section-title { font-size:1rem; color:#482264; font-weight:600; }

/* Table */
.table-wrap { max-width:1100px; margin:20px auto; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
table { width:100%; border-collapse:collapse; margin-top:15px; }
th, td { padding:12px; text-align:center; border-bottom:1px solid #e0dcec; vertical-align:middle; }
th { background:#6a1b9a; color:#fff; }
.status { padding:5px 10px; border-radius:6px; font-weight:600; display:inline-block; }
.status-pending { background:#fff3cd; color:#856404; }
.status-approved { background:#d4edda; color:#155724; }
.status-rejected { background:#f8d7da; color:#721c24; }
.action-btn { padding:6px 12px; border-radius:6px; text-decoration:none; font-size:0.85rem; font-weight:600; margin:0 3px; display:inline-block; }
.view-btn { background:#7e48be; color:#fff; }
.view-btn:hover { background:#5a3491; }
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <a href="superadmin_facility_requests.php">Facility Requests</a>
    <a href="superadmin_facility_view.php">Facility View</a>
    <a href="logout.php">Logout</a>
</div>

<!-- Header -->
<div class="header">
  🏫 University Admin Panel | Welcome, <?= $username; ?> (<?= $role; ?>)
</div>

<!-- Facility Sections -->
<h2>🏗 Facility Sections</h2>
<div class="section-wrap">
    <?php foreach ($facility_titles as $id => $title): ?>
        <div class="section-card">
            <div class="section-title"><?= htmlspecialchars($title); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Facility Requests -->
<h2>📋 Facility Project Requests</h2>
<div class="table-wrap">
<table>
  <tr>
    <th>ID</th>
    <th>Section</th>
    <th>Created By</th>
    <th>Created At</th>
    <th>Status</th>
    <th>Reviewed At</th>
    <th>Action</th>
  </tr>
  <?php if (empty($facilities)): ?>
    <tr><td colspan="7">No facility requests found.</td></tr>
  <?php else: ?>
    <?php foreach ($facilities as $f): ?>
    <tr>
        <td><?= intval($f['id']); ?></td>
        <td>
            <?= isset($facility_titles[$f['facility_no']]) 
                ? htmlspecialchars($facility_titles[$f['facility_no']]) 
                : "Unknown Section"; ?>
        </td>
        <td><?= htmlspecialchars($f['username'] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($f['created_at']); ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($f['status'])); ?>"><?= ucfirst(htmlspecialchars($f['status'])); ?></span></td>
        <td><?= htmlspecialchars($f['reviewed_at'] ?? '-'); ?></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_facility_review.php?id=<?= intval($f['id']); ?>">👁 View</a>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>

</body>
</html>
