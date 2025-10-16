


<?php
session_start();
require_once("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$isGroupAdmin = ($_SESSION['role'] === 'group_admin');

/* ✅ Fetch SDG Rejected Revisions */
$stmt = $conn->prepare("
    SELECT r.id, r.project_id, r.reject_reason, r.reviewed_at, p.project_title, p.sdg_number 
    FROM sdg_project_revisions r
    JOIN sdg_projects p ON r.project_id = p.id
    WHERE r.status='rejected'
    ORDER BY r.reviewed_at DESC
");
$stmt->execute();
$rejected_revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch R&D Rejected Revisions */
$stmt = $conn->prepare("
    SELECT r.id, r.rd_number, r.reject_reason, r.reviewed_at, u.username 
    FROM rd_page_revisions r
    LEFT JOIN users u ON r.reviewed_by = u.id
    WHERE r.status='rejected'
    ORDER BY r.reviewed_at DESC
");
$stmt->execute();
$rd_rejected_revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch Rejected Issues */
$stmt = $conn->prepare("
    SELECT i.id, i.title, i.reject_reason, i.created_at, u.username
    FROM issues i
    LEFT JOIN users u ON i.created_by = u.id
    WHERE i.status='rejected'
    ORDER BY i.created_at DESC
");
$stmt->execute();
$issues_rejected = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch Rejected Patents */
$stmt = $conn->prepare("
    SELECT p.id, p.title, p.reject_reason, p.created_at, u.username
    FROM patents p
    LEFT JOIN users u ON p.created_by = u.id
    WHERE p.status='rejected'
    ORDER BY p.created_at DESC
");
$stmt->execute();
$patents_rejected = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch Rejected Working Papers */
$stmt = $conn->prepare("
    SELECT w.id, w.title, w.reject_reason, w.reviewed_at, u.username
    FROM working_papers w
    LEFT JOIN users u ON w.reviewed_by = u.id
    WHERE w.status='rejected'
    ORDER BY w.reviewed_at DESC
");
$stmt->execute();
$working_rejected = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch Rejected Placement Projects */
$stmt = $conn->prepare("
    SELECT pl.id, pl.project_title, pl.reject_reason, pl.reviewed_at, u.username
    FROM placement_projects pl
    LEFT JOIN users u ON pl.reviewed_by = u.id
    WHERE pl.status='rejected'
    ORDER BY pl.reviewed_at DESC
");
$stmt->execute();
$placement_rejected = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Fetch Rejected Facilities Projects */
$stmt = $conn->prepare("
    SELECT f.id, f.project_title, f.reject_reason, f.reviewed_at, u.username
    FROM facilities_projects f
    LEFT JOIN users u ON f.reviewed_by = u.id
    WHERE f.status='rejected'
    ORDER BY f.reviewed_at DESC
");
$stmt->execute();
$facilities_rejected = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Counts */
$counts = [
    "SDG Revisions" => count($rejected_revisions),
    "R&D Revisions" => count($rd_rejected_revisions),
    "Issues" => count($issues_rejected),
    "Patents" => count($patents_rejected),
    "Working Papers" => count($working_rejected),
    "Placement Projects" => count($placement_rejected),
    "Facilities Projects" => count($facilities_rejected)
];

/* R&D Titles */
$rd_titles = [
    1 => "Overview", 
    2 => "Ph.D Programme", 
    3 => "Ph.D Awarded Scholars", 
    4 => "Ph.D Guidelines", 
    5 => "Institute Ethics Committee", 
    6 => "Working Papers"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>University Admin Panel</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --secondary-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    --danger-gradient: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
    --success-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    --dark-color: #2d3748;
    --light-color: #f8fafc;
    --gray-color: #718096;
    --danger-color: #e53e3e;
    --border-radius: 16px;
    --box-shadow: 0 15px 40px rgba(0, 0, 0, 0.08);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.6; 
    color: var(--dark-color);
    background: var(--primary-gradient);
    min-height: 100vh; 
    padding: 2rem;
}

.admin-container { 
    max-width: 1400px; 
    margin: 0 auto; 
    position: relative; 
}

/* Header Section */
.admin-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    padding: 3rem 2rem; 
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    text-align: center;
    margin-bottom: 3rem; 
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
}

.admin-header::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--secondary-gradient);
}

.admin-header h1 { 
    background: var(--primary-gradient);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 2.5rem; 
    margin-bottom: 1rem; 
    font-weight: 700; 
    letter-spacing: -0.5px;
}

.admin-header p { 
    color: var(--gray-color); 
    font-size: 1.1rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.admin-header p::before {
    content: "👋";
    font-size: 1.2rem;
}

/* Logout Button */
.logout-btn {
    position: absolute; 
    top: 2rem; 
    right: 2rem;
    background: var(--danger-gradient);
    color: white; 
    padding: 12px 24px;
    border: none; 
    border-radius: 50px; 
    cursor: pointer;
    font-weight: 600; 
    font-size: 0.9rem;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: 0 8px 25px rgba(238, 90, 82, 0.3);
    z-index: 10;
}

.logout-btn:hover { 
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(238, 90, 82, 0.4);
}

.logout-btn::before {
    content: "\f2f5";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
}

/* Rejected Summary Grid */
.rejected-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.summary-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(15px);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    text-align: center;
    box-shadow: var(--box-shadow);
    transition: var(--transition);
    cursor: pointer;
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
}

.summary-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--secondary-gradient);
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.summary-card:hover::before {
    transform: scaleX(1);
}

.summary-card:hover { 
    transform: translateY(-5px); 
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.12);
}

.summary-card h3 { 
    font-size: 1.2rem; 
    margin-bottom: 0.8rem; 
    color: var(--dark-color); 
    font-weight: 600;
}

.summary-count {
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--danger-color);
}

.summary-card.active {
    background: var(--primary-gradient);
    color: white;
}

.summary-card.active h3 {
    color: white;
}

.summary-card.active .summary-count {
    color: white;
}

/* Rejected Section */
.rejected-section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(15px);
    border-radius: var(--border-radius);
    padding: 2rem;
    margin-bottom: 3rem;
    box-shadow: var(--box-shadow);
    display: none;
}

.rejected-section.active {
    display: block;
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.rejected-section h2 { 
    color: var(--danger-color); 
    margin-bottom: 1.5rem; 
    font-size: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.rejected-section h2::before {
    content: "❌";
}

.rejected-item {
    background: #fff5f5;
    border: 1px solid #feb2b2;
    padding: 1.2rem;
    border-radius: 12px;
    margin-bottom: 1rem;
    transition: var(--transition);
}

.rejected-item:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}

.rejected-item strong { 
    color: #c53030; 
    font-size: 1.1rem;
    display: block;
    margin-bottom: 0.5rem;
}

.rejected-item small { 
    color: var(--gray-color); 
    font-size: 0.85rem; 
    display: block;
    margin-bottom: 0.5rem;
}

.view-btn {
    display: inline-block;
    margin-top: 0.5rem;
    padding: 6px 12px;
    background: var(--secondary-gradient);
    color: white;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.85rem;
    transition: var(--transition);
}

.view-btn:hover {
    box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
    transform: translateY(-2px);
}

/* Admin Options Grid */
.admin-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
    gap: 2rem;
}

.admin-option {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    padding: 2.5rem;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    text-align: center; 
    cursor: pointer; 
    transition: var(--transition);
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
}

.admin-option::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--secondary-gradient);
    transform: scaleX(0);
    transition: transform 0.4s ease;
}

.admin-option:hover::before {
    transform: scaleX(1);
}

.admin-option:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
}

/* Admin Icons */
.admin-icon { 
    font-size: 3rem; 
    margin-bottom: 1.5rem;
    display: inline-block;
    width: 80px;
    height: 80px;
    background: var(--primary-gradient);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    transition: var(--transition);
}

.admin-option:hover .admin-icon {
    transform: scale(1.1);
    box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
}

.admin-option h3 { 
    color: var(--dark-color); 
    margin-bottom: 1rem; 
    font-size: 1.3rem; 
    font-weight: 700;
    letter-spacing: -0.3px;
}

.admin-option p { 
    color: var(--gray-color); 
    font-size: 1rem; 
    line-height: 1.6;
    font-weight: 500;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .admin-options {
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    }
}

@media (max-width: 768px) {
    body {
        padding: 1rem;
    }
    
    .admin-header {
        padding: 2rem 1.5rem;
        margin-bottom: 2rem;
    }
    
    .admin-header h1 {
        font-size: 2rem;
    }
    
    .logout-btn {
        position: static;
        margin: 1rem auto 0;
        display: flex;
        width: fit-content;
    }
    
    .admin-options {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .admin-option {
        padding: 2rem 1.5rem;
    }
    
    .rejected-summary {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
}

@media (max-width: 480px) {
    .admin-header h1 {
        font-size: 1.8rem;
    }
    
    .admin-header p {
        font-size: 1rem;
    }
    
    .admin-option {
        padding: 2rem 1rem;
    }
    
    .rejected-summary {
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .summary-card {
        padding: 1rem;
    }
    
    .summary-count {
        font-size: 1.8rem;
    }
}

/* Loading Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.admin-option {
    animation: fadeInUp 0.6s ease-out;
}

.admin-option:nth-child(2) { animation-delay: 0.1s; }
.admin-option:nth-child(3) { animation-delay: 0.2s; }
.admin-option:nth-child(4) { animation-delay: 0.3s; }
.admin-option:nth-child(5) { animation-delay: 0.4s; }
.admin-option:nth-child(6) { animation-delay: 0.5s; }
.admin-option:nth-child(7) { animation-delay: 0.6s; }
.admin-option:nth-child(8) { animation-delay: 0.7s; }

/* Focus States for Accessibility */
.admin-option:focus,
.logout-btn:focus,
.summary-card:focus {
    outline: 2px solid #4299e1;
    outline-offset: 2px;
}

/* Empty state styling */
.rejected-section:empty::after {
    content: "No rejected items found";
    display: block;
    text-align: center;
    padding: 2rem;
    color: var(--gray-color);
    font-style: italic;
}
</style>
</head>
<body>
<div class="admin-container">
    <div class="admin-header">
        <button class="logout-btn" onclick="logout()">Logout</button>
        <h1>University Admin Panel</h1>
        <p>Welcome, <?= htmlspecialchars($_SESSION['username']) ?> (<?= $_SESSION['role'] ?>)</p>
    </div>

    <!-- ✅ Rejected Summary Grid -->
    <div class="rejected-summary">
        <?php foreach ($counts as $section => $num): ?>
            <div class="summary-card" onclick="showSection('<?= $section ?>')">
                <h3><?= htmlspecialchars($section) ?></h3>
                <div class="summary-count"><?= $num ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ✅ Rejected Sections -->
    <div id="SDG Revisions" class="rejected-section">
        <h2>Recently Rejected SDG Revisions</h2>
        <?php foreach ($rejected_revisions as $rej): ?>
            <div class="rejected-item">
                <strong>SDG-<?= htmlspecialchars($rej['sdg_number']); ?>: <?= htmlspecialchars($rej['project_title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Reviewed at: <?= htmlspecialchars($rej['reviewed_at']); ?></small>
                <a href="../public/project/view_reject_project.php?id=<?= $rej['id'] ?>" class="view-btn">👁 View Details</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="R&D Revisions" class="rejected-section">
        <h2>Recently Rejected R&D Revisions</h2>
        <?php foreach ($rd_rejected_revisions as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rd_titles[$rej['rd_number']] ?? "Unknown Section"); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Reviewed by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | Reviewed at: <?= htmlspecialchars($rej['reviewed_at']); ?></small>
                <a href="superadmin_rd_reviews.php?rev_id=<?= $rej['id'] ?>" class="view-btn">👁 View Details</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="Issues" class="rejected-section">
        <h2>Recently Rejected Issues</h2>
        <?php foreach ($issues_rejected as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rej['title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Rejected by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | At: <?= htmlspecialchars($rej['created_at']); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="Patents" class="rejected-section">
        <h2>Recently Rejected Patents</h2>
        <?php foreach ($patents_rejected as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rej['title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Rejected by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | At: <?= htmlspecialchars($rej['created_at']); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="Working Papers" class="rejected-section">
        <h2>Recently Rejected Working Papers</h2>
        <?php foreach ($working_rejected as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rej['title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Reviewed by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | At: <?= htmlspecialchars($rej['reviewed_at']); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="Placement Projects" class="rejected-section">
        <h2>Recently Rejected Placement Projects</h2>
        <?php foreach ($placement_rejected as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rej['project_title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Reviewed by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | At: <?= htmlspecialchars($rej['reviewed_at']); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ✅ Admin Options -->
    <div class="admin-options">
        <div class="admin-option" onclick="goToPage('Social Media Post.html')">
            <div class="admin-icon">📱</div>
            <h3>Social Media Post</h3>
            <p>Create and manage social media content for university platforms.</p>
        </div>
        <div class="admin-option" onclick="goToPage('Post New Announcement.html')">
            <div class="admin-icon">📋</div>
            <h3>Post New Announcement</h3>
            <p>View and manage all published announcements.</p>
        </div>
        <div class="admin-option" onclick="goToPage('Latest Announcement.html')">
            <div class="admin-icon">📢</div>
            <h3>Latest Announcement</h3>
            <p>Create new announcements for students and faculty.</p>
        </div>
        <div class="admin-option" onclick="goToPage('http://localhost/event_caption_generator/view_events.php')">
            <div class="admin-icon">📅</div>
            <h3>Approve Events</h3>
            <p>Approve events for the university website.</p>
        </div>
        <div class="admin-option" onclick="goToPage('http://localhost/event_caption_generator/approved_events.php')">
            <div class="admin-icon">🗓</div>
            <h3>All Events</h3>
            <p>Manage all university events.</p>
        </div>
        <div class="admin-option" onclick="goToPage('placement.html')">
            <div class="admin-icon">🎓</div>
            <h3>Placement Records</h3>
            <p>Manage placements and generate reports.</p>
        </div>
        <div class="admin-option" onclick="goToPage('edit_sdgs.php')">
            <div class="admin-icon">🌱</div>
            <h3>Edit SDGs</h3>
            <p>Edit and update SDG content.</p>
        </div>
        <div class="admin-option" onclick="goToPage('r&d.php')">
            <div class="admin-icon">🔬</div>
            <h3>R&D</h3>
            <p>Edit and update R&D projects.</p>
        </div>
       <div id="Facilities Projects" class="rejected-section">
        <h2>Recently Rejected Facilities Projects</h2>
        <?php foreach ($facilities_rejected as $rej): ?>
            <div class="rejected-item">
                <strong><?= htmlspecialchars($rej['project_title']); ?></strong>
                <small>Reason: <?= htmlspecialchars($rej['reject_reason']); ?></small>
                <small>Reviewed by: <?= htmlspecialchars($rej['username'] ?? "System"); ?> | At: <?= htmlspecialchars($rej['reviewed_at']); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ✅ Admin Options -->
    <div class="admin-options">
        <div class="admin-option" onclick="goToPage('placement.php')">
            <div class="admin-icon">🎓</div>
            <h3>Placement</h3>
            <p>Edit and update placement projects.</p>
        </div>
    </div>
    <div class="admin-option" onclick="goToPage('facilities.php')">
            <div class="admin-icon">🏫</div>
            <h3>Facilities</h3>
            <p>Edit and update facilities projects.</p>
        </div>
</div>

<script>
function logout() { 
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = 'logout.php'; 
    }
}
function goToPage(url) { window.location.href = url; }
function showSection(section) {
    document.querySelectorAll('.rejected-section').forEach(sec => sec.classList.remove('active'));
    document.querySelectorAll('.summary-card').forEach(card => card.classList.remove('active'));
    const sectionElement = document.getElementById(section);
    if (sectionElement) sectionElement.classList.add('active');
    document.querySelectorAll('.summary-card').forEach(card => {
        if (card.querySelector("h3").innerText.trim() === section) {
            card.classList.add('active');
        }
    });
    document.getElementById(section)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
// ✅ Default: show SDG
document.addEventListener('DOMContentLoaded', function() { showSection("SDG Revisions"); });
</script>
</body>
</html>