<?php
require_once("../../../config/db.php");

// Base facility number
$facility_no = '1';

// Page meta
$title = "Production Lab";
$banner_image = "/cutmodisha/public/images/default-banner.png";
$main_content = "";

// Fetch only the latest approved project
$proj_stmt = $conn->prepare("
    SELECT * FROM facilities_projects 
    WHERE facility_no = ? AND status = 'approved' 
    ORDER BY reviewed_at DESC, id DESC 
    LIMIT 1
");
$proj_stmt->execute([$facility_no]);
$latest_project = $proj_stmt->fetch(PDO::FETCH_ASSOC);

// Sidebar content
$happenings = [
    "Campus Facilities" => ["/cutmodisha/public/facility/campus_facilities/", "/cutmodisha/public/images/facilities/campus.png"],
    "Residential Facilities" => ["/cutmodisha/public/facility/residential_facilities/", "/cutmodisha/public/images/facilities/residential.png"],
    "Production Lab" => ["/cutmodisha/public/facility/production_labs/", "/cutmodisha/public/images/facilities/labs.png"],
    "Our Schools" => ["/cutmodisha/public/facility/our_school/", "/cutmodisha/public/images/facilities/school.png"],
    "Transportation Facilities" => ["/cutmodisha/public/facility/transportation_facilities/", "/cutmodisha/public/images/facilities/transport.png"],
    "Sports Facilities" => ["/cutmodisha/public/facility/sports_facilities/", "/cutmodisha/public/images/facilities/sports.png"],
    "Good Health and Wellbeing" => ["/cutmodisha/public/facility/good_health/", "/cutmodisha/public/images/facilities/health.png"],
    "Library Facilities" => ["/cutmodisha/public/facility/library_facilities/", "/cutmodisha/public/images/facilities/library.png"],
    "Culture Sports and Responsibility (CSaR)" => ["/cutmodisha/public/facility/culture_sports/", "/cutmodisha/public/images/facilities/weather.png"]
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
$glimpses_img = "/cutmodisha/public/images/glimpses-facility.png";

// Tabs
$tab_tips = [
    "Infrastructure" => "Well-equipped labs, libraries, and research centers to support learning.",
    "Student Life" => "Facilities designed to ensure comfort, growth, and a vibrant campus life.",
    "Support Services" => "From health centers to counseling, Centurion supports every student."
];
?>

<?php include_once("../../../includes/header.php"); ?>

<style>
/* ---------- Layout ---------- */
body { font-family: 'Segoe UI', Tahoma, sans-serif; background:#f8f9fa; margin:0; padding:0; }
.sdg-main-wrap { max-width: 1400px; margin:0 auto; padding: 20px; }
.sdg-banner-section { position:relative; text-align:center; margin-bottom: 30px; border-radius:12px; overflow:hidden; }
.sdg-banner-img { width:100%; height:400px; object-fit:cover; }
.sdg-banner-overlay { position:absolute; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); display:flex; align-items:center; justify-content:center; }
.sdg-banner-title { color:#fff; font-size:3rem; font-weight:bold; text-shadow: 0 2px 6px rgba(0,0,0,0.6); }

/* Tabs */
.sdg-horizontal-flow { display:flex; justify-content:center; gap:15px; margin-bottom:30px; flex-wrap:wrap; }
.sdg-flow-tab { padding:10px 20px; border-radius:25px; background:#eee; cursor:pointer; position:relative; transition:0.3s; font-weight:500; border: 2px solid transparent; }
.sdg-flow-tab.active, .sdg-flow-tab:hover { background:#6a1b9a; color:#fff; border-color:#5a1a8a; transform: translateY(-2px); }
.sdg-tooltip { display:none; position:absolute; top:110%; left:50%; transform:translateX(-50%); background:#333; color:#fff; padding:6px 10px; border-radius:5px; font-size:0.9rem; white-space:nowrap; }
.sdg-flow-tab:hover .sdg-tooltip { display:block; }

/* Main content layout */
.sdg-box-main { display:flex; gap:25px; flex-wrap:wrap; }
.sdg-sidebar { flex:1; min-width:250px; }
.sdg-content-main { flex:2; min-width:600px; }
.sdg-content-body { background:#fff; padding:30px; border-radius:15px; box-shadow:0 5px 20px rgba(0,0,0,0.08); }

/* Sidebar cards */
.sdg-left-card { background:#fff; border-radius:12px; padding:20px; margin-bottom:25px; box-shadow:0 4px 12px rgba(0,0,0,0.1); border-left:4px solid #6a1b9a; }
.left-card-title { font-weight:bold; margin-bottom:15px; color:#6a1b9a; font-size:1.3rem; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
.happs-list, .glimpses-list { list-style:none; padding:0; margin:0; }
.happs-list li, .glimpses-list li { margin:10px 0; padding-left:20px; position:relative; line-height:1.5; }
.happs-list li::before, .glimpses-list li::before { content:"→"; position:absolute; left:0; color:#6a1b9a; font-weight:bold; transition: transform 0.2s; }
.happs-list li:hover::before, .glimpses-list li:hover::before { transform: translateX(3px); }
.happs-list li a { text-decoration:none; color:#333; display:flex; align-items:center; gap:8px; transition: color 0.2s; }
.happs-list li a:hover { color:#6a1b9a; }
.glimpses-img-wrap { text-align:center; margin-top:15px; }
.glimpses-img { max-width:50%; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.15); transition: transform 0.3s; }
.glimpses-img:hover { transform: scale(1.03); }

/* Project cards */
.project-list-header { display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #f0f0f0; padding-bottom:10px; margin-bottom:20px; }
.project-title { font-size:1.5rem; font-weight:bold; color:#6a1b9a; text-decoration:none; display:block; margin-bottom:10px; }
.project-title:hover { color:#8e44ad; }
.project-card { background:#fafafa; padding:20px; border-radius:12px; border:1px solid #eee; margin-bottom:20px; position:relative; transition:0.3s; }
.project-card:hover { transform: translateY(-2px); box-shadow:0 5px 15px rgba(0,0,0,0.1); }
.featured-badge { position:absolute; top:15px; right:15px; background:#6a1b9a; color:#fff; padding:5px 10px; border-radius:4px; font-size:0.8rem; }

/* Admin actions / buttons */
.btn { padding:8px 15px; border:none; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:5px; font-weight:500; transition:0.2s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 3px 8px rgba(0,0,0,0.15); }
.btn-view { background:#6f42c1; color:#fff; }

/* Empty state */
.empty-state { text-align:center; padding:40px 20px; color:#6c757d; }
.empty-state i { font-size:3rem; color:#dee2e6; display:block; margin-bottom:15px; }
</style>

<div class="sdg-main-wrap">
    <!-- Banner -->
    <div class="sdg-banner-section">
        <img class="sdg-banner-img" src="<?= htmlspecialchars($banner_image) ?>" alt="Banner">
        <div class="sdg-banner-overlay">
            <h1 class="sdg-banner-title"><?= htmlspecialchars($title) ?></h1>
        </div>
    </div>

    <!-- Tabs -->
    <div class="sdg-horizontal-flow">
        <?php foreach($tab_tips as $tab=>$tip): ?>
            <div class="sdg-flow-tab <?php echo $tab==='Infrastructure'?'active':''; ?>" tabindex="0">
                <?= htmlspecialchars($tab) ?>
                <div class="sdg-tooltip"><?= htmlspecialchars($tip) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Main layout -->
    <div class="sdg-box-main">
        <!-- Sidebar -->
        <aside class="sdg-sidebar">
            <div class="sdg-left-card">
                <div class="left-card-title">Facility Highlights</div>
                <ul class="happs-list">
                    <?php foreach($happenings as $label=>[$url,$img]): ?>
                        <li><a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="sdg-left-card">
                <div class="left-card-title">At a Glance</div>
                <ul class="glimpses-list">
                    <?php foreach($glimpses as $g): ?><li><?= htmlspecialchars($g) ?></li><?php endforeach; ?>
                </ul>
                <div class="glimpses-img-wrap">
                    <img class="glimpses-img" src="<?= htmlspecialchars($glimpses_img) ?>" alt="Glimpses">
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <section class="sdg-content-main">
            <div class="sdg-content-body">
                <?= !empty($main_content)?$main_content:"<p style='text-align:center;color:#6c757d;'>Facility details will be updated soon.</p>" ?>

                <!-- Latest Approved Project -->
                <div class="project-list">
                    <div class="project-list-header">
                        <h2>Latest Facility Project</h2>
                    </div>
                    <?php if($latest_project): 
                        $project_title = $latest_project['project_title'];
                        $project_description = "";
                        $images=[]; $pdfs=[];
                        if(!empty($latest_project['details'])){
                            $details=json_decode($latest_project['details'],true);
                            foreach($details as $item){
                                if($item['type']==='title') $project_title=$item['text'];
                                if($item['type']==='details') $project_description.=$item['text'];
                                if($item['type']==='image') $images[]=$item['file'];
                                if($item['type']==='pdf') $pdfs[]=$item['file'];
                            }
                        }
                    ?>
                        <div class="project-card featured-project">
                            <span class="featured-badge">LATEST</span>
                            <h3 class="project-title"><?= htmlspecialchars($project_title) ?></h3>
                            <?php if($project_description): ?><div class="project-description"><?= $project_description ?></div><?php endif; ?>

                            <?php if(!empty($images)): ?>
                                <div style="margin-top:15px;">
                                    <?php foreach($images as $img): ?>
                                        <img src="../public/images/facilities/<?= htmlspecialchars($img) ?>" style="max-width:100%; margin-bottom:10px; border-radius:8px;"/>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if(!empty($pdfs)): ?>
                                <div style="margin-top:15px;">
                                    <h5>PDFs:</h5>
                                    <ul>
                                        <?php foreach($pdfs as $pdf): ?>
                                            <li><a href="../public/files/facilities/<?= htmlspecialchars($pdf) ?>" target="_blank"><?= htmlspecialchars($pdf) ?></a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <div class="project-meta" style="margin-top:15px;">
                                <span>Created: <?= date('M j, Y',strtotime($latest_project['created_at'])) ?></span>
                                <?php if(!empty($latest_project['reviewed_at'])): ?>
                                    <span style="margin-left:10px;">Approved: <?= date('M j, Y',strtotime($latest_project['reviewed_at'])) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="admin-actions" style="margin-top:10px;">
                                <a href="../facility/project_view.php?id=<?= $latest_project['id'] ?>" class="btn btn-view">View Project Details</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <h3>No Approved Projects Yet</h3>
                            <p>There are no approved facility projects to display at this time.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </section>
    </div>
</div>

<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
<?php include_once("../../../includes/footer.php"); ?>
