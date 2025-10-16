<?php
require_once("../../config/db.php");

// --- Base SDG number ---
$sdg_number = '17';

// Fetch SDG page info
$stmt = $conn->prepare("SELECT * FROM sdg_pages WHERE sdg_number = ?");
$stmt->execute([$sdg_number]);
$sdg = $stmt->fetch(PDO::FETCH_ASSOC);

$title = $sdg['title'] ?? 'NO POVERTY';
$banner_image = (!empty($sdg['banner_image']) && file_exists("../../public/images/" . $sdg['banner_image']))
    ? "/cutmodisha/public/images/" . $sdg['banner_image']
    : "/cutmodisha/public/images/default-banner.png";
$main_content = $sdg['main_content'] ?? "";

// Fetch projects starting with SDG-1, e.g., 1, 1.1, 1.2, etc.
$proj_stmt = $conn->prepare("SELECT * FROM sdg_projects WHERE sdg_number LIKE ? AND status='approved' ORDER BY sdg_number ASC, id DESC");
$proj_stmt->execute([$sdg_number]);
$projects = $proj_stmt->fetchAll(PDO::FETCH_ASSOC);

// Sidebar content
$happenings = [
    "News",
    "Goal Setting",
    "Image Gallery",
    "Video Gallery",
    "Events Calendar",
    "Newsletter",
    "Leaflet",
    "Media Book",
    "Our Latest News"
];
$glimpses = [
    "8 Campuses in Odisha",
    "100 Skill Courses/Centers of Excellence",
    "20 Outreach Centers in Rural Area",
    "27 Industry Sponsored Labs",
    "2,000 Teaching & Non Teaching Staff",
    "8 Focused SDG",
    "20+ Patents",
    "20,000+ Students"
];
$glimpses_img = "/cutmodisha/public/images/glimpses-group.png";

// Tooltips for tabs
$tab_tips = [
    "Learn the World" => "Lifelong learning is an extension of classrooms, books and theories. The DNA of Centurion is to offer ramps and ladders for multiple entry and exit by adopting and adapting National Credit Framework.",
    "Experience the World" => "Centurion offers experiential and practice-based learning for all, both within and outside the University, ensuring all students are work-integrated and work-ready.",
    "Change the World" => "Centurion empowers students and communities to solve real challenges with hands-on involvement, creating measurable impact locally and globally."
];
?>
<?php include_once("../../includes/header.php"); ?>

<style>
    * {
        box-sizing: border-box;
    }

    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 0;
    }

    .sdg-main-wrap {
        max-width: 100%;
        /* allow full width */
        margin: 0;
        padding: 0;
    }

    /* Enhanced Banner Section */
    .sdg-banner-section {
        position: relative;
        height: 600px;
        /* let height adjust to image */
        margin: 0;
        border-radius: 0;
        overflow: hidden;
    }


    .sdg-banner-img {
        width: 100%;
        height: 830px;
        /* scale image naturally */
        object-fit: contain;
        /* makes sure the whole image shows */
        filter: brightness(0.7) contrast(1.1);
        margin-top: 0;
    }

    .sdg-banner-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 40px;
    }

    .sdg-number-badge {
        background: rgba(255, 255, 255, 0.95);
        color: #e74c3c;
        font-size: 1.2rem;
        font-weight: 700;
        padding: 12px 24px;
        border-radius: 50px;
        margin-bottom: 20px;
        letter-spacing: 1px;
        text-transform: uppercase;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }

    .sdg-banner-title {
        color: #ffffff;
        font-size: 3.5rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: -190px;
        text-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        letter-spacing: -1px;
    }

    .sdg-banner-subtitle {
        color: rgba(255, 255, 255, 0.95);
        font-size: 1.3rem;
        font-weight: 400;
        max-width: 600px;
        line-height: 1.6;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    }

    .sdg-stats-row {
        position: absolute;
        bottom: 30px;
        left: 40px;
        right: 40px;
        display: flex;
        justify-content: space-around;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border-radius: 15px;
        padding: 20px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .sdg-stat-item {
        text-align: center;
        color: white;
    }

    .sdg-stat-number {
        font-size: 2rem;
        font-weight: 700;
        display: block;
        margin-bottom: 5px;
    }

    .sdg-stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Navigation Tabs - Enhanced */
    .sdg-horizontal-flow {
        display: flex;
        justify-content: center;
        margin: 40px 0;
        gap: 8px;
    }

    .sdg-flow-tab {
        background: #ffffff;
        color: #2c3e50;
        padding: 7px 27px;
        border-radius: 4px font-size: 1.1rem;
        font-weight: 600;
        position: relative;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    }

    .sdg-flow-tab:hover,
    .sdg-flow-tab.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
    }

    .sdg-tooltip {
        display: none;
        position: absolute;
        left: 50%;
        top: 120%;
        transform: translateX(-50%);
        min-width: 300px;
        max-width: 350px;
        background: #2c3e50;
        color: #ffffff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        padding: 20px;
        z-index: 1000;
        font-size: 0.95rem;
        text-align: center;
        line-height: 1.5;
    }

    .sdg-tooltip:after {
        content: "";
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        border-left: 10px solid transparent;
        border-right: 10px solid transparent;
        border-bottom: 10px solid #2c3e50;
    }

    .sdg-flow-tab:hover .sdg-tooltip {
        display: block;
    }

    /* Filter Form - Enhanced */
    .sdg-formbar-wrap {
        display: flex;
        justify-content: center;
        margin-bottom: 40px;
    }

    .sdg-formbar {
        background: #ffffff;
        padding: 12px 13px;
        display: flex;
        gap: 15px;
        /* border-radius: 20px; */
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.8);
    }

    .sdg-formbar select,
    .sdg-formbar button {
        background: #f8f9fa;
        border: 2px solid #e9ecef;
        /* border-radius: 12px; */
        font-size: 1rem;
        padding: 15px 20px;
        color: #495057;
        outline: none;
        transition: all 0.3s ease;
        min-width: 150px;
    }

    .sdg-formbar select:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .sdg-formbar button {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #ffffff;
        border: none;
        font-weight: 600;
        cursor: pointer;
        min-width: 120px;
    }

    .sdg-formbar button:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
    }

    /* Main Layout */
    .sdg-box-main {
        display: flex;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 15px 60px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        margin-bottom: 40px;
    }

    .sdg-sidebar {
        flex: 0 0 350px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 40px 30px;
    }

    .sdg-left-card {
        background: #ffffff;
        border-radius: 15px;
        margin-bottom: 25px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        padding: 25px;
        border: 1px solid rgba(255, 255, 255, 0.8);
    }

    .left-card-title {
        font-weight: 700;
        color: #2c3e50;
        font-size: 1.2rem;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 3px solid #667eea;
    }

    .happs-list,
    .glimpses-list {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .happs-list li,
    .glimpses-list li {
        margin-bottom: 12px;
        font-size: 1rem;
        color: #495057;
        padding: 8px 15px;
        background: #f8f9fa;
        border-radius: 8px;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .happs-list li:hover,
    .glimpses-list li:hover {
        background: #667eea;
        color: white;
        transform: translateX(5px);
    }

    .glimpses-img-wrap {
        text-align: center;
        margin-top: 20px;
    }

    .glimpses-img {
        max-width: 100%;
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    /* Main Content */
    .sdg-content-main {
        flex: 1;
        padding: 40px 45px;
        min-width: 0;
    }

    .sdg-content-body {
        font-size: 1.1rem;
        line-height: 1.3;
        color: #495057;
    }

    .sdg-content-body h2,
    .sdg-content-body h3 {
        color: #2c3e50;
        margin-top: 35px;
        margin-bottom: 20px;
        font-weight: 700;
    }

    .sdg-content-body h2 {
        font-size: 18px;
        color: #615F5F;

        /* border-bottom: 3px solid #667eea; */
        padding-bottom: 10px;
    }

    .sdg-content-body a {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
    }

    .sdg-content-body a:hover {
        color: #764ba2;
        text-decoration: underline;
    }

    /* Project Cards - Enhanced */
    .project-list {
        margin-top: 50px;
    }

    .project-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        /* border: 1px solid rgba(102, 126, 234, 0.1); */
        padding: 0px;
        border-radius: 15px;
        margin-bottom: -20px;
        /* box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08); */
        /* transition: all 0.3s ease; */
        position: relative;
        overflow: hidden;
    }

    /* .project-card:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    } */

    /* .project-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.2);
    } */

    .project-card h3 {
        margin: 0 0 15px;
        color: #2c3e50;
        font-size: 1.4rem;
        font-weight: 700;
    }

    .project-card p {
        margin: 0 0 20px;
        font-size: 1rem;
        color: #6c757d;
        line-height: 1.6;
    }

    .project-card a {
        color: #560ae2ff;
        /* background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); */
        padding: 12px 25px;
        border-radius: 50px;
        text-decoration: none;
        font-size: 0.95rem;
        font-weight: 600;
        display: inline-block;
        transition: all 0.3s ease;
    }

    /* .project-card a:hover {
        transform: translateY(-2px);
        /* box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4); */


    /* Responsive Design */
    @media (max-width: 1200px) {
        .sdg-main-wrap {
            padding: 0 15px;
        }

        .sdg-sidebar {
            flex: 0 0 300px;
        }
    }

    @media (max-width: 900px) {
        .sdg-box-main {
            flex-direction: column;
        }

        .sdg-sidebar {
            max-width: 100%;
            padding: 30px 20px;
        }

        .sdg-content-main {
            padding: 30px 20px;
        }

        .sdg-banner-title {
            font-size: 2.5rem;
        }

        .sdg-horizontal-flow {
            flex-wrap: wrap;
            gap: 10px;
        }

        .sdg-formbar {
            flex-wrap: wrap;
            justify-content: center;
        }

        .sdg-stats-row {
            flex-wrap: wrap;
            gap: 15px;
        }
    }

    @media (max-width: 600px) {
        .sdg-banner-section {
            height: 350px;
            margin: 20px 0;
        }

        .sdg-banner-title {
            font-size: 2rem;
        }

        .sdg-banner-subtitle {
            font-size: 1.1rem;
        }

        .sdg-flow-tab {
            padding: 15px 25px;
            font-size: 1rem;
        }

        .sdg-stats-row {
            position: static;
            margin-top: 30px;
        }

        .sdg-stat-number {
            font-size: 1.5rem;
        }
    }
</style>

<div class="sdg-main-wrap">
    <!-- Banner Section -->
    <div class="sdg-banner-section">
        <img class="sdg-banner-img" src="<?php echo htmlspecialchars($banner_image); ?>" alt="SDG 1 Banner">
        <div class="sdg-banner-overlay">
            <h1 class="sdg-banner-title"><?php echo htmlspecialchars($title); ?></h1>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="sdg-horizontal-flow">
        <?php foreach ($tab_tips as $tab => $tip): ?>
            <div class="sdg-flow-tab <?php echo $tab === 'Learn the World' ? 'active' : ''; ?>" tabindex="0">
                <?php echo htmlspecialchars($tab); ?>
                <div class="sdg-tooltip"><?php echo htmlspecialchars($tip); ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter Form -->
    <div class="sdg-formbar-wrap">
        <form class="sdg-formbar" autocomplete="off" onsubmit="return false;">
            <select>
                <option>Select Level</option>
                <option>Undergraduate</option>
                <option>Postgraduate</option>
                <option>PhD</option>
            </select>
            <select>
                <option>Select Campus</option>
                <option>Bhubaneswar</option>
                <option>Paralakhemundi</option>
                <option>Vizianagaram</option>
            </select>
            <select>
                <option>Select School</option>
                <option>Engineering</option>
                <option>Management</option>
                <option>Applied Sciences</option>
            </select>
            <select>
                <option>Select Course</option>
                <option>Computer Science</option>
                <option>Business Administration</option>
                <option>Civil Engineering</option>
            </select>
            <button type="submit">Search Programs</button>
        </form>
    </div>

    <div class="sdg-box-main">
        <!-- Sidebar -->
        <aside class="sdg-sidebar">
            <div class="sdg-left-card">
                <div class="left-card-title">Latest Happenings</div>
                <ul class="happs-list">
                    <?php foreach ($happenings as $h): ?>
                        <li><?php echo htmlspecialchars($h); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="sdg-left-card">
                <div class="left-card-title">Centurion at a Glance</div>
                <ul class="glimpses-list">
                    <?php foreach ($glimpses as $g): ?>
                        <li><?php echo htmlspecialchars($g); ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="glimpses-img-wrap">
                    <img class="glimpses-img" src="<?php echo htmlspecialchars($glimpses_img); ?>"
                        alt="Centurion Glimpses">
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <section class="sdg-content-main">
            <div class="sdg-content-body">
                <?php
                echo (!empty($main_content))
                    ? $main_content
                    : "<p style='color:#6c757d; font-size:1.1rem; text-align:center; padding:2px 0;'>Content for SDG-1 will be updated soon. Stay tuned for comprehensive information about our poverty eradication initiatives.</p>";
                ?>

                <!-- Projects Section -->
                <div class="project-list">
                    <h2>Projects -<?php echo $sdg_number; ?> & section</h2>
                    <?php if ($projects): ?>
                        <?php foreach ($projects as $proj): ?>
                            <div class="project-card">
                                <h3>
                                    <a class="project-title-link" href="../project/project_view.php?id=<?= $proj['id'] ?>">
                                        <?= htmlspecialchars($proj['project_title']) ?>
                                    </a>
                                </h3>
                                <?php if (!empty($proj['short_description'])): ?>
                                    <p><?= htmlspecialchars($proj['short_description']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color:#777;">No projects added yet for this SDG.</p>
                    <?php endif; ?>
                </div>
        </section>
    </div>
</div>

<script>
    // Keep all your previous JS from tabs, sidebar, form animations
</script>

<?php include_once("../../includes/footer.php"); ?>