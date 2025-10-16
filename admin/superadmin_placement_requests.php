<?php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

/* -----------------------------
   FETCH PLACEMENT PROJECTS
--------------------------------*/
$stmt = $conn->query("SELECT pp.*, u.username 
    FROM placement_projects pp
    LEFT JOIN users u ON pp.created_by = u.id
    ORDER BY pp.created_at DESC");
$placements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Placement section titles
$rd_titles = [
     1 => "Our Placement",
     2 => "Training",
     3 => "Student Verification",
     4 => "Job Readiness Training",
     5 => "Testimonials"
];

// Admin info
$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$role = htmlspecialchars($_SESSION['role']);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Placement Requests</title>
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
    <a href="superadmin_placement_requests.php">Placement Requests</a>
    <a href="superadmin_placement_view.php">Placement View</a>
    <a href="logout.php">Logout</a>
</div>

<!-- Header -->
<div class="header">
  🎓 University Admin Panel | Welcome, <?= $username; ?> (<?= $role; ?>)
</div>

<!-- Placement Sections -->
<h2>📂 Placement Sections</h2>
<div class="section-wrap">
    <?php foreach ($rd_titles as $id => $title): ?>
        <div class="section-card">
            <div class="section-title"><?= htmlspecialchars($title); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Placement Requests -->
<h2>📋 Placement Project Requests</h2>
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
  <?php if (empty($placements)): ?>
    <tr><td colspan="7">No placement requests found.</td></tr>
  <?php else: ?>
    <?php foreach ($placements as $p): ?>
    <tr>
        <td><?= intval($p['id']); ?></td>
        <td>
            <?= isset($rd_titles[$p['placement_no']]) 
                ? htmlspecialchars($rd_titles[$p['placement_no']]) 
                : "Unknown Section"; ?>
        </td>
        <td><?= htmlspecialchars($p['username'] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($p['created_at']); ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($p['status'])); ?>"><?= ucfirst(htmlspecialchars($p['status'])); ?></span></td>
        <td><?= htmlspecialchars($p['reviewed_at'] ?? '-'); ?></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_placement_review.php?id=<?= intval($p['id']); ?>">👁 View</a>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>

</body>
</html>
