<?php
// group_admin/sdg_edit.php
require_once("../config/db.php");

$sdg_number = intval($_GET['no'] ?? 1);

// ---- Fetch latest approved SDG page ----
$stmt = $conn->prepare("SELECT * FROM sdg_pages WHERE sdg_number=?");
$stmt->execute([$sdg_number]);
$sdg = $stmt->fetch(PDO::FETCH_ASSOC);

$title = $sdg['title'] ?? "SDG-$sdg_number";
$banner_dbname = $sdg['banner_image'] ?? "";
$banner_fs_path = "../public/images/" . $banner_dbname;
$banner_image = (!empty($banner_dbname) && is_file($banner_fs_path))
    ? "/cutmodisha/public/images/" . $banner_dbname
    : "/cutmodisha/public/images/default-banner.png";

$main_content = $sdg['main_content'] ?? "";

// ---- Parse sections ----
function parse_sections_from_html($html) {
    $out = [];
    if ($html && preg_match_all('/<h2>(.*?)<\/h2>\s*<p>(.*?)<\/p>/si', $html, $m, PREG_SET_ORDER)) {
        foreach ($m as $match) {
            $heading = trim(strip_tags($match[1]));
            $content_html = preg_replace('/<br\s*\/?>/i', "\n", $match[2]);
            $content = trim(strip_tags($content_html));
            $out[] = ['heading'=>$heading, 'content'=>$content];
        }
    }
    if (empty($out)) $out = [['heading'=>'', 'content'=>'']];
    return $out;
}
$sections = parse_sections_from_html($main_content);

// ---- Sidebar data ----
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

// ---- Handle Save Request ----
$status_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_changes'])) {
    $title = trim($_POST['title']);
    $heads = $_POST['section_heading'] ?? [];
    $conts = $_POST['section_content'] ?? [];

    // --- Handle banner upload ---
    $banner_newname = $banner_dbname; // default keep old
    if (!empty($_FILES['banner_image']['name'])) {
        $upload_dir = "../public/images/";
        $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {
            $banner_newname = "sdg_banner_" . $sdg_number . "_" . time() . "." . $ext;
            $target_path = $upload_dir . $banner_newname;
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $target_path)) {
                // success
            } else {
                $status_msg = "<div class='alert error'>❌ Failed to upload banner image</div>";
            }
        }
    }

    // --- Rebuild sections ---
    $section_html = "";
    $count = max(count($heads), count($conts));
    for ($i=0; $i<$count; $i++) {
        $h = isset($heads[$i]) ? trim($heads[$i]) : '';
        $c = isset($conts[$i]) ? trim($conts[$i]) : '';
        if ($h !== '' || $c !== '') {
            $safe_h = htmlspecialchars($h, ENT_QUOTES, 'UTF-8');
            $safe_c = nl2br(htmlspecialchars($c, ENT_QUOTES, 'UTF-8'));
            $section_html .= "<h2>{$safe_h}</h2><p>{$safe_c}</p>";
        }
    }

    // Insert request into sdg_requests (pending approval)
    $q = "INSERT INTO sdg_requests (sdg_number, title, banner_image, main_content, requested_by, status) 
          VALUES (?, ?, ?, ?, ?, ?)";
    $ok = $conn->prepare($q)->execute([
        $sdg_number,
        $title,
        $banner_newname,
        $section_html,
        "group_admin",   // TODO: Replace with session username
        "pending"
    ]);

    if ($ok) {
        $status_msg = "<div class='alert success'>✅ Request submitted for final admin approval</div>";
        $sections = parse_sections_from_html($section_html);
        $banner_dbname = $banner_newname;
        $banner_image = "/cutmodisha/public/images/" . $banner_dbname;
    } else {
        $status_msg = "<div class='alert error'>❌ Failed to submit request</div>";
    }
}
?>
<?php include_once("../includes/header.php"); ?>
<style>
* { box-sizing: border-box; }

body { 
    background: #f5f7fa; 
    font-family: 'Segoe UI', Arial, sans-serif;
    margin: 0;
    line-height: 1.6;
}

.sdg-main-wrap { 
    max-width: 1300px; 
    margin: 30px auto 40px; 
    padding: 0 20px;
}

/* Banner Section */
.sdg-banner-block { 
    border-radius: 15px 15px 0 0; 
    overflow: hidden; 
    position: relative;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    border: 2px solid #fff;
}

.sdg-banner-img { 
    width: 100%; 
    height: 200px; 
    object-fit: cover; 
    filter: brightness(0.75) saturate(1.1);
    transition: all 0.3s ease;
}

.sdg-banner-img:hover {
    filter: brightness(0.8) saturate(1.2);
}

.sdg-banner-title { 
    position: absolute; 
    left: 0; 
    right: 0; 
    top: 50px; 
    color: #fff; 
    font-size: 2.5rem; 
    font-weight: 700; 
    text-align: center; 
    text-shadow: 0 3px 15px rgba(0,0,0,0.7);
}

.sdg-banner-title input { 
    background: rgba(255,255,255,0.9); 
    border-radius: 8px; 
    border: 2px solid rgba(255,255,255,0.3); 
    font-size: 1em; 
    padding: 8px 15px;
    color: #333;
    font-weight: 600;
    text-align: center;
    width: 80%; 
    outline: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
}

.sdg-banner-title input:focus {
    background: #fff;
    border-color: #007bff;
    transform: scale(1.02);
}

.banner-upload { 
    position: absolute; 
    bottom: 15px; 
    right: 15px; 
    background: rgba(255,255,255,0.95); 
    padding: 10px 15px; 
    border-radius: 8px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    font-size: 0.9rem;
    font-weight: 500;
}

.banner-upload input { 
    font-size: 0.85rem; 
    margin-left: 8px;
}

/* Flow Strip */
.sdg-flow-strip { 
    display: flex; 
    width: 100%; 
    height: 6px; 
}

.sdg-flow-color { 
    flex: 1; 
    transition: all 0.3s ease;
}

/* Main Content Box */
.sdg-box-main { 
    display: flex; 
    background: #fff; 
    border-radius: 0 0 15px 15px; 
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    border: 2px solid #fff;
    border-top: none;
    min-height: 500px;
}

/* Sidebar */
.sdg-sidebar { 
    flex: 0 0 300px; 
    max-width: 300px; 
    background: #f8f9fa; 
    padding: 25px 20px;
    border-right: 1px solid #e9ecef;
}

.sdg-left-card { 
    background: #fff; 
    border-radius: 10px; 
    margin-bottom: 20px; 
    padding: 20px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    border: 1px solid #e9ecef;
}

.happs-list, .glimpses-list { 
    margin: 15px 0 0 0;
    padding: 0; 
    list-style: none;
}

.happs-list li, .glimpses-list li { 
    margin-bottom: 8px; 
    font-size: 0.95rem;
    color: #555;
    padding: 5px 0;
    border-bottom: 1px solid #f1f3f4;
}

.happs-list li:last-child, .glimpses-list li:last-child {
    border-bottom: none;
}

.left-card-title { 
    font-weight: 600; 
    color: #333; 
    font-size: 1.1rem; 
    margin-bottom: 10px;
    text-align: center;
    padding-bottom: 10px;
    border-bottom: 2px solid #007bff;
}

.glimpses-img-wrap {
    text-align: center; 
    margin: 20px 0 0 0;
}

.glimpses-img { 
    max-width: 100%; 
    border-radius: 8px; 
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

/* Main Content Area */
.sdg-content-main { 
    flex: 1; 
    padding: 30px 35px 35px 35px; 
    min-width: 0;
}

.sdg-content-main h2 {
    color: #333;
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 25px;
    padding-bottom: 10px;
    border-bottom: 2px solid #007bff;
}

/* Section Editing */
.section-edit { 
    border: 2px solid #e9ecef; 
    background: #fff; 
    border-radius: 10px; 
    margin-bottom: 20px; 
    padding: 20px; 
    position: relative;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.section-edit:hover {
    border-color: #007bff;
    box-shadow: 0 5px 15px rgba(0,123,255,0.1);
}

.section-edit label { 
    display: block; 
    font-weight: 600; 
    margin-bottom: 8px;
    color: #333;
    font-size: 0.95rem;
}

.section-edit input, .section-edit textarea { 
    width: 100%; 
    padding: 12px 15px; 
    margin-bottom: 15px; 
    border-radius: 8px; 
    border: 2px solid #e9ecef;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    font-family: inherit;
}

.section-edit input:focus, .section-edit textarea:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
}

.section-edit textarea {
    resize: vertical;
    min-height: 100px;
}

.remove-btn { 
    position: absolute; 
    right: 15px; 
    top: 15px; 
    border: none; 
    background: #dc3545; 
    color: #fff;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    font-size: 18px; 
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.remove-btn:hover {
    background: #c82333;
    transform: scale(1.1);
}

/* Buttons */
.add-section-btn { 
    margin: 15px 0; 
    padding: 12px 25px; 
    background: #007bff; 
    color: #fff; 
    border: none; 
    border-radius: 8px; 
    cursor: pointer; 
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(0,123,255,0.3);
}

.add-section-btn:hover { 
    background: #0056b3;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,123,255,0.4);
}

.btn-save { 
    background: #28a745; 
    color: #fff; 
    border: none; 
    border-radius: 8px; 
    padding: 15px 35px; 
    margin-top: 25px; 
    font-size: 1.1rem; 
    font-weight: 600; 
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(40,167,69,0.3);
}

.btn-save:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40,167,69,0.4);
}

/* Alerts */
.alert {
    padding: 15px 20px; 
    margin-bottom: 20px; 
    border-radius: 8px;
    border: 1px solid transparent;
    font-weight: 500;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.success {
    background: #d4edda; 
    color: #155724;
    border-color: #c3e6cb;
}

.error {
    background: #f8d7da; 
    color: #721c24;
    border-color: #f5c6cb;
}

/* Responsive Design */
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
}

@media (max-width: 700px) { 
    .sdg-banner-title {
        font-size: 1.5rem;
        top: 30px;
    }
    
    .sdg-banner-title input {
        width: 90%;
        font-size: 0.9em;
        padding: 6px 12px;
    }
    
    .sdg-main-wrap {
        margin: 15px auto 25px;
        padding: 0 10px;
    }
    
    .sdg-content-main {
        padding: 20px 15px;
    }
    
    .section-edit {
        padding: 15px;
    }
    
    .banner-upload {
        bottom: 10px;
        right: 10px;
        padding: 8px 12px;
    }
}

@media (max-width: 480px) {
    .sdg-banner-title {
        font-size: 1.2rem;
        top: 25px;
    }
    
    .sdg-banner-img {
        height: 150px;
    }
    
    .btn-save {
        width: 100%;
        padding: 12px;
    }
    
    .add-section-btn {
        width: 100%;
    }
}

/* Simple animations */
.sdg-main-wrap {
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from { 
        opacity: 0; 
        transform: translateY(20px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}
</style>

<div class="sdg-main-wrap">
  <?php if (!empty($status_msg)) echo $status_msg; ?>

  <form id="sdgForm" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="save_changes" value="1">

    <div class="sdg-banner-block">
        <img id="bannerPreview" class="sdg-banner-img" src="<?php echo htmlspecialchars($banner_image); ?>" alt="Banner">
        <div class="sdg-banner-title">
            <input type="text" name="title" value="<?php echo htmlspecialchars($title); ?>" required placeholder="Enter SDG Title">
        </div>
        <div class="banner-upload">
            <label>📷 Change Banner: <input type="file" name="banner_image" accept="image/*" onchange="previewBanner(event)"></label>
        </div>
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
        <h2>📝 Edit Sections</h2>
        <div id="sectionsArea">
          <?php foreach ($sections as $sec): ?>
          <div class="section-edit">
            <button type="button" class="remove-btn" onclick="removeSection(this)" title="Remove Section">×</button>
            <label>📋 Section Heading:</label>
            <input type="text" name="section_heading[]" value="<?php echo htmlspecialchars($sec['heading']); ?>" placeholder="Enter section heading">
            <label>📄 Section Content:</label>
            <textarea name="section_content[]" rows="5" placeholder="Enter section content"><?php echo htmlspecialchars($sec['content']); ?></textarea>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="add-section-btn" onclick="addSection()">➕ Add New Section</button>
        <br>
        <button type="submit" class="btn-save">💾 Submit for Approval</button>
      </section>
    </div>
  </form>
</div>

<script>
function addSection(){
  const html = `
    <div class="section-edit">
      <button type="button" class="remove-btn" onclick="removeSection(this)" title="Remove Section">×</button>
      <label>📋 Section Heading:</label>
      <input type="text" name="section_heading[]" value="" placeholder="Enter section heading">
      <label>📄 Section Content:</label>
      <textarea name="section_content[]" rows="5" placeholder="Enter section content"></textarea>
    </div>
  `;
  document.getElementById('sectionsArea').insertAdjacentHTML('beforeend', html);
}
function removeSection(btn){
  const container = document.getElementById('sectionsArea');
  if (container.children.length > 1) {
    btn.parentElement.remove();
  }
}
function previewBanner(event){
  const file = event.target.files[0];
  if (file){
    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById('bannerPreview').src = e.target.result;
    }
    reader.readAsDataURL(file);
  }
}
</script>
<?php include_once("../includes/footer.php"); ?>