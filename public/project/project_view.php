<?php
require_once("../../config/db.php");

// --- Get Project ID ---
$project_id = intval($_GET['id'] ?? 0);

// --- Fetch project ---
$stmt = $conn->prepare("SELECT * FROM sdg_projects WHERE id = ?");
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Project not found.");
}

// --- Project data ---
$title      = $project['project_title'] ?? "Project";
$main_img   = (!empty($project['project_image']) && file_exists("../../public/images/" . $project['project_image']))
              ? "/cutmodisha/public/images/" . $project['project_image']
              : "/cutmodisha/public/images/default-banner.png";
$short_desc = $project['short_description'] ?? "";
$long_desc  = $project['long_description'] ?? "";
$ext_link   = $project['external_link'] ?? "";
$status     = strtolower($project['status']); // important for check

// --- Decode JSON details ---
$details = [];
if (!empty($project['details'])) {
    $details = json_decode($project['details'], true); // true returns array
}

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

$glimpses_img = "/cutmodisha/public/images/glimpses-group.png"; // default image
?>

<?php include_once("../../includes/header.php"); ?>
<style>
/* Reset */
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:"Segoe UI", Arial, sans-serif; background:#f4f6f9; color:#333; }

/* Banner */
.project-banner-wrap {
    width:100%;
    height:380px;
    background:url("<?= htmlspecialchars($main_img) ?>") center/cover no-repeat;
    display:flex;
    justify-content:center;
    align-items:center;
    position:relative;
    margin-bottom:30px;
}
.project-banner-overlay {
    position:absolute;
    top:0; left:0;
    width:100%; height:100%;
    background:rgba(0,0,0,0.4);
}
.project-banner-title {
    position:relative;
    color:#fff;
    font-size:42px;
    font-weight:700;
    text-align:center;
    padding:0 20px;
    z-index:2;
}

/* Layout */
.project-main-wrap {
    display:flex;
    gap:20px;
    max-width:1300px;
    margin:0 auto 40px;
    padding:0 15px;
}

/* Sidebar */
.project-sidebar { flex:0 0 280px; }
.project-left-card {
    background:#fff;
    margin-bottom:20px;
    padding:18px;
    border-radius:14px;
    box-shadow:0 4px 12px rgba(0,0,0,0.08);
}
.project-left-card h3 {
    font-size:1.2rem;
    color:#6a1b9a;
    margin-bottom:12px;
    border-bottom:2px solid #eee;
    padding-bottom:6px;
}
.project-left-card ul { list-style:none; }
.project-left-card ul li {
    padding:8px 0;
    font-size:0.95rem;
    border-bottom:1px solid #f1f1f1;
    color:#444;
}
.project-left-card ul li:last-child { border-bottom:none; }
.glimpses-img-wrap { text-align:center; margin-top:15px; }
.glimpses-img { max-width:100%; border-radius:10px; }

/* Main content */
.project-content {
    flex:1;
    background:#fff;
    padding:25px;
    border-radius:14px;
    box-shadow:0 4px 12px rgba(0,0,0,0.08);
}
.project-title {
    font-size:1.8rem;
    font-weight:700;
    color:#6a1b9a;
    margin-bottom:15px;
}
.project-desc {
    font-size:1rem;
    line-height:1.7;
    margin-bottom:20px;
    color:#444;
}
.project-extra img { max-width:100%; margin:20px 0; border-radius:10px; }

/* Pending Notice */
.project-pending {
    font-size:1.1rem;
    font-weight:600;
    color:#856404;
    background:#fff3cd;
    border:1px solid #ffeeba;
    border-radius:10px;
    padding:20px;
    text-align:center;
}

/* External Link */
.project-ext-link {
    margin-top:15px;
}
.project-ext-link a {
    color:#6a1b9a;
    font-weight:600;
    text-decoration:none;
}
.project-ext-link a:hover { text-decoration:underline; }

/* PDF Section */
.pdf-section {
    margin-top:30px;
    padding:20px;
    background:#fafafa;
    border-radius:10px;
    border:1px solid #eee;
}
.pdf-section h3 {
    font-size:1.3rem;
    margin-bottom:12px;
    color:#333;
}
.pdf-list { list-style:none; padding:0; }
.pdf-list li {
    margin-bottom:10px;
}
.pdf-list a {
    color:#6a1b9a;
    font-weight:500;
    text-decoration:none;
}
.pdf-list a:hover { text-decoration:underline; }

/* Back Button */
.project-back {
    display:inline-block;
    margin-top:20px;
    padding:12px 20px;
    background:#6a1b9a;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-weight:500;
    transition:.3s;
}
.project-back:hover { background:#4a126e; }

/* Responsive */
@media (max-width:992px){
    .project-main-wrap { flex-direction:column; }
    .project-sidebar { flex:1 1 100%; }
}
@media (max-width:600px){
    .project-banner-wrap { height:250px; }
    .project-banner-title { font-size:28px; }
    .project-title { font-size:1.5rem; }
}
</style>

<!-- Banner -->
<div class="project-banner-wrap">
    <div class="project-banner-overlay"></div>
    <div class="project-banner-title"><?= htmlspecialchars($title) ?></div>
</div>

<!-- Content -->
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
            <div class="glimpses-img-wrap">
                <img class="glimpses-img" src="<?= htmlspecialchars($glimpses_img) ?>" alt="Centurion Glimpses">
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <section class="project-content">
        <div class="project-title"><?= htmlspecialchars($title) ?></div>

        <?php if ($status === 'pending'): ?>
            <div class="project-pending">
                ⚠ This project is under review. Content will be visible once approved.
            </div>
        <?php else: ?>
            <?php if(!empty($short_desc)): ?>
                <div class="project-desc"><strong>Overview:</strong> <?= nl2br(htmlspecialchars($short_desc)) ?></div>
            <?php endif; ?>

            <?php if(!empty($long_desc)): ?>
                <div class="project-desc"><?= nl2br(htmlspecialchars($long_desc)) ?></div>
            <?php endif; ?>

            <!-- Render JSON details -->
            <?php
            $pdf_blocks = [];
            if(!empty($details)) {
                foreach($details as $block) {
                    if($block['type'] === 'title') {
                        echo "<h3>".htmlspecialchars($block['text'])."</h3>";
                    } elseif($block['type'] === 'details') {
                        echo $block['text']; // already HTML
                    } elseif($block['type'] === 'image' && !empty($block['name'])) {
                        $img_path = "/cutmodisha/public/images/".$block['name'];
                        if(file_exists("../../public/images/".$block['name'])) {
                            echo "<div class='project-extra'><img src='".htmlspecialchars($img_path)."' alt='Project Image'></div>";
                        }
                    } elseif($block['type'] === 'pdf' && !empty($block['name'])) {
                        if(file_exists("../../public/files/".$block['name'])) {
                            $pdf_blocks[] = $block['name'];
                        }
                    }
                }
            }
            ?>

            <?php if (!empty($ext_link)): ?>
                <div class="project-ext-link">
                    <a href="<?= htmlspecialchars($ext_link) ?>" target="_blank">🔗 More Information</a>
                </div>
            <?php endif; ?>

            <!-- PDF Section -->
            <?php if (!empty($pdf_blocks)): ?>
                <div class="pdf-section">
                    <h3>📄 Project Documents</h3>
                    <ul class="pdf-list">
                        <?php foreach ($pdf_blocks as $pdf): ?>
                            <li>
                                <a href="<?= "/cutmodisha/public/files/" . htmlspecialchars($pdf) ?>" target="_blank">
                                    <?= htmlspecialchars($pdf) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php include_once("../../includes/footer.php"); ?>
