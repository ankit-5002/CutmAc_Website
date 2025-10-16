<?php
// sdg_request_view.php
require_once("../config/db.php");

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM sdg_requests WHERE id=?");
$stmt->execute([$id]);
$req = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$req) { die("Request not found."); }

$success_msg = "";

// ---- Approve ----
if (isset($_POST['approve'])) {
    // check if page already exists
    $exists = $conn->prepare("SELECT id FROM sdg_pages WHERE sdg_number=?");
    $exists->execute([$req['sdg_number']]);
    if ($exists->fetchColumn()) {
        $q = "UPDATE sdg_pages SET title=?, banner_image=?, main_content=?, status='approved' WHERE sdg_number=?";
        $conn->prepare($q)->execute([$req['title'], $req['banner_image'], $req['main_content'], $req['sdg_number']]);
    } else {
        $q = "INSERT INTO sdg_pages (sdg_number, title, banner_image, main_content, status) VALUES (?,?,?,?,?)";
        $conn->prepare($q)->execute([$req['sdg_number'], $req['title'], $req['banner_image'], $req['main_content'], 'approved']);
    }

    // update request status
    $conn->prepare("UPDATE sdg_requests SET status='approved' WHERE id=?")->execute([$id]);
    $req['status'] = 'approved'; // Update local data for display
    $success_msg = "✅ Request approved successfully!";
}

// ---- Reject ----
if (isset($_POST['reject'])) {
    $conn->prepare("UPDATE sdg_requests SET status='rejected' WHERE id=?")->execute([$id]);
    $req['status'] = 'rejected';
    $success_msg = "❌ Request rejected successfully!";
}

// ---- Sidebar static data ----
$happenings = [
    "News", "Goal Setting", "Image Gallery", "Video Gallery", "Events Calendar",
    "Newsletter", "Leaflet", "Media Book", "Our Latest News"
];
$glimpses = [
    "8 Campuses in Odisha", "100 Skill Courses/Centers of Excellence",
    "20 Outreach Centers in Rural Area", "27 Industry Sponsored Labs",
    "2,000 Teaching & Non Teaching Staff", "8 Focused SDG", "20+ Patents", "20,000+ Students"
];
$glimpses_img = "/cutmodisha/public/images/glimpses-group.png";
$flow_colors = ["#b8698d", "#d36a67", "#c6b171", "#e88451", "#8db368"];

$banner_path = "/cutmodisha/public/images/" . ($req['banner_image'] ?: "default-banner.png");
?>
<?php include_once("../includes/header.php"); ?>
<style>
* { box-sizing: border-box; }
body { 
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    margin: 0;
    padding: 0;
}

.sdg-main-wrap { 
    max-width: 1320px; 
    margin: 30px auto 40px; 
    padding: 0 20px;
}

.sdg-banner-block { 
    border-radius: 20px 20px 0 0; 
    overflow: hidden; 
    position: relative; 
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}

.sdg-banner-img { 
    width: 100%; 
    height: 220px; 
    object-fit: cover; 
    filter: brightness(0.75) saturate(1.1);
    transition: transform 0.3s ease;
}

.sdg-banner-img:hover {
    transform: scale(1.02);
}

.sdg-banner-title { 
    position: absolute; 
    left: 0; 
    right: 0; 
    top: 50%; 
    transform: translateY(-50%);
    color: #fff; 
    font-size: 2.8rem; 
    font-weight: 700; 
    text-align: center; 
    text-shadow: 0 4px 20px rgba(0,0,0,0.7);
    letter-spacing: -0.5px;
    padding: 0 20px;
}

.sdg-flow-strip { 
    display: flex; 
    width: 100%; 
    height: 8px; 
}

.sdg-flow-color { 
    flex: 1; 
    transition: all 0.3s ease;
}

.sdg-flow-color:hover {
    transform: scaleY(1.5);
}

.sdg-box-main { 
    display: flex; 
    background: #fff; 
    border-radius: 0 0 20px 20px; 
    box-shadow: 0 15px 50px rgba(0,0,0,0.08);
    overflow: hidden;
    position: relative;
}

.sdg-box-main::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(0,0,0,0.1), transparent);
}

.sdg-sidebar { 
    flex: 0 0 320px; 
    max-width: 320px; 
    background: linear-gradient(180deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 35px 25px;
    border-right: 1px solid #e9ecef;
}

.sdg-left-card { 
    background: #fff;
    border-radius: 16px; 
    margin-bottom: 25px; 
    padding: 25px 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.06);
    border: 1px solid rgba(116, 72, 166, 0.1);
    transition: all 0.3s ease;
}

.sdg-left-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.happs-list, .glimpses-list { 
    margin: 15px 0 0 0; 
    padding: 0; 
    list-style: none;
}

.happs-list li, .glimpses-list li { 
    margin-bottom: 12px; 
    font-size: 0.95rem;
    color: #555;
    padding-left: 20px;
    position: relative;
    transition: color 0.2s ease;
}

.happs-list li:hover, .glimpses-list li:hover {
    color: #7748a6;
}

.happs-list li::before, .glimpses-list li::before {
    content: '▸';
    position: absolute;
    left: 0;
    color: #7748a6;
    font-weight: bold;
}

.left-card-title { 
    font-weight: 700; 
    color: #7748a6; 
    font-size: 1.2rem; 
    margin-bottom: 15px;
    text-align: center;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

.glimpses-img-wrap { 
    text-align: center; 
    margin: 25px 0 0 0;
}

.glimpses-img { 
    max-width: 100%; 
    border-radius: 12px; 
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.glimpses-img:hover {
    transform: scale(1.05);
}

.sdg-content-main { 
    flex: 1; 
    padding: 40px 45px 35px 45px; 
    min-width: 0;
    background: #fff;
}

.review-meta { 
    margin-bottom: 30px; 
    padding: 25px; 
    border: none;
    border-radius: 16px; 
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
}

.review-meta::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 100%);
    pointer-events: none;
}

.review-meta p { 
    margin: 8px 0; 
    font-size: 1rem;
    position: relative;
    z-index: 1;
}

.review-meta strong {
    color: rgba(255,255,255,0.9);
    font-weight: 600;
}

.content {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 16px;
    border-left: 4px solid #7748a6;
    margin: 30px 0;
    font-size: 1rem;
    line-height: 1.7;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.actions { 
    margin-top: 35px;
    text-align: center;
    padding-top: 25px;
    border-top: 1px solid #e9ecef;
}

.btn { 
    padding: 15px 35px; 
    border: none; 
    border-radius: 50px; 
    font-size: 1rem; 
    cursor: pointer; 
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    position: relative;
    overflow: hidden;
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.btn:hover::before {
    left: 100%;
}

.approve { 
    background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
    color: #fff; 
    margin-right: 15px;
}

.approve:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(86, 171, 47, 0.4);
}

.reject { 
    background: linear-gradient(135deg, #cb2d3e 0%, #ef473a 100%);
    color: #fff;
}

.reject:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(203, 45, 62, 0.4);
}

.success-msg { 
    margin-bottom: 25px; 
    padding: 20px 25px; 
    border-radius: 12px; 
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724; 
    font-weight: 600; 
    border: none;
    box-shadow: 0 5px 15px rgba(21, 87, 36, 0.1);
    border-left: 5px solid #28a745;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .sdg-main-wrap {
        max-width: 95%;
    }
}

@media (max-width: 900px) { 
    .sdg-box-main {
        flex-direction: column;
    }
    
    .sdg-sidebar {
        flex: none;
        max-width: none;
        border-right: none;
        border-bottom: 1px solid #e9ecef;
    }
    
    .sdg-content-main {
        padding: 30px 25px;
    }
}

@media (max-width: 768px) { 
    .sdg-banner-title {
        font-size: 2rem; 
    }
    
    .sdg-main-wrap {
        margin: 15px auto 25px;
        padding: 0 15px;
    }
    
    .sdg-sidebar {
        padding: 25px 20px;
    }
    
    .sdg-content-main {
        padding: 25px 20px;
    }
    
    .actions {
        text-align: center;
    }
    
    .btn {
        margin: 5px;
        padding: 12px 25px;
    }
}

@media (max-width: 480px) {
    .sdg-banner-title {
        font-size: 1.5rem;
        padding: 0 15px;
    }
    
    .review-meta {
        padding: 20px;
    }
    
    .content {
        padding: 20px;
    }
    
    .btn {
        display: block;
        margin: 10px 0;
        width: 100%;
    }
}

/* Animation for page load */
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

.sdg-main-wrap {
    animation: fadeInUp 0.6s ease-out;
}

.sdg-left-card {
    animation: fadeInUp 0.6s ease-out 0.2s both;
}

.sdg-content-main {
    animation: fadeInUp 0.6s ease-out 0.1s both;
}
</style>

<div class="sdg-main-wrap">
  <div class="sdg-banner-block">
      <img class="sdg-banner-img" src="<?php echo htmlspecialchars($banner_path); ?>" alt="Banner">
      <div class="sdg-banner-title"><?php echo htmlspecialchars($req['title']); ?></div>
  </div>

  <div class="sdg-flow-strip">
    <?php foreach ($flow_colors as $c): ?>
      <div class="sdg-flow-color" style="background:<?php echo $c; ?>;"></div>
    <?php endforeach; ?>
  </div>

  <div class="sdg-box-main">
    <aside class="sdg-sidebar">
      <div class="sdg-left-card">
        <div class="left-card-title">Happenings</div>
        <ul class="happs-list">
          <?php foreach ($happenings as $h) echo "<li>".htmlspecialchars($h)."</li>"; ?>
        </ul>
      </div>
      <div class="sdg-left-card">
        <div class="left-card-title">Centurion Glimpses</div>
        <ul class="glimpses-list">
          <?php foreach ($glimpses as $g) echo "<li>".htmlspecialchars($g)."</li>"; ?>
        </ul>
        <div class="glimpses-img-wrap">
          <img class="glimpses-img" src="<?php echo htmlspecialchars($glimpses_img); ?>" alt="Glimpses">
        </div>
      </div>
    </aside>

    <section class="sdg-content-main">
      <?php if($success_msg): ?>
        <div class="success-msg"><?php echo $success_msg; ?></div>
      <?php endif; ?>

      <div class="review-meta">
        <p><strong>Request ID:</strong> <?php echo $req['id']; ?></p>
        <p><strong>SDG Number:</strong> <?php echo $req['sdg_number']; ?></p>
        <p><strong>Requested By:</strong> <?php echo htmlspecialchars($req['requested_by']); ?></p>
        <p><strong>Status:</strong> <?php echo ucfirst($req['status']); ?></p>
        <p><strong>Submitted At:</strong> <?php echo $req['created_at']; ?></p>
      </div>

      <div class="content">
        <?php echo $req['main_content']; ?>
      </div>

      <?php if ($req['status']=='pending'): ?>
      <form method="post" class="actions">
        <button class="btn approve" type="submit" name="approve">✅ Approve</button>
        <button class="btn reject" type="submit" name="reject">❌ Reject</button>
      </form>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php include_once("../includes/footer.php"); ?>