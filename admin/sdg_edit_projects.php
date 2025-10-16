<?php
session_start();
require_once("../config/db.php");

// --- Only logged-in users ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- Safe constants ---
define('IMG_DIR', realpath(__DIR__ . "/../public/images"));
define('PDF_DIR', realpath(__DIR__ . "/../public/files"));
if (!is_dir(IMG_DIR)) { @mkdir(IMG_DIR, 0775, true); }
if (!is_dir(PDF_DIR)) { @mkdir(PDF_DIR, 0775, true); }

// --- Helpers ---
function safe_filename($name) {
    // Keep extension, sanitize basename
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

// --- Get SDG number ---
$sdg_number = intval($_GET['no'] ?? 1);

// --- Create "Add New Project" ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_new_project'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM sdg_projects WHERE sdg_number = ?");
    $stmt->execute([$sdg_number]);
    $count = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

    $new_title = "SDG-$sdg_number." . ($count + 1) . " Project";
    $stmt = $conn->prepare("INSERT INTO sdg_projects (sdg_number, project_title, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$sdg_number, $new_title, $_SESSION['user_id']]);

    $new_id = $conn->lastInsertId();
    header("Location: sdg_edit_projects.php?no=$sdg_number&project_id=$new_id");
    exit;
}

// --- Fetch projects for SDG ---
$stmt = $conn->prepare("SELECT * FROM sdg_projects WHERE sdg_number = ? ORDER BY id ASC");
$stmt->execute([$sdg_number]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Current project ---
$project_id = $_GET['project_id'] ?? null;
$project = null;
if ($project_id) {
    foreach ($projects as $p) { if ($p['id'] == $project_id) { $project = $p; break; } }
}
if (!$project && count($projects)) $project = end($projects);

// If no projects exist yet, show friendly page
if (!$project) {
    ?>
    <!DOCTYPE html>
    <html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit SDG Project</title></head><body style="font-family:system-ui,Segoe UI">
    <h2>No projects found for SDG-<?php echo htmlspecialchars($sdg_number); ?>.</h2>
    <form method="post"><button type="submit" name="add_new_project">➕ Create First Project</button></form>
    </body></html>
    <?php
    exit;
}

// --- Decode details -> split into title/description/images/pdfs ---
$details = !empty($project['details']) ? json_decode($project['details'], true) : [];
$title = "";
$description = "";
$images = []; // array of filenames
$pdfs = [];   // array of filenames

if (!empty($details) && is_array($details)) {
    foreach ($details as $block) {
        if (($block['type'] ?? '') === 'title')         { $title = $block['text'] ?? ""; }
        if (($block['type'] ?? '') === 'details')       { $description = $block['text'] ?? ""; }
        if (($block['type'] ?? '') === 'image' && !empty($block['name'])) { $images[] = $block['name']; }
        if (($block['type'] ?? '') === 'pdf'   && !empty($block['name'])) { $pdfs[] = $block['name']; }
    }
}

// --- Handle Save ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_project'])) {

    // Base fields
    $new_title = trim($_POST['title'] ?? '');
    $new_description = $_POST['description'] ?? '';

    // Work on local copies so we can reorder/delete cleanly
    $current_images = $images;
    $current_pdfs   = $pdfs;

    // --- Upload IMAGES ---
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($tmpName);
                if (!is_valid_image_mime($mime)) { continue; }
                $original = $_FILES['images']['name'][$key];
                $filename = time() . "_" . safe_filename($original);
                $target = IMG_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmpName, $target)) {
                    $current_images[] = $filename;
                }
            }
        }
    }

    // --- Upload PDFs ---
    if (!empty($_FILES['pdfs']['name'][0])) {
        foreach ($_FILES['pdfs']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['pdfs']['error'][$key] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($tmpName);
                if (!is_valid_pdf_mime($mime)) { continue; }
                $original = $_FILES['pdfs']['name'][$key];
                $filename = time() . "_" . safe_filename($original);
                $target = PDF_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmpName, $target)) {
                    $current_pdfs[] = $filename;
                }
            }
        }
    }

    // --- Deletions (from preview buttons) ---
    // These come as arrays of filenames to remove from lists
    $delete_images = $_POST['delete_images'] ?? [];
    $delete_pdfs   = $_POST['delete_pdfs'] ?? [];
    if (!empty($delete_images)) {
        $current_images = array_values(array_diff($current_images, $delete_images));
        // OPTIONAL: delete files from disk (careful):
        // foreach ($delete_images as $di) { $f = IMG_DIR . DIRECTORY_SEPARATOR . basename($di); if (is_file($f)) @unlink($f); }
    }
    if (!empty($delete_pdfs)) {
        $current_pdfs = array_values(array_diff($current_pdfs, $delete_pdfs));
        // OPTIONAL: delete files from disk (careful):
        // foreach ($delete_pdfs as $dp) { $f = PDF_DIR . DIRECTORY_SEPARATOR . basename($dp); if (is_file($f)) @unlink($f); }
    }

    // --- Reordering ---
    // We trust only items that still exist in the current arrays
    if (!empty($_POST['image_order']) && is_array($_POST['image_order'])) {
        $ordered = [];
        foreach ($_POST['image_order'] as $img) {
            $img = basename($img);
            if (in_array($img, $current_images, true)) $ordered[] = $img;
        }
        // Keep any not listed (edge case) at the end in original order
        foreach ($current_images as $img) { if (!in_array($img, $ordered, true)) $ordered[] = $img; }
        $current_images = $ordered;
    }
    if (!empty($_POST['pdf_order']) && is_array($_POST['pdf_order'])) {
        $ordered = [];
        foreach ($_POST['pdf_order'] as $pf) {
            $pf = basename($pf);
            if (in_array($pf, $current_pdfs, true)) $ordered[] = $pf;
        }
        foreach ($current_pdfs as $pf) { if (!in_array($pf, $ordered, true)) $ordered[] = $pf; }
        $current_pdfs = $ordered;
    }

    // --- Prepare JSON details ---
    $new_details = [];
    if ($new_title !== "")      $new_details[] = ["type" => "title", "text" => $new_title];
    if ($new_description !== "")$new_details[] = ["type" => "details", "text" => $new_description];

    foreach ($current_images as $img) { $new_details[] = ["type" => "image", "name" => basename($img)]; }
    foreach ($current_pdfs as $pf)   { $new_details[] = ["type" => "pdf",   "name" => basename($pf)];   }

    // --- Insert revision (same behavior as before) ---
    $stmt = $conn->prepare("INSERT INTO sdg_project_revisions (project_id, revision_data, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$project['id'], json_encode($new_details, JSON_UNESCAPED_UNICODE), $_SESSION['user_id']]);

    header("Location: sdg_edit_projects.php?no=$sdg_number&project_id={$project['id']}&success=1");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit SDG Project</title>
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#f8f9fa;color:#333;line-height:1.6}
.header{background:#6a1b9a;color:#fff;padding:15px 20px;position:sticky;top:0;z-index:100;box-shadow:0 2px 10px rgba(0,0,0,.1)}
.header h2{font-size:1.5rem}
.success-message{background:#d4edda;color:#155724;padding:12px 20px;border-left:4px solid #28a745}
.project-navigation{background:#fff;padding:15px 20px;border-bottom:1px solid #e9ecef;box-shadow:0 1px 3px rgba(0,0,0,.06)}
.project-list{display:flex;align-items:center;flex-wrap:wrap;gap:12px}
.project-list a{text-decoration:none;color:#6a1b9a;font-weight:600;padding:8px 12px;border-radius:20px;border:1px solid transparent;transition:.2s}
.project-list a:hover{background:#f8f5ff;border-color:#6a1b9a}
.project-list a.active{background:#6a1b9a;color:#fff;box-shadow:0 2px 5px rgba(106,27,154,.3)}
.btn{background:linear-gradient(135deg,#6a1b9a,#8e24aa);color:#fff;padding:10px 16px;border:none;border-radius:10px;cursor:pointer;font-weight:700;font-size:14px;box-shadow:0 4px 14px rgba(106,27,154,.2);transition:.2s}
.btn:hover{transform:translateY(-1px)}
.btn:active{transform:none}
.btn-add{background:linear-gradient(135deg,#28a745,#20c997);box-shadow:0 4px 15px rgba(40,167,69,.2)}
.main-container{display:flex;min-height:calc(100vh - 140px)}
.editor-section{flex:1;background:#fff;padding:24px;border-right:1px solid #e9ecef;overflow-y:auto;max-height:calc(100vh - 140px)}
.preview-section{flex:1;background:#f8f9fa;padding:24px;overflow-y:auto;max-height:calc(100vh - 140px);position:sticky;top:140px}
.section-title{font-size:1.1rem;color:#2c3e50;margin:0 0 16px;padding-bottom:10px;border-bottom:2px solid #6a1b9a;position:sticky;top:0;background:inherit;z-index:10}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-weight:700;color:#495057;margin-bottom:8px;font-size:.95rem}
.form-control{width:100%;padding:12px;border:2px solid #e9ecef;border-radius:10px;font-size:14px;background:#fff}
.form-control:focus{outline:none;border-color:#6a1b9a;box-shadow:0 0 0 3px rgba(106,27,154,.08)}
.file-input{position:relative;display:flex;align-items:center;justify-content:center;background:#f8f9fa;border:2px dashed #6a1b9a;border-radius:10px;padding:16px;text-align:center;width:100%;cursor:pointer}
.file-input:hover{background:#f0e6ff}
.file-input input[type=file]{position:absolute;opacity:0;width:100%;height:100%;cursor:pointer}
.preview-box{background:#fff;border:1px solid #e9ecef;border-radius:12px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,.06)}
.preview-box h2{color:#2c3e50;margin-bottom:10px;font-size:1.6rem}
.preview-content{margin-bottom:16px}
.images-preview,.pdfs-preview{display:flex;flex-wrap:wrap;gap:12px;margin-top:10px}
.image-item,.pdf-item{position:relative;border-radius:10px;overflow:hidden;box-shadow:0 1px 8px rgba(0,0,0,.08);background:#fff;border:1px solid #e9ecef}
.image-item{width:160px}
.image-item img{width:100%;height:120px;object-fit:cover;display:block}
.item-actions{position:absolute;top:6px;right:6px;display:flex;gap:6px}
.item-actions button{border:none;border-radius:8px;padding:6px 8px;background:#dc3545;color:#fff;font-weight:700;cursor:pointer}
.item-actions button:hover{opacity:.9}
.pdf-item{display:flex;align-items:center;gap:10px;padding:12px 14px}
.pdf-icon{width:28px;height:28px;border-radius:6px;background:#6a1b9a;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800}
.pdf-name{max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.handle{cursor:move;font-size:12px;opacity:.7;margin-left:auto}
.cke{border:2px solid #e9ecef !important;border-radius:10px !important}
.cke_top{border-bottom:1px solid #e9ecef !important;background:#f8f9fa !important}
@media (max-width:1024px){.main-container{flex-direction:column}.preview-section{position:static;max-height:none}}
</style>
</head>
<body>

<div class="header">
  <h2>Edit SDG Project (SDG-<?php echo htmlspecialchars($sdg_number); ?>)</h2>
</div>

<?php if (!empty($_GET['success'])): ?>
<div class="success-message">✅ Project changes submitted for review!</div>
<?php endif; ?>

<div class="project-navigation">
  <div class="project-list">
    <?php foreach ($projects as $p): ?>
      <a href="sdg_edit_projects.php?no=<?php echo $sdg_number; ?>&project_id=<?php echo $p['id']; ?>"
         <?php echo ($p['id']==$project['id']?'class="active"':''); ?>>
         <?php echo htmlspecialchars($p['project_title']); ?>
      </a>
    <?php endforeach; ?>
    <form method="post" style="display:inline;">
      <input type="hidden" name="sdg_number" value="<?php echo $sdg_number; ?>">
      <button type="submit" name="add_new_project" class="btn btn-add">➕ Add New Project</button>
    </form>
  </div>
</div>

<div class="main-container">
  <!-- LEFT: Editor -->
  <div class="editor-section">
    <h3 class="section-title">✏️ Edit Project</h3>
    <form method="post" enctype="multipart/form-data" id="projectForm"
          onsubmit="CKEDITOR.instances.description.updateElement();">
      <input type="hidden" name="sdg_number" value="<?php echo $sdg_number; ?>">

      <div class="form-group">
        <button type="submit" name="save_project" class="btn">💾 Save & Send for Review</button>
      </div>

      <div class="form-group">
        <label for="titleInput">Project Title</label>
        <input type="text" name="title" id="titleInput" class="form-control"
               value="<?php echo htmlspecialchars($title); ?>" placeholder="Enter project title...">
      </div>

      <div class="form-group">
        <label for="description">Project Description</label>
        <textarea name="description" id="description" rows="10" class="form-control"><?php
            echo htmlspecialchars($description);
        ?></textarea>
      </div>

      <div class="form-group">
        <label>Upload Images (JPG, PNG, GIF, WEBP)</label>
        <div class="file-input">
          <input type="file" name="images[]" multiple accept="image/*" onchange="previewNewImages(this)">
          <div>📸 Click or drop images here</div>
        </div>
      </div>

      <div class="form-group">
        <label>Upload PDFs</label>
        <div class="file-input">
          <input type="file" name="pdfs[]" multiple accept="application/pdf" onchange="previewNewPDFs(this)">
          <div>📄 Click or drop PDFs here</div>
        </div>
      </div>

      <div class="form-group">
        <label>Current Images (Drag to reorder):</label>
        <div class="images-preview" id="imageSortable">
          <?php foreach ($images as $img): ?>
            <div class="image-item" data-file="<?php echo htmlspecialchars($img); ?>">
              <img src="../public/images/<?php echo htmlspecialchars($img); ?>" alt="">
              <div class="item-actions">
                <button type="button" onclick="removeExistingImage('<?php echo htmlspecialchars($img); ?>', this)">Delete</button>
              </div>
              <input type="hidden" name="image_order[]" value="<?php echo htmlspecialchars($img); ?>">
            </div>
          <?php endforeach; ?>
        </div>
        <!-- deletions accumulate here -->
        <div id="imageDeleteBucket"></div>
      </div>

      <div class="form-group">
        <label>Current PDFs (Drag to reorder):</label>
        <div class="pdfs-preview" id="pdfSortable">
          <?php foreach ($pdfs as $pf): ?>
            <div class="pdf-item" data-file="<?php echo htmlspecialchars($pf); ?>">
              <div class="pdf-icon">PDF</div>
              <a href="../public/files/<?php echo htmlspecialchars($pf); ?>" target="_blank" class="pdf-name"
                 title="<?php echo htmlspecialchars($pf); ?>"><?php echo htmlspecialchars($pf); ?></a>
              <span class="handle">↕</span>
              <div class="item-actions" style="position:static;margin-left:6px;">
                <button type="button" onclick="removeExistingPDF('<?php echo htmlspecialchars($pf); ?>', this)">Delete</button>
              </div>
              <input type="hidden" name="pdf_order[]" value="<?php echo htmlspecialchars($pf); ?>">
            </div>
          <?php endforeach; ?>
        </div>
        <div id="pdfDeleteBucket"></div>
      </div>
    </form>
  </div>

  <!-- RIGHT: Live Preview -->
  <div class="preview-section">
    <h3 class="section-title">👀 Live Preview</h3>
    <div class="preview-box" id="livePreview">
      <h2 id="previewTitle"><?php echo htmlspecialchars($title ?: "Project Title will appear here..."); ?></h2>
      <div class="preview-content" id="previewDescription">
        <?php echo $description ?: "<em>Project description will appear here...</em>"; ?>
      </div>

      <h4 style="margin-top:8px">Images</h4>
      <div class="images-preview" id="previewImages">
        <?php foreach ($images as $img): ?>
          <div class="image-item" data-file="<?php echo htmlspecialchars($img); ?>">
            <img src="../public/images/<?php echo htmlspecialchars($img); ?>" alt="">
            <div class="item-actions">
              <button type="button" onclick="removeExistingImage('<?php echo htmlspecialchars($img); ?>', this)">Delete</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <h4 style="margin-top:16px">PDFs</h4>
      <div class="pdfs-preview" id="previewPDFs">
        <?php foreach ($pdfs as $pf): ?>
          <div class="pdf-item" data-file="<?php echo htmlspecialchars($pf); ?>">
            <div class="pdf-icon">PDF</div>
            <a href="../public/files/<?php echo htmlspecialchars($pf); ?>" target="_blank" class="pdf-name"
               title="<?php echo htmlspecialchars($pf); ?>"><?php echo htmlspecialchars($pf); ?></a>
            <div class="item-actions" style="position:static;margin-left:6px;">
              <button type="button" onclick="removeExistingPDF('<?php echo htmlspecialchars($pf); ?>', this)">Delete</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>
</div>

<!-- libs -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- jQuery UI only for sortable -->
<script src="https://code.jquery.com/ui/1.13.1/jquery-ui.min.js"></script>
<script>
  // CKEditor init
  CKEDITOR.replace('description', { height: 300, removePlugins:'elementspath', resize_enabled:false });

  // Sync description to preview
  function syncDesc() {
      const html = CKEDITOR.instances.description.getData();
      document.getElementById("previewDescription").innerHTML = html || "<em>Project description will appear here...</em>";
  }
  CKEDITOR.instances.description.on('change', syncDesc);
  CKEDITOR.instances.description.on('key', () => setTimeout(syncDesc, 80));

  // Title live update
  $("#titleInput").on("input", function(){
      const t = $(this).val().trim();
      $("#previewTitle").text(t || "Project Title will appear here...");
  });

  // Sortable for images
  $("#imageSortable").sortable({
      items: ".image-item",
      handle: "img",
      update: function(){
          // re-write hidden inputs order after drag
          $("#imageSortable .image-item").each(function(){
              $(this).find("input[name='image_order[]']").remove();
              $(this).append(`<input type="hidden" name="image_order[]" value="${$(this).data('file')}">`);
          });
          // reflect same order in preview
          rebuildPreviewImagesFromEditor();
      }
  });

  // Sortable for PDFs
  $("#pdfSortable").sortable({
      items: ".pdf-item",
      handle: ".handle",
      update: function(){
          $("#pdfSortable .pdf-item").each(function(){
              $(this).find("input[name='pdf_order[]']").remove();
              $(this).append(`<input type="hidden" name="pdf_order[]" value="${$(this).data('file')}">`);
          });
          rebuildPreviewPDFsFromEditor();
      }
  });

  // --- New uploads: IMAGES preview (only in preview panel) ---
  function previewNewImages(input) {
      const previewBox = document.getElementById("previewImages");
      // Remove previous 'new' previews
      previewBox.querySelectorAll('.new-image').forEach(n => n.remove());

      for (let file of input.files) {
          if (file.type.startsWith('image/')) {
              const reader = new FileReader();
              reader.onload = function(e){
                  const wrap = document.createElement("div");
                  wrap.className = "image-item new-image";
                  wrap.innerHTML = `<img src="${e.target.result}" alt="">`;
                  previewBox.appendChild(wrap);
              };
              reader.readAsDataURL(file);
          }
      }
  }

  // --- New uploads: PDFs preview (filename list in preview) ---
  function previewNewPDFs(input) {
      const box = document.getElementById("previewPDFs");
      box.querySelectorAll('.new-pdf').forEach(n => n.remove());
      for (let file of input.files) {
          if (file.type === 'application/pdf') {
              const wrap = document.createElement("div");
              wrap.className = "pdf-item new-pdf";
              wrap.innerHTML = `<div class="pdf-icon">PDF</div><span class="pdf-name" title="${file.name}">${file.name}</span>`;
              box.appendChild(wrap);
          }
      }
  }

  // Delete existing image (from both editor list and preview); adds hidden delete input
  function removeExistingImage(filename, btn){
      filename = filename.split('/').pop();
      // mark for delete
      $("#imageDeleteBucket").append(`<input type="hidden" name="delete_images[]" value="${filename}">`);
      // remove from editor block
      $(`#imageSortable .image-item[data-file='${cssEscape(filename)}']`).remove();
      // remove from preview block
      $(`#previewImages .image-item[data-file='${cssEscape(filename)}']`).remove();
  }

  // Delete existing PDF
  function removeExistingPDF(filename, btn){
      filename = filename.split('/').pop();
      $("#pdfDeleteBucket").append(`<input type="hidden" name="delete_pdfs[]" value="${filename}">`);
      $(`#pdfSortable .pdf-item[data-file='${cssEscape(filename)}']`).remove();
      $(`#previewPDFs .pdf-item[data-file='${cssEscape(filename)}']`).remove();
  }

  // Rebuild preview images according to editor order
  function rebuildPreviewImagesFromEditor(){
      const names = [];
      $("#imageSortable .image-item").each(function(){ names.push($(this).data('file')); });
      const prev = $("#previewImages");
      // remove only existing (non-new) previews and rebuild
      prev.find(".image-item").not(".new-image").remove();
      names.forEach(n=>{
          prev.append(`
            <div class="image-item" data-file="${htmlEscape(n)}">
              <img src="../public/images/${htmlEscape(n)}" alt="">
              <div class="item-actions"><button type="button" onclick="removeExistingImage('${jsQuote(n)}', this)">Delete</button></div>
            </div>
          `);
      });
  }

  // Rebuild preview PDFs according to editor order
  function rebuildPreviewPDFsFromEditor(){
      const names = [];
      $("#pdfSortable .pdf-item").each(function(){ names.push($(this).data('file')); });
      const prev = $("#previewPDFs");
      prev.find(".pdf-item").not(".new-pdf").remove();
      names.forEach(n=>{
          prev.append(`
            <div class="pdf-item" data-file="${htmlEscape(n)}">
              <div class="pdf-icon">PDF</div>
              <a class="pdf-name" target="_blank" href="../public/files/${htmlEscape(n)}" title="${htmlEscape(n)}">${htmlEscape(n)}</a>
              <div class="item-actions" style="position:static;margin-left:6px;">
                <button type="button" onclick="removeExistingPDF('${jsQuote(n)}', this)">Delete</button>
              </div>
            </div>
          `);
      });
  }

  // Utilities to avoid selector/HTML issues
  function cssEscape(s){
      return s.replace(/["\\'#.:]/g, "\\$&");
  }
  function htmlEscape(s){
      return String(s).replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
  }
  function jsQuote(s){
      return String(s).replace(/\\/g,'\\\\').replace(/'/g,"\\'");
  }

  // Auto-save stub (console only)
  let autoSaveTimeout;
  function triggerAutoSave(){
      clearTimeout(autoSaveTimeout);
      autoSaveTimeout = setTimeout(()=>console.log("Auto-save (stub)"), 1200);
  }
  $("#titleInput").on("input", triggerAutoSave);
  // CKEditor change already wired

</script>
</body>
</html>
