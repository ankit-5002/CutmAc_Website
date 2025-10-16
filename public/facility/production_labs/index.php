<?php
require_once("../../../config/db.php");

// Base facility number
$facility_no = '2';



// Page meta
$title = "Production Labs";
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
// Sidebar content: label → [url, image]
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
/* Main layout styles */
.sdg-main-wrap { font-family: 'Segoe UI', Tahoma, sans-serif; margin:0; padding:0; color: #333; }
.sdg-banner-section { position:relative; text-align:center; margin-bottom: 30px; }
.sdg-banner-img { width:100%; height:380px; object-fit:cover; border-radius:12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
.sdg-banner-overlay { position:absolute; top:0; left:0; width:100%; height:100%;
    background: linear-gradient(rgba(106, 27, 154, 0.7), rgba(74, 20, 140, 0.8)); 
    display:flex; justify-content:center; align-items:center; border-radius:12px; }
.sdg-banner-title { font-size:3rem; color:#fff; font-weight:bold; text-shadow:0 2px 8px rgba(0,0,0,0.6); letter-spacing: 1px; }
.sdg-horizontal-flow { display:flex; justify-content:center; gap:20px; margin:30px 0; flex-wrap:wrap; }
.sdg-flow-tab { background:#f1f1f1; padding:12px 25px; border-radius:25px; cursor:pointer; 
    transition:0.3s; position:relative; font-weight: 500; border: 2px solid transparent; }
.sdg-flow-tab:hover, .sdg-flow-tab.active { background:#6a1b9a; color:#fff; border-color: #5a1a8a; transform: translateY(-2px); }
.sdg-tooltip { display:none; position:absolute; top:120%; left:50%; transform:translateX(-50%);
    background:#333; color:#fff; padding:8px 12px; border-radius:6px; white-space:nowrap; font-size:0.9rem; 
    z-index: 100; box-shadow: 0 3px 10px rgba(0,0,0,0.2); }
.sdg-flow-tab:hover .sdg-tooltip { display:block; }
.sdg-box-main { display:flex; gap:25px; padding:20px; max-width: 1400px; margin: 0 auto; }
.sdg-sidebar { flex:1; max-width:300px; }
.sdg-content-main { flex:2; }
.sdg-content-body { background:#fff; padding:30px; border-radius:15px; box-shadow:0 5px 20px rgba(0,0,0,0.08); }

/* Card styles */

.happs-list li {
    margin: 12px 0;
    padding-left: 0;
    position: relative;
    line-height: 1.6;
    list-style: none;
}

.happs-list li a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #333;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s ease;
}

.happs-list li a:hover {
    color: #6a1b9a;
}

.facility-icon {
    width: 22px;
    height: 22px;
    object-fit: contain;
    border-radius: 4px;
}

.sdg-left-card { background:#fff; border-radius:12px; padding:20px; margin-bottom:25px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1); border-left: 4px solid #6a1b9a; transition: transform 0.3s; }
.sdg-left-card:hover { transform: translateY(-3px); }
.left-card-title { font-weight:bold; margin-bottom:15px; color:#6a1b9a; font-size:1.3rem; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
.happs-list, .glimpses-list { list-style:none; padding-left:0; margin:0; }
.happs-list li, .glimpses-list li { margin:12px 0; padding-left:20px; position:relative; line-height: 1.5; }
.happs-list li::before, .glimpses-list li::before { 
    content:"→"; position:absolute; left:0; color:#6a1b9a; font-weight:bold; 
    transition: transform 0.2s; 
}
.happs-list li:hover::before, .glimpses-list li:hover::before { transform: translateX(3px); }
.glimpses-img-wrap { margin-top:20px; text-align:center; }
.glimpses-img { max-width:100%; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.15); transition: transform 0.3s; }
.glimpses-img:hover { transform: scale(1.02); }

/* Project list styles */
.project-list { margin-top:25px; }
.project-list-header { display: flex; justify-content: space-between; align-items: center; 
    margin-bottom: 25px; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; }
.project-list-title { color: #6a1b9a; font-size: 1.8rem; margin: 0; }
.project-count { background: #6a1b9a; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.9rem; }
.project-card { padding:20px; border:1px solid #eee; border-radius:12px; margin-bottom:20px; 
    transition:0.3s; background: #fafafa; position: relative; }
.project-card:hover { box-shadow:0 5px 15px rgba(0,0,0,0.1); transform: translateY(-2px); border-color: #ddd; }
.project-title { text-decoration:none; font-size:1.4rem; font-weight:bold; color:#6a1b9a; 
    display: block; margin-bottom: 10px; transition: color 0.2s; }
.project-title:hover { color: #8e44ad; text-decoration: none; }
.project-description { color: #555; line-height: 1.6; margin-bottom: 15px; }
.project-meta { font-size: 0.9rem; color: #777; display: flex; gap: 15px; flex-wrap: wrap; }
.project-meta-item { display: flex; align-items: center; }
.project-meta-item i { margin-right: 5px; color: #6a1b9a; }

/* Status badges */
.status-badge { 
    display: inline-block; 
    padding: 5px 12px; 
    border-radius: 15px; 
    font-size: 0.8rem; 
    font-weight: bold; 
    margin-left: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.status-pending { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
.status-approved { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.status-rejected { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

/* Button styles */
.btn { 
    padding: 10px 18px; 
    border: none; 
    border-radius: 6px; 
    cursor: pointer; 
    margin-right: 8px; 
    font-weight: 500;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 3px 8px rgba(0,0,0,0.15); }
.btn-approve { background: #28a745; color: white; }
.btn-reject { background: #dc3545; color: white; }
.btn-edit { background: #17a2b8; color: white; }
.btn-create { background: #6a1b9a; color: white; padding: 12px 20px; font-size: 1rem; }
.btn-view { background: #6f42c1; color: white; }

/* Admin specific styles */
.admin-panel { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 25px; 
    border-left: 4px solid #6a1b9a; }
.admin-panel h2 { color: #6a1b9a; margin-top: 0; }
.admin-actions { margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; flex-wrap: wrap; }
.reject-reason { width: 100%; padding: 10px; margin-top: 10px; border: 1px solid #ddd; border-radius: 4px; 
    font-family: inherit; }
.reject-reason:focus { outline: none; border-color: #6a1b9a; }

/* Alert messages */
.alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
.alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

/* Empty state */
.empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
.empty-state i { font-size: 3rem; color: #dee2e6; margin-bottom: 15px; display: block; }
.empty-state h3 { color: #6c757d; margin-bottom: 10px; }

/* Featured project style */
.featured-project { border: 2px solid #6a1b9a; background: linear-gradient(to bottom right, #f9f5ff, #fff); }
.featured-badge { background: #6a1b9a; color: white; padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; 
    position: absolute; top: 15px; right: 15px; }

/* Responsive adjustments */
@media (max-width: 992px) {
    .sdg-box-main { flex-direction: column; }
    .sdg-sidebar { max-width: 100%; }
    .sdg-banner-title { font-size: 2.2rem; }
}

@media (max-width: 768px) {
    .sdg-horizontal-flow { flex-direction: column; align-items: center; }
    .sdg-flow-tab { width: 80%; text-align: center; }
    .project-list-header { flex-direction: column; gap: 15px; align-items: flex-start; }
}
</style>


<div class="sdg-main-wrap">
    <!-- Banner -->
    <div class="sdg-banner-section">
        <img class="sdg-banner-img" src="<?= htmlspecialchars($banner_image) ?>" alt="Facility Banner">
        <div class="sdg-banner-overlay">
            <h1 class="sdg-banner-title"><?= htmlspecialchars($title) ?></h1>
        </div>
    </div>

    <!-- Tabs -->
    <div class="sdg-horizontal-flow">
        <?php foreach ($tab_tips as $tab => $tip): ?>
            <div class="sdg-flow-tab <?php echo $tab === 'Infrastructure' ? 'active' : ''; ?>" tabindex="0">
                <?= htmlspecialchars($tab) ?>
                <div class="sdg-tooltip"><?= htmlspecialchars($tip) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Layout -->
    <div class="sdg-box-main">
        <!-- Sidebar -->
        <aside class="sdg-sidebar">
            <div class="sdg-left-card">
    <div class="left-card-title">Facility Highlights</div>
    <ul class="happs-list">
        <?php foreach ($happenings as $label => [$url, $img]): ?>
            <li>
                <a href="<?= htmlspecialchars($url) ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

            
            <div class="sdg-left-card">
                <div class="left-card-title">At a Glance</div>
                <ul class="glimpses-list">
                    <?php foreach ($glimpses as $g): ?>
                        <li><?= htmlspecialchars($g) ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="glimpses-img-wrap">
                    <img class="glimpses-img" src="<?= htmlspecialchars($glimpses_img) ?>" alt="Facility Glimpses">
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <section class="sdg-content-main">
            <div class="sdg-content-body">
                <?php
                echo (!empty($main_content))
                    ? $main_content
                    : "<p style='color:#6c757d; font-size:1.1rem; text-align:center; padding:20px 0;'>Facility details will be updated soon.</p>";
                ?>

                <!-- Latest Approved Facility Project -->
                <div class="project-list">
                    <div class="project-list-header">
                        <h2 class="project-list-title">Latest Facility Project</h2>
                    </div>
                    
                    <?php if ($latest_project): ?>
                        <?php
                        // Decode JSON details if available
                        $project_title = $latest_project['project_title'];
                        $project_description = "";
                        
                        if (!empty($latest_project['details'])) {
                            $details = json_decode($latest_project['details'], true);
                            foreach ($details as $item) {
                                if ($item['type'] === 'title') {
                                    $project_title = $item['text'];
                                } elseif ($item['type'] === 'details') {
                                    $project_description = $item['text'];
                                }
                            }
                        }
                        ?>
                        
                        <div class="project-card featured-project">
                            <span class="featured-badge">LATEST</span>
                            <h3>
                                <span class="project-title"><?= htmlspecialchars($project_title) ?></span>
                            </h3>
                            
                            <?php if (!empty($project_description)): ?>
                                <div class="project-description"><?= $project_description ?></div>
                            <?php endif; ?>
                            
                            <div class="project-meta">
                                <span class="project-meta-item">
                                    <i class="fas fa-calendar"></i> Created: <?= date('M j, Y', strtotime($latest_project['created_at'])) ?>
                                </span>
                                <?php if (!empty($latest_project['reviewed_at'])): ?>
                                    <span class="project-meta-item">
                                        <i class="fas fa-check-circle"></i> Approved: <?= date('M j, Y', strtotime($latest_project['reviewed_at'])) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="admin-actions">
                                <a href="../facility/project_view.php?id=<?= $latest_project['id'] ?>" class="btn btn-view">
                                    <i class="fas fa-eye"></i> View Project Details
                                </a>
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

<!-- Font Awesome -->
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

<?php include_once("../../../includes/footer.php"); ?>

