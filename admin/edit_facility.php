<?php
session_start();
require_once("../config/db.php");

// --- Only logged-in users ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- Constants for file uploads ---
define('IMG_DIR', realpath(__DIR__ . "/../public/images/facilities"));
define('PDF_DIR', realpath(__DIR__ . "/../public/files/facilities"));
if (!is_dir(IMG_DIR)) { @mkdir(IMG_DIR, 0775, true); }
if (!is_dir(PDF_DIR)) { @mkdir(PDF_DIR, 0775, true); }

// --- Helpers ---
function safe_filename($name) {
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = preg_replace("/[^a-zA-Z0-9_-]/", "_", $base);
    $ext = preg_replace("/[^a-zA-Z0-9]/", "", $ext);
    return $base . "." . $ext;
}
function is_valid_image_mime($mime) {
    return in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg']);
}
function is_valid_pdf_mime($mime) {
    return $mime === 'application/pdf';
}

// --- Facility category ---
$facility_no = intval($_GET['no'] ?? 1);

// --- Create new project ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_new_project'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM facilities_projects WHERE facility_no = ?");
    $stmt->execute([$facility_no]);
    $count = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

    $new_title = "Facility-$facility_no." . ($count + 1) . " Project";
    $stmt = $conn->prepare("INSERT INTO facilities_projects (facility_no, project_title, created_by, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$facility_no, $new_title, $_SESSION['user_id']]);

    $new_id = $conn->lastInsertId();
    header("Location: edit_facility.php?no=$facility_no&project_id=$new_id");
    exit;
}

// --- Fetch projects ---
$stmt = $conn->prepare("SELECT * FROM facilities_projects WHERE facility_no = ? ORDER BY id ASC");
$stmt->execute([$facility_no]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Current project ---
$project_id = $_GET['project_id'] ?? null;
$project = null;
if ($project_id) {
    foreach ($projects as $p) {
        if ($p['id'] == $project_id) { $project = $p; break; }
    }
}
if (!$project && count($projects)) $project = end($projects);

// If no projects
if (!$project) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head><meta charset="utf-8"><title>Edit Facility Project</title></head>
    <body style="font-family:sans-serif;background:#f4f4f9;text-align:center;padding:50px;">
        <h2>No facility projects found for Category-<?php echo htmlspecialchars($facility_no); ?>.</h2>
        <form method="post">
            <button type="submit" name="add_new_project" style="padding:10px 20px;background:#2c3e50;color:#fff;border:none;border-radius:6px;cursor:pointer;">➕ Create First Facility Project</button>
        </form>
    </body></html>
    <?php
    exit;
}

// --- Decode details ---
$details = !empty($project['details']) ? json_decode($project['details'], true) : [];
$title = "";
$description = "";
$images = [];
$pdfs = [];

if (!empty($details) && is_array($details)) {
    foreach ($details as $block) {
        if (($block['type'] ?? '') === 'title')   { $title = $block['text'] ?? ""; }
        if (($block['type'] ?? '') === 'details') { $description = $block['text'] ?? ""; }
        if (($block['type'] ?? '') === 'image')   { $images[] = $block['name']; }
        if (($block['type'] ?? '') === 'pdf')     { $pdfs[] = $block['name']; }
    }
}

// --- Save project (only if not approved yet) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_project'])) {
    if ($project['status'] === 'approved') {
        $_SESSION['error_message'] = "❌ This project is already approved. You cannot modify it.";
        header("Location: edit_facility.php?no=$facility_no&project_id={$project['id']}");
        exit;
    }

    $new_title = trim($_POST['title'] ?? '');
    $new_description = $_POST['description'] ?? '';

    $current_images = $images;
    $current_pdfs   = $pdfs;

    // Upload images
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($tmpName);
                if (!is_valid_image_mime($mime)) continue;
                $filename = time() . "_" . safe_filename($_FILES['images']['name'][$key]);
                $target = IMG_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmpName, $target)) $current_images[] = $filename;
            }
        }
    }

    // Upload PDFs
    if (!empty($_FILES['pdfs']['name'][0])) {
        foreach ($_FILES['pdfs']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['pdfs']['error'][$key] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($tmpName);
                if (!is_valid_pdf_mime($mime)) continue;
                $filename = time() . "_" . safe_filename($_FILES['pdfs']['name'][$key]);
                $target = PDF_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmpName, $target)) $current_pdfs[] = $filename;
            }
        }
    }

    // Deletions
    $delete_images = $_POST['delete_images'] ?? [];
    $delete_pdfs   = $_POST['delete_pdfs'] ?? [];

    foreach ($delete_images as $img) {
        $file_path = IMG_DIR . DIRECTORY_SEPARATOR . $img;
        if (file_exists($file_path)) unlink($file_path);
    }
    foreach ($delete_pdfs as $pdf) {
        $file_path = PDF_DIR . DIRECTORY_SEPARATOR . $pdf;
        if (file_exists($file_path)) unlink($file_path);
    }

    if (!empty($delete_images)) $current_images = array_values(array_diff($current_images, $delete_images));
    if (!empty($delete_pdfs))   $current_pdfs   = array_values(array_diff($current_pdfs, $delete_pdfs));

    // Build JSON
    $new_details = [];
    if ($new_title) $new_details[] = ["type"=>"title", "text"=>$new_title];
    if ($new_description) $new_details[] = ["type"=>"details", "text"=>$new_description];
    foreach ($current_images as $img) $new_details[] = ["type"=>"image", "name"=>$img];
    foreach ($current_pdfs as $pf) $new_details[] = ["type"=>"pdf", "name"=>$pf];

    // Update project & reset status to pending
    $stmt = $conn->prepare("UPDATE facilities_projects SET project_title=?, details=?, status='pending', updated_at=NOW() WHERE id=?");
    $stmt->execute([$new_title, json_encode($new_details, JSON_UNESCAPED_UNICODE), $project['id']]);

    $_SESSION['success_message'] = "✅ Project saved successfully! Status reset to pending for review.";
    header("Location: edit_facility.php?no=$facility_no&project_id={$project['id']}");
    exit;
}

// Show success/error messages if any
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Facility Project</title>
<script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
body { margin:0; font-family:'Segoe UI',sans-serif; background:#f4f6f9; }
header { background:#2c3e50; color:#fff; padding:1rem 2rem; position:sticky; top:0; z-index:1000; }
header h2 { margin:0; font-size:1.4rem; }
.container { display:flex; gap:20px; padding:20px; }
.editor, .preview { flex:1; background:#fff; padding:20px; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.editor h3, .preview h3 { margin-top:0; color:#2c3e50; }
input[type="text"], textarea, input[type="file"] { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:6px; }
button { background:#2c3e50; border:none; color:#fff; padding:10px 18px; border-radius:6px; cursor:pointer; transition:0.3s; }
button:hover { background:#1a252f; }
.file-list { display:flex; flex-wrap:wrap; gap:10px; }
.file-item { background:#fafafa; border:1px solid #ddd; padding:10px; border-radius:8px; text-align:center; position:relative; }
.file-item img { max-width:120px; border-radius:6px; }
.alert { padding: 12px; border-radius: 6px; margin-bottom: 15px; }
.alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.project-selector { margin-bottom: 20px; }
.project-selector select { padding: 8px; border-radius: 4px; }
.preview-content { font-size: 15px; line-height: 1.6; }
.preview-content img { max-width: 150px; margin: 5px; }
</style>
</head>
<body>
<header>
  <h2>Edit Facility Project - Category <?php echo htmlspecialchars($facility_no); ?> (Status: <?php echo htmlspecialchars($project['status']); ?>)</h2>
</header>

<div class="container">
  <div class="editor">
    <?php if (!empty($success_message)): ?>
      <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
      <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- Project Selector -->
    <div class="project-selector">
      <label for="project_selector">Select Project: </label>
      <select id="project_selector" onchange="if(this.value) window.location='edit_facility.php?no=<?php echo $facility_no; ?>&project_id='+this.value;">
        <?php foreach ($projects as $p): ?>
          <option value="<?php echo $p['id']; ?>" <?php echo $p['id'] == $project['id'] ? 'selected' : ''; ?>>
            <?php 
              $proj_title = $p['project_title'];
              if (strlen($proj_title) > 40) {
                  $proj_title = substr($proj_title, 0, 40) . '...';
              }
              echo htmlspecialchars($proj_title) . " (" . $p['status'] . ")";
            ?>
          </option>
        <?php endforeach; ?>
      </select>
      <form method="post" style="display:inline-block; margin-left: 15px;">
        <button type="submit" name="add_new_project">➕ Add New Project</button>
      </form>
    </div>

    <?php if ($project['status'] !== 'approved'): ?>
    <form method="post" enctype="multipart/form-data" id="editForm">
      <h3>Project Info</h3>
      <label>Title</label>
      <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($title); ?>" required oninput="updatePreview()">

      <label>Description</label>
      <textarea name="description" id="description"><?php echo htmlspecialchars($description); ?></textarea>
      <script>
        CKEDITOR.replace('description');
        CKEDITOR.instances.description.on('change', function() {
            document.getElementById('preview-description').innerHTML = CKEDITOR.instances.description.getData();
        });
      </script>

      <label>Upload Images</label>
      <input type="file" name="images[]" multiple accept="image/*" onchange="previewNewImages(this)">

      <?php if (!empty($images)): ?>
        <label>Current Images (Check to delete)</label>
        <div class="file-list" id="images-list">
          <?php foreach ($images as $img): ?>
            <div class="file-item">
              <img src="../public/images/facilities/<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($img); ?>">
              <div>
                <label><input type="checkbox" name="delete_images[]" value="<?php echo htmlspecialchars($img); ?>"> Delete</label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <label>Upload PDFs</label>
      <input type="file" name="pdfs[]" multiple accept="application/pdf">

      <?php if (!empty($pdfs)): ?>
        <label>Current PDFs (Check to delete)</label>
        <div class="file-list" id="pdfs-list">
          <?php foreach ($pdfs as $pf): ?>
            <div class="file-item">
              <a href="../public/files/facilities/<?php echo htmlspecialchars($pf); ?>" target="_blank">
                <?php 
                  $display_name = $pf;
                  if (strlen($display_name) > 20) {
                      $display_name = substr($display_name, 0, 20) . '...';
                  }
                  echo htmlspecialchars($display_name); 
                ?>
              </a>
              <div>
                <label><input type="checkbox" name="delete_pdfs[]" value="<?php echo htmlspecialchars($pf); ?>"> Delete</label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <button type="submit" name="save_project">💾 Save Project (Resets to Pending)</button>
    </form>
    <?php else: ?>
      <div class="alert alert-error">
        <p>This project has been approved by Super Admin. No further changes are allowed.</p>
        <?php if (!empty($project['reviewed_at'])): ?>
          <p>Reviewed on: <?php echo date('M j, Y g:i A', strtotime($project['reviewed_at'])); ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="preview">
    <h3>Live Preview</h3>
    <h4 id="preview-title"><?php echo htmlspecialchars($title); ?></h4>
    <div id="preview-description" class="preview-content"><?php echo $description; ?></div>

    <div id="preview-images">
      <?php if (!empty($images)): ?>
        <h4>Images:</h4>
        <?php foreach ($images as $img): ?>
          <img src="../public/images/facilities/<?php echo htmlspecialchars($img); ?>">
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div id="preview-pdfs">
      <?php if (!empty($pdfs)): ?>
        <h4>Documents:</h4>
        <?php foreach ($pdfs as $pf): ?>
          <p><a href="../public/files/facilities/<?php echo htmlspecialchars($pf); ?>" target="_blank"><?php echo htmlspecialchars($pf); ?></a></p>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function updatePreview() {
    document.getElementById('preview-title').textContent = document.getElementById('title').value;
}
function previewNewImages(input) {
    let previewDiv = document.getElementById('preview-images');
    previewDiv.innerHTML = "<h4>Images:</h4>";
    for (let file of input.files) {
        let reader = new FileReader();
        reader.onload = function(e) {
            let img = document.createElement("img");
            img.src = e.target.result;
            previewDiv.appendChild(img);
        };
        reader.readAsDataURL(file);
    }
}
</script>
</body>
</html>
