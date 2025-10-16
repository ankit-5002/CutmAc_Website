<?php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

$rev_id = intval($_GET['rev_id'] ?? 0);
if ($rev_id <= 0) die("Invalid Revision ID");

$success_msg = "";

// --- Handle Approve ---
if (isset($_GET['action']) && $_GET['action'] === 'approve') {
    $stmt = $conn->prepare("SELECT * FROM sdg_project_revisions WHERE id=?");
    $stmt->execute([$rev_id]);
    $revision = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($revision && $revision['status'] === 'pending') {
        $project_id = $revision['project_id'];

        $stmt = $conn->prepare("UPDATE sdg_projects SET details=?, status='approved' WHERE id=?");
        $stmt->execute([$revision['revision_data'], $project_id]);

        $stmt = $conn->prepare("UPDATE sdg_project_revisions 
            SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=?");
        $stmt->execute([$_SESSION['user_id'], $rev_id]);

        $success_msg = "✅ Revision Approved Successfully.";
    }
}

// --- Handle Reject with Reason ---
if (isset($_POST['reject_reason'])) {
    $reason = trim($_POST['reject_reason']);

    $stmt = $conn->prepare("SELECT * FROM sdg_project_revisions WHERE id=?");
    $stmt->execute([$rev_id]);
    $revision = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($revision && $revision['status'] === 'pending') {
        $stmt = $conn->prepare("UPDATE sdg_project_revisions 
            SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?");
        $stmt->execute([$reason, $_SESSION['user_id'], $rev_id]);

        $success_msg = "❌ Revision Rejected Successfully. Reason saved.";
    }
}

// --- Fetch Revision + Project (latest) ---
$stmt = $conn->prepare("
    SELECT r.*, p.sdg_number, p.project_title, p.project_image
    FROM sdg_project_revisions r
    JOIN sdg_projects p ON r.project_id = p.id
    WHERE r.id=?
");
$stmt->execute([$rev_id]);
$rev = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rev) die("Revision not found.");
$data = json_decode($rev['revision_data'], true);

// --- Banner image ---
$main_img = (!empty($rev['project_image']) && file_exists("../public/images/" . $rev['project_image']))
              ? "/cutmodisha/public/images/" . $rev['project_image']
              : "/cutmodisha/public/images/default-banner.png";

// --- Sidebar static data ---
$sidebar_links = [
    "Leadership & Administration",
    "Vision & Mission",
    "Centurion at Glimpses",
    "Education Model Learning",
    "Centers of Excellence",
    "Partners",
    "Rules and Policies",
    "Statutory Body",
    "Financial Statement",
    "Ordinances",
    "CUTM Grievance Service"
];

$glimpses = [
    "6 Campuses in Odisha",
    "100 Skill Courses across 12 sectors",
    "40 Outreach Centers in Remote Areas",
    "52 Industry Sponsored Labs",
    "2,000 Teaching & Non Teaching Staff",
    "9 Focused SDG",
    "50+ Patents",
    "20,000+ Students"
];
$glimpses_img = "/cutmodisha/public/images/glimpses-group.png";
?>
<?php include_once("../includes/header.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Revision – <?= htmlspecialchars($rev['project_title']); ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
/* (keeping your existing CSS unchanged except adding modal styles) */
.modal {
    display:none; 
    position:fixed; 
    top:0; left:0; 
    width:100%; height:100%; 
    background:rgba(0,0,0,0.6); 
    justify-content:center; 
    align-items:center;
    z-index:1000;
}
.modal-content {
    background:#fff;
    padding:2rem;
    border-radius:12px;
    max-width:500px;
    width:90%;
    text-align:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.3);
}
.modal textarea {
    width:100%;
    height:120px;
    padding:0.8rem;
    border:1px solid #ddd;
    border-radius:8px;
    resize:none;
    margin-bottom:1rem;
    font-size:1rem;
}
.modal button {
    padding:10px 20px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-weight:600;
}
.modal .btn-cancel { background:#ccc; margin-right:10px; }
.modal .btn-submit { background:#e74c3c; color:#fff; }

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body { 
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    line-height: 1.6;
}

/* Banner */
.project-banner-wrap {
    width: 100%;
    height: 350px;
    background: url("<?= htmlspecialchars($main_img) ?>") center/cover no-repeat;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 3rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.project-banner-title {
    position: relative;
    color: #fff;
    font-size: 2.5rem;
    font-weight: 700;
    z-index: 2;
    text-align: center;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
    max-width: 90%;
    line-height: 1.2;
}

/* Layout */
.project-main-wrap {
    display: flex;
    gap: 2rem;
    max-width: 1400px;
    margin: 0 auto 3rem;
    padding: 0 2rem;
}

/* Sidebar */
.project-sidebar {
    flex: 0 0 320px;
}

.project-left-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    margin-bottom: 1.5rem;
    padding: 1.5rem;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}
.project-left-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}
.project-left-card h3 {
    font-size: 1.2rem;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid rgba(102, 126, 234, 0.2);
    font-weight: 700;
}
.project-left-card ul { list-style: none; }
.project-left-card ul li {
    padding: 0.6rem 0 0.6rem 1rem;
    font-size: 0.9rem;
    color: #4a5568;
    border-bottom: 1px solid rgba(226, 232, 240, 0.5);
    transition: all 0.2s ease;
    cursor: pointer;
    position: relative;
}
.project-left-card ul li:before {
    content: "▶";
    position: absolute;
    left: 0;
    color: #667eea;
    font-size: 0.7rem;
    transition: all 0.2s ease;
}
.project-left-card ul li:hover {
    color: #667eea;
    padding-left: 1.2rem;
}
.project-left-card ul li:hover:before { transform: translateX(2px); }
.project-left-card ul li:last-child { border-bottom: none; }
.glimpses-img {
    max-width: 100%;
    border-radius: 12px;
    margin-top: 1rem;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}
.glimpses-img:hover { transform: scale(1.02); }

/* Main Content */
.project-content {
    flex: 1;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    padding: 2.5rem;
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Success Message */
.success-banner {
    background: linear-gradient(135deg, rgba(223, 249, 251, 0.9), rgba(12, 84, 96, 0.1));
    color: #0c5460;
    padding: 1.2rem;
    margin-bottom: 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    text-align: center;
    border: 1px solid rgba(12, 84, 96, 0.2);
    box-shadow: 0 4px 15px rgba(12, 84, 96, 0.1);
}

/* Blocks */
.block-title {
    font-size: 1.4rem;
    margin: 1.5rem 0 1rem;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 700;
    line-height: 1.3;
}
.block-details {
    margin-bottom: 1.5rem;
    font-size: 1rem;
    line-height: 1.7;
    color: #4a5568;
    text-align: justify;
}
.block-img { margin: 1.5rem 0; text-align: center; }
.block-img img {
    max-width: 100%;
    border-radius: 12px;
    border: 1px solid rgba(226, 232, 240, 0.5);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}
.block-img img:hover { transform: scale(1.02); }

/* PDF section */
.pdf-section h2 {
    font-size: 1.3rem; margin:1.5rem 0; color:#333;
    border-bottom:2px solid #eee; padding-bottom:0.5rem;
}
.pdf-card {
    margin-bottom:1.5rem; padding:1rem;
    background:#fff; border:1px solid #eee;
    border-radius:8px; text-align:center;
}
.pdf-card embed { width:100%; height:400px; margin-bottom:0.8rem; }
.pdf-card a {
    display:inline-block; padding:0.6rem 1.2rem;
    background:#667eea; color:#fff; border-radius:6px;
    text-decoration:none; font-weight:600;
}
.pdf-card a:hover { background:#5563d6; }

/* Buttons */
.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 50px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-right: 1rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 0.95rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}
.btn-approve {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: #fff;
}
.btn-approve:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.3);
}
.btn-reject {
    background: linear-gradient(135deg, #c0392b, #e74c3c);
    color: #fff;
}
.btn-reject:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(192, 57, 43, 0.3);
}

/* Responsive */
@media (max-width: 992px) {
    .project-main-wrap { flex-direction: column; gap: 1.5rem; }
    .project-sidebar {
        flex: 1 1 100%;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
    }
}
@media (max-width: 768px) {
    .project-banner-title { font-size: 2rem; padding: 0 1rem; }
    .project-main-wrap { padding: 0 1rem; }
    .project-content { padding: 1.5rem; }
    .btn { width: 100%; justify-content: center; margin-bottom: 0.5rem; }
}
</style>
</head>
<body>

<!-- Banner -->
<div class="project-banner-wrap">
  <div class="project-banner-title">
    SDG-<?= htmlspecialchars($rev['sdg_number']); ?>: <?= htmlspecialchars($rev['project_title']); ?>
  </div>
</div>

<div class="project-main-wrap">
  <!-- Sidebar -->
  <aside class="project-sidebar">
    <div class="project-left-card">
      <h3>About Centurion</h3>
      <ul>
        <?php foreach ($sidebar_links as $link): ?>
          <li><?= htmlspecialchars($link) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="project-left-card">
      <h3>Centurion Glimpses</h3>
      <ul>
        <?php foreach ($glimpses as $g): ?>
          <li><?= htmlspecialchars($g) ?></li>
        <?php endforeach; ?>
      </ul>
      <img class="glimpses-img" src="<?= htmlspecialchars($glimpses_img) ?>" alt="Centurion Glimpses">
    </div>
  </aside>

  <!-- Main Content -->
  <div class="project-content">
    <!-- Success Message -->
    <?php if ($success_msg): ?>
      <div class="success-banner"><?= $success_msg ?></div>
    <?php endif; ?>

    <!-- Approve/Reject Buttons -->
    <?php if ($rev['status'] === 'pending'): ?>
      <a href="?rev_id=<?= $rev_id ?>&action=approve" class="btn btn-approve"><i class="fa fa-check"></i> Approve</a>
      <button onclick="openRejectModal()" class="btn btn-reject"><i class="fa fa-times"></i> Reject</button>
    <?php else: ?>
      <p><strong>Status:</strong> <?= ucfirst($rev['status']) ?></p>
      <?php if ($rev['status'] === 'rejected' && !empty($rev['reject_reason'])): ?>
        <p><strong>Reason:</strong> <?= htmlspecialchars($rev['reject_reason']) ?></p>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Revision Blocks -->
    <?php 
      $pdf_blocks = [];
      if ($data): 
        foreach($data as $block): 
            if ($block['type'] === 'title'): ?>
              <div class="block-title"><?= htmlspecialchars($block['text']); ?></div>
            <?php elseif ($block['type'] === 'details'): ?>
              <div class="block-details"><?= $block['text']; ?></div>
            <?php elseif ($block['type'] === 'image' && !empty($block['name'])):
                $img_path = "../public/images/" . $block['name'];
                if (file_exists($img_path)): ?>
                  <div class="block-img">
                    <img src="<?= "/cutmodisha/public/images/" . htmlspecialchars($block['name']); ?>" alt="Project Image">
                  </div>
                <?php endif; ?>
            <?php elseif ($block['type'] === 'pdf' && !empty($block['name'])):
                $pdf_blocks[] = $block;
            endif;
        endforeach; 
      endif; 
    ?>

    <?php if (!empty($pdf_blocks)): ?>
      <div class="pdf-section">
        <h2>📄 Project Documents</h2>
        <?php foreach($pdf_blocks as $pdf):
            $pdf_path = "../public/files/" . $pdf['name'];
            if (file_exists($pdf_path)): ?>
              <div class="pdf-card">
                <strong><?= htmlspecialchars($pdf['name']); ?></strong>
                <embed src="<?= "/cutmodisha/public/files/" . htmlspecialchars($pdf['name']); ?>" type="application/pdf">
                <a href="<?= "/cutmodisha/public/files/" . htmlspecialchars($pdf['name']); ?>" target="_blank">Open Full PDF</a>
              </div>
            <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal" id="rejectModal">
  <div class="modal-content">
    <h3>Reject Revision</h3>
    <form method="POST">
      <textarea name="reject_reason" placeholder="Enter reason for rejection..." required></textarea>
      <div>
        <button type="button" class="btn-cancel" onclick="closeRejectModal()">Cancel</button>
        <button type="submit" class="btn-submit">Reject</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(){
    document.getElementById("rejectModal").style.display="flex";
}
function closeRejectModal(){
    document.getElementById("rejectModal").style.display="none";
}
</script>

</body>
</html>

<?php include_once("../includes/footer.php"); ?>
