<?php
session_start();
require_once("../config/db.php");

/* ---------------------------------------------
   AUTH
--------------------------------------------- */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_role = $_SESSION['role'] ?? '';
if (!in_array($user_role, ['group_admin', 'super_admin'])) {
    echo "<h2 style='color:red;text-align:center;margin-top:50px;'>🚫 Access Denied. Group Admins or Super Admins only.</h2>";
    exit;
}

/* ---------------------------------------------
   CONSTANTS & HELPERS
--------------------------------------------- */
define('IMG_DIR', realpath(__DIR__ . "/../public/images"));
define('PDF_DIR', realpath(__DIR__ . "/../public/files"));
if (!is_dir(IMG_DIR)) { @mkdir(IMG_DIR, 0775, true); }
if (!is_dir(PDF_DIR)) { @mkdir(PDF_DIR, 0775, true); }

function safe_filename($name) {
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = preg_replace("/[^a-zA-Z0-9_-]/", "_", $base);
    $ext  = preg_replace("/[^a-z0-9]/", "", $ext);
    if ($ext === '') return $base;
    return $base . "." . $ext;
}
function is_valid_image_mime($mime) {
    return in_array($mime, ['image/jpeg','image/png','image/gif','image/webp','image/jpg']);
}
function is_valid_pdf_mime($mime) {
    return $mime === 'application/pdf';
}

/* ---------------------------------------------
   INPUTS
--------------------------------------------- */
$rd_number = intval($_GET['no'] ?? 1);

/* ---------------------------------------------
   LOAD BASE PAGE (FALLBACK) + LATEST REVISION
--------------------------------------------- */
// Base page (title/content) as fallback
$stmt = $conn->prepare("SELECT * FROM rd_pages WHERE rd_number = ?");
$stmt->execute([$rd_number]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$page) {
    $page = ["title" => "R&D-$rd_number Page", "content" => "<p>Content not yet created.</p>"];
}

// Latest revision (any status), most recent first
$stmt = $conn->prepare("
    SELECT revision_data, status, created_at
    FROM rd_page_revisions
    WHERE rd_number = ?
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->execute([$rd_number]);
$latest_rev = $stmt->fetch(PDO::FETCH_ASSOC);

$cur_title = $page['title'];
$cur_content = $page['content'];
$cur_images = [];
$cur_pdfs   = [];

if ($latest_rev) {
    $rev = json_decode($latest_rev['revision_data'], true);
    if (is_array($rev)) {
        $cur_title   = $rev['title']   ?? $cur_title;
        $cur_content = $rev['content'] ?? $cur_content;
        $cur_images  = array_values(array_filter($rev['images'] ?? [], fn($v)=>is_string($v) && $v!==''));
        $cur_pdfs    = array_values(array_filter($rev['pdfs']   ?? [], fn($v)=>is_string($v) && $v!==''));
    }
}

/* ---------------------------------------------
   SAVE REVISION (with upload, delete, reorder)
--------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_revision'])) {
    $title   = trim($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';

    // Work on local copies so we can delete/reorder easily
    $working_images = $cur_images;
    $working_pdfs   = $cur_pdfs;

    // Upload IMAGES
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($tmp)) {
                $mime = @mime_content_type($tmp);
                if (!is_valid_image_mime($mime)) { continue; }
                $original = $_FILES['images']['name'][$i];
                $filename = time() . "_" . safe_filename($original);
                $dest = IMG_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmp, $dest)) {
                    $working_images[] = $filename;
                }
            }
        }
    }

    // Upload PDFs
    if (!empty($_FILES['pdfs']['name'][0])) {
        foreach ($_FILES['pdfs']['tmp_name'] as $i => $tmp) {
            if ($_FILES['pdfs']['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($tmp)) {
                $mime = @mime_content_type($tmp);
                if (!is_valid_pdf_mime($mime)) { continue; }
                $original = $_FILES['pdfs']['name'][$i];
                $filename = time() . "_" . safe_filename($original);
                $dest = PDF_DIR . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($tmp, $dest)) {
                    $working_pdfs[] = $filename;
                }
            }
        }
    }

    // Deletions (existing)
    $delete_images = $_POST['delete_images'] ?? [];
    $delete_pdfs   = $_POST['delete_pdfs'] ?? [];
    if ($delete_images) {
        $delete_images = array_map('basename', (array)$delete_images);
        $working_images = array_values(array_diff($working_images, $delete_images));
        // Optional: hard delete files from disk
        // foreach ($delete_images as $di) { $f = IMG_DIR . DIRECTORY_SEPARATOR . $di; if (is_file($f)) @unlink($f); }
    }
    if ($delete_pdfs) {
        $delete_pdfs = array_map('basename', (array)$delete_pdfs);
        $working_pdfs = array_values(array_diff($working_pdfs, $delete_pdfs));
        // Optional: hard delete files from disk
        // foreach ($delete_pdfs as $dp) { $f = PDF_DIR . DIRECTORY_SEPARATOR . $dp; if (is_file($f)) @unlink($f); }
    }

    // Reordering: images
    if (!empty($_POST['image_order']) && is_array($_POST['image_order'])) {
        $ordered = [];
        foreach ($_POST['image_order'] as $img) {
            $img = basename($img);
            if (in_array($img, $working_images, true)) $ordered[] = $img;
        }
        foreach ($working_images as $img) { if (!in_array($img, $ordered, true)) $ordered[] = $img; }
        $working_images = $ordered;
    }

    // Reordering: pdfs
    if (!empty($_POST['pdf_order']) && is_array($_POST['pdf_order'])) {
        $ordered = [];
        foreach ($_POST['pdf_order'] as $pf) {
            $pf = basename($pf);
            if (in_array($pf, $working_pdfs, true)) $ordered[] = $pf;
        }
        foreach ($working_pdfs as $pf) { if (!in_array($pf, $ordered, true)) $ordered[] = $pf; }
        $working_pdfs = $ordered;
    }

    // Build revision JSON
    $revision_data = json_encode([
        "title"   => $title !== '' ? $title : $cur_title,
        "content" => $content,
        "images"  => $working_images,
        "pdfs"    => $working_pdfs
    ], JSON_UNESCAPED_UNICODE);

    // Insert revision (status defaults to 'pending' in DB)
    $stmt = $conn->prepare("INSERT INTO rd_page_revisions (rd_number, revision_data, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$rd_number, $revision_data, $_SESSION['user_id']]);

    header("Location: admin_rd_pages.php?no=$rd_number&success=1");
    exit;
}

/* ---------------------------------------------
   WORKING PAPERS (R&D-6)
--------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_paper']) && $rd_number == 6) {
    $department  = trim($_POST['department']);
    $paper_title = trim($_POST['paper_title']);
    $authors     = trim($_POST['authors'] ?? '');
    $pdf         = $_FILES['pdf'] ?? null;

    if ($pdf && $pdf['error'] === UPLOAD_ERR_OK && is_uploaded_file($pdf['tmp_name'])) {
        $mime = @mime_content_type($pdf['tmp_name']);
        if (is_valid_pdf_mime($mime)) {
            $filename = time() . "_" . safe_filename($pdf['name']);
            $path_rel = "public/files/" . $filename;
            $dest     = __DIR__ . "/../" . $path_rel;
            if (move_uploaded_file($pdf['tmp_name'], $dest)) {
                $stmt = $conn->prepare("INSERT INTO working_papers (department, title, authors, pdf_path, status, created_by) 
                                        VALUES (?, ?, ?, ?, 'pending', ?)");
                $stmt->execute([$department, $paper_title, $authors, $path_rel, $_SESSION['user_id']]);
                header("Location: admin_rd_pages.php?no=$rd_number&paper_uploaded=1");
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status']) && $rd_number == 6 && $user_role === 'super_admin') {
    $paper_id   = intval($_POST['paper_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    if ($paper_id > 0 && in_array($new_status, ['approved','rejected'])) {
        $stmt = $conn->prepare("UPDATE working_papers SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $paper_id]);
    }
    header("Location: admin_rd_pages.php?no=$rd_number&status_changed=1");
    exit;
}

// fetch working papers if R&D-6
$papers = [];
$departments = [];
if ($rd_number == 6) {
    $stmt = $conn->query("SELECT * FROM working_papers ORDER BY department, created_at DESC");
    $papers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($papers as $p) {
        $departments[$p['department']][] = $p;
    }
}

/* ---------------------------------------------
   PATENTS (R&D-12)
--------------------------------------------- */
// controlled list of patent categories
$PATENT_TYPES = [
    'Patent Publications',
    'Copy Right Certificate',
    'Published Patent, Copyright & Design',
    'Design Granting',
    'Design Accepted Certificate',
    'Patent Grant Certificate'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_patent']) && $rd_number == 12) {
    $patent_type       = trim($_POST['patent_type'] ?? '');
    $patent_title      = trim($_POST['patent_title'] ?? '');
    $app_number        = trim($_POST['application_number'] ?? '');
    $inventors         = trim($_POST['inventors'] ?? '');
    $filing_date       = trim($_POST['filing_date'] ?? ''); // YYYY-MM-DD (optional)
    $assignee          = trim($_POST['assignee'] ?? '');    // optional
    $pdf               = $_FILES['pdf'] ?? null;

    if (!in_array($patent_type, $PATENT_TYPES, true)) {
        header("Location: admin_rd_pages.php?no=$rd_number&patent_error=badtype");
        exit;
    }

    if ($pdf && $pdf['error'] === UPLOAD_ERR_OK && is_uploaded_file($pdf['tmp_name'])) {
        $mime = @mime_content_type($pdf['tmp_name']);
        if (is_valid_pdf_mime($mime)) {
            $filename = time() . "_" . safe_filename($pdf['name']);
            $path_rel = "public/files/" . $filename;
            $dest     = __DIR__ . "/../" . $path_rel;
            if (move_uploaded_file($pdf['tmp_name'], $dest)) {
                $stmt = $conn->prepare("
                    INSERT INTO patents
                        (patent_type, title, application_number, inventors, assignee, filing_date, pdf_path, status, created_by)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, 'pending', ?)
                ");
                $filing_date_db = ($filing_date !== '') ? $filing_date : null;
                $stmt->execute([$patent_type, $patent_title, $app_number, $inventors, $assignee, $filing_date_db, $path_rel, $_SESSION['user_id']]);
                header("Location: admin_rd_pages.php?no=$rd_number&patent_uploaded=1");
                exit;
            }
        }
    }
    header("Location: admin_rd_pages.php?no=$rd_number&patent_error=upload");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_patent_status']) && $rd_number == 12 && $user_role === 'super_admin') {
    $patent_id  = intval($_POST['patent_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    if ($patent_id > 0 && in_array($new_status, ['approved','rejected'])) {
        $stmt = $conn->prepare("UPDATE patents SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $patent_id]);
    }
    header("Location: admin_rd_pages.php?no=$rd_number&patent_status_changed=1");
    exit;
}

// fetch patents if R&D-12
$patents = [];
$patents_by_type = [];
if ($rd_number == 12) {
    $stmt = $conn->query("SELECT * FROM patents ORDER BY patent_type, created_at DESC");
    $patents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($patents as $pt) {
        $patents_by_type[$pt['patent_type']][] = $pt;
    }
}

/* ---------------------------------------------
   ISSUES (R&D-18)
--------------------------------------------- */
// Issues categories
$ISSUE_TYPES = [
    'Current Issues',
    'Archive'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_issue']) && $rd_number == 18) {
    $issue_type    = trim($_POST['issue_type'] ?? '');
    $volume        = trim($_POST['volume'] ?? '');
    $number        = trim($_POST['number'] ?? '');
    $title         = trim($_POST['title'] ?? '');
    $authors       = trim($_POST['authors'] ?? '');
    $published_date = trim($_POST['published_date'] ?? ''); // YYYY-MM-DD (optional)
    $is_special    = isset($_POST['is_special']) ? 1 : 0;
    $special_title = trim($_POST['special_title'] ?? '');
    $pdf           = $_FILES['pdf'] ?? null;

    if (!in_array($issue_type, $ISSUE_TYPES, true)) {
        header("Location: admin_rd_pages.php?no=$rd_number&issue_error=badtype");
        exit;
    }

    if ($pdf && $pdf['error'] === UPLOAD_ERR_OK && is_uploaded_file($pdf['tmp_name'])) {
        $mime = @mime_content_type($pdf['tmp_name']);
        if (is_valid_pdf_mime($mime)) {
            $filename = time() . "_" . safe_filename($pdf['name']);
            $path_rel = "public/files/" . $filename;
            $dest     = __DIR__ . "/../" . $path_rel;
            if (move_uploaded_file($pdf['tmp_name'], $dest)) {
                $stmt = $conn->prepare("
                    INSERT INTO issues
                        (issue_type, volume, number, title, authors, published_date, is_special, special_title, pdf_path, status, created_by)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
                ");
                $published_date_db = ($published_date !== '') ? $published_date : null;
                $stmt->execute([$issue_type, $volume, $number, $title, $authors, $published_date_db, $is_special, $special_title, $path_rel, $_SESSION['user_id']]);
                header("Location: admin_rd_pages.php?no=$rd_number&issue_uploaded=1");
                exit;
            }
        }
    }
    header("Location: admin_rd_pages.php?no=$rd_number&issue_error=upload");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_issue_status']) && $rd_number == 18 && $user_role === 'super_admin') {
    $issue_id   = intval($_POST['issue_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    if ($issue_id > 0 && in_array($new_status, ['approved','rejected'])) {
        $stmt = $conn->prepare("UPDATE issues SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $issue_id]);
    }
    header("Location: admin_rd_pages.php?no=$rd_number&issue_status_changed=1");
    exit;
}

// fetch issues if R&D-18
$issues = [];
$issues_by_type = [];
if ($rd_number == 18) {
    $stmt = $conn->query("SELECT * FROM issues ORDER BY issue_type, volume DESC, number DESC, created_at DESC");
    $issues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($issues as $issue) {
        $issues_by_type[$issue['issue_type']][] = $issue;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit R&D Page</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- jQuery UI for sortable -->
<script src="https://code.jquery.com/ui/1.13.1/jquery-ui.min.js"></script>

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#f5f6fa;color:#333;line-height:1.6}
.header{background:#6a1b9a;color:#fff;padding:14px 20px;position:sticky;top:0;z-index:100;box-shadow:0 2px 10px rgba(0,0,0,.1)}
.header h2{font-size:1.2rem}
.notice{padding:10px 14px;margin:10px 20px;border-left:4px solid #28a745;background:#e9f9ef;color:#145c2e;border-radius:6px}
.notice.err{border-left-color:#dc3545;background:#fdebec;color:#7f1d1d}
.container{display:flex;gap:0;min-height:calc(100vh - 60px)}
.editor{flex:1;background:#fff;padding:22px;border-right:1px solid #e9ecef;overflow:auto}
.preview{flex:1;background:#fafafa;padding:22px;overflow:auto;position:sticky;top:60px;height:calc(100vh - 60px)}
.section-title{font-weight:800;color:#2c3e50;margin-bottom:12px;border-bottom:2px solid #6a1b9a;padding-bottom:6px}
.form-group{margin-bottom:16px}
label{display:block;font-weight:700;margin-bottom:6px;color:#495057}
input[type=text],input[type=date],select,textarea{width:100%;padding:12px;border:2px solid #e9ecef;border-radius:10px;font-size:14px;background:#fff}
input[type=file]{width:100%}
input:focus,textarea:focus,select:focus{outline:none;border-color:#6a1b9a;box-shadow:0 0 0 3px rgba(106,27,154,.08)}
.btn{background:linear-gradient(135deg,#6a1b9a,#8e24aa);color:#fff;padding:10px 16px;border:none;border-radius:10px;cursor:pointer;font-weight:700;font-size:14px;box-shadow:0 4px 14px rgba(106,27,154,.2);transition:.2s}
.btn:hover{transform:translateY(-1px)}
.btn-danger{background:#dc3545}
.btn-approve{background:#2e7d32}
.btn-reject{background:#c62828}
.flex-row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.file-input{position:relative;display:flex;align-items:center;justify-content:center;background:#f8f9fa;border:2px dashed #6a1b9a;border-radius:10px;padding:16px;text-align:center;width:100%;cursor:pointer}
.file-input:hover{background:#f0e6ff}
.file-input input[type=file]{position:absolute;opacity:0;width:100%;height:100%;cursor:pointer}
.preview-box{background:#fff;border:1px solid #e9ecef;border-radius:12px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,.06)}
.preview-box h1{color:#6a1b9a;margin-bottom:8px}
.images-list,.pdfs-list{display:flex;flex-wrap:wrap;gap:12px}
.image-item,.pdf-item{position:relative;border:1px solid #e9ecef;background:#fff;border-radius:10px;box-shadow:0 1px 8px rgba(0,0,0,.08)}
.image-item{width:160px}
.image-item img{width:100%;height:120px;object-fit:cover;display:block;border-top-left-radius:10px;border-top-right-radius:10px}
.item-body{padding:8px;display:flex;align-items:center;gap:8px}
.handle{cursor:move;font-size:12px;opacity:.7;margin-left:auto}
.item-actions{position:absolute;top:6px;right:6px;display:flex;gap:6px}
.item-actions button{border:none;border-radius:8px;padding:6px 8px;background:#dc3545;color:#fff;font-weight:700;cursor:pointer}
.item-actions button:hover{opacity:.9}
.pdf-item{display:flex;align-items:center;gap:10px;padding:10px 12px}
.pdf-icon{width:28px;height:28px;border-radius:6px;background:#6a1b9a;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800}
.pdf-name{max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.small{font-size:12px;color:#6c757d}
.cke{border:2px solid #e9ecef !important;border-radius:10px !important}
.cke_top{border-bottom:1px solid #e9ecef !important;background:#f8f9fa !important}
.accordion-item{margin-bottom:10px;border:1px solid #e9ecef;border-radius:8px;background:#fff}
.accordion-header{padding:12px 14px;font-weight:700;cursor:pointer}
.accordion-body{display:none;padding:12px 14px;border-top:1px solid #e9ecef}
@media(max-width:1024px){.container{flex-direction:column}.preview{position:static;height:auto}}
</style>
</head>
<body>

<div class="header">
  <h2>R&D Page Editor — R&D-<?php echo htmlspecialchars($rd_number); ?></h2>
</div>

<?php if (!empty($_GET['success'])): ?>
<div class="notice">✅ Revision submitted for review!</div>
<?php endif; ?>
<?php if (!empty($_GET['paper_uploaded'])): ?>
<div class="notice">📄 Working Paper uploaded (awaiting approval)!</div>
<?php endif; ?>
<?php if (!empty($_GET['status_changed'])): ?>
<div class="notice">🔄 Paper status updated!</div>
<?php endif; ?>
<?php if (!empty($_GET['patent_uploaded'])): ?>
<div class="notice">🧠 Patent/Copyright/Design record uploaded (awaiting approval)!</div>
<?php endif; ?>
<?php if (!empty($_GET['patent_status_changed'])): ?>
<div class="notice">🔄 Patent/Copyright/Design status updated!</div>
<?php endif; ?>
<?php if (!empty($_GET['issue_uploaded'])): ?>
<div class="notice">📚 Issue uploaded (awaiting approval)!</div>
<?php endif; ?>
<?php if (!empty($_GET['issue_status_changed'])): ?>
<div class="notice">🔄 Issue status updated!</div>
<?php endif; ?>
<?php if (!empty($_GET['issue_error'])): ?>
<div class="notice err">⚠️ Could not upload issue. Check file type and fields.</div>
<?php endif; ?>

<div class="container">

  <!-- EDITOR -->
  <div class="editor">
    <h3 class="section-title">✏️ Edit Page</h3>
    <form method="post" enctype="multipart/form-data" id="rdForm"
          onsubmit="CKEDITOR.instances.content.updateElement();">

      <div class="form-group">
        <label>Page Title</label>
        <input type="text" name="title" id="titleInput" value="<?php echo htmlspecialchars($cur_title); ?>" placeholder="Enter page title...">
      </div>

      <div class="form-group">
        <label>Page Content</label>
        <textarea name="content" id="content" rows="12"><?php echo htmlspecialchars($cur_content); ?></textarea>
      </div>

      <div class="form-group">
        <label>Upload Images (JPG, PNG, GIF, WEBP)</label>
        <div class="file-input">
          <input type="file" name="images[]" multiple accept="image/*" onchange="previewNewImages(this)">
          <div>📸 Click or drop images here</div>
        </div>
        <div class="small">Tip: New uploads will show in preview; existing images are listed below (drag to reorder, delete to remove).</div>
      </div>

      <div class="form-group">
        <label>Upload PDFs</label>
        <div class="file-input">
          <input type="file" name="pdfs[]" multiple accept="application/pdf" onchange="previewNewPDFs(this)">
          <div>📄 Click or drop PDFs here</div>
        </div>
      </div>

      <!-- EXISTING IMAGES -->
      <div class="form-group">
        <label>Current Images (Drag to reorder)</label>
        <div class="images-list" id="imageSortable">
          <?php foreach ($cur_images as $img): ?>
            <div class="image-item" data-file="<?php echo htmlspecialchars($img); ?>">
              <div class="item-actions">
                <button type="button" onclick="removeExistingImage('<?php echo htmlspecialchars($img); ?>')">Delete</button>
              </div>
              <img src="../public/images/<?php echo htmlspecialchars($img); ?>" alt="">
              <div class="item-body">
                <span class="small"><?php echo htmlspecialchars($img); ?></span>
                <span class="handle">↕</span>
              </div>
              <input type="hidden" name="image_order[]" value="<?php echo htmlspecialchars($img); ?>">
            </div>
          <?php endforeach; ?>
        </div>
        <div id="imageDeleteBucket"></div>
      </div>

      <!-- EXISTING PDFs -->
      <div class="form-group">
        <label>Current PDFs (Drag to reorder)</label>
        <div class="pdfs-list" id="pdfSortable">
          <?php foreach ($cur_pdfs as $pf): ?>
            <div class="pdf-item" data-file="<?php echo htmlspecialchars($pf); ?>">
              <div class="pdf-icon">PDF</div>
              <a class="pdf-name" target="_blank" href="../public/files/<?php echo htmlspecialchars($pf); ?>" title="<?php echo htmlspecialchars($pf); ?>">
                <?php echo htmlspecialchars($pf); ?>
              </a>
              <span class="handle">↕</span>
              <div class="item-actions" style="position:static;margin-left:6px;">
                <button type="button" onclick="removeExistingPDF('<?php echo htmlspecialchars($pf); ?>')">Delete</button>
              </div>
              <input type="hidden" name="pdf_order[]" value="<?php echo htmlspecialchars($pf); ?>">
            </div>
          <?php endforeach; ?>
        </div>
        <div id="pdfDeleteBucket"></div>
      </div>

      <div class="form-group">
        <button type="submit" name="save_revision" class="btn">💾 Save & Send for Approval</button>
      </div>
    </form>

    <!-- R&D-6: Working Papers -->
    <?php if ($rd_number == 6): ?>
      <hr style="margin:22px 0">
      <h3 class="section-title">📂 Upload New Working Paper</h3>
      <form method="post" enctype="multipart/form-data">
        <div class="form-group">
          <label>Department</label>
          <select name="department" required>
            <option value="Civil Engineering">Civil Engineering</option>
            <option value="Computer Science & Engineering">Computer Science & Engineering</option>
            <option value="Mechanical Engineering">Mechanical Engineering</option>
            <option value="Electronics & Communication Engineering">Electronics & Communication Engineering</option>
            <option value="Electrical & Electronics Engineering">Electrical & Electronics Engineering</option>
            <option value="Management">Management</option>
            <option value="Basic Science & Humanities">Basic Science & Humanities</option>
            <option value="Physics">Physics</option>
          </select>
        </div>
        <div class="form-group">
          <label>Paper Title</label>
          <input type="text" name="paper_title" required>
        </div>
        <div class="form-group">
          <label>Authors</label>
          <input type="text" name="authors" placeholder="Author names, separated by commas">
        </div>
        <div class="form-group">
          <label>Upload PDF</label>
          <input type="file" name="pdf" accept="application/pdf" required>
        </div>
        <button type="submit" name="upload_paper" class="btn">📤 Upload</button>
      </form>
    <?php endif; ?>

    <!-- R&D-12: Patents/Copyright/Design -->
    <?php if ($rd_number == 12): ?>
      <hr style="margin:22px 0">
      <h3 class="section-title">🧾 Add New Patent / Copyright / Design</h3>
      <form method="post" enctype="multipart/form-data">
        <div class="form-group">
          <label>Type</label>
          <select name="patent_type" required>
            <option value="Patent Publications">Patent Publications</option>
            <option value="Copy Right Certificate">Copy Right Certificate</option>
            <option value="Published Patent, Copyright & Design">Published Patent, Copyright & Design</option>
            <option value="Design Granting">Design Granting</option>
            <option value="Design Accepted Certificate">Design Accepted Certificate</option>
            <option value="Patent Grant Certificate">Patent Grant Certificate</option>
          </select>
        </div>
        <div class="form-group">
          <label>Title</label>
          <input type="text" name="patent_title" required>
        </div>
        <div class="form-group">
          <label>Application / Publication Number</label>
          <input type="text" name="application_number" placeholder="e.g., 2024XXXXXXX">
        </div>
        <div class="form-group">
          <label>Inventors / Authors</label>
          <input type="text" name="inventors" placeholder="Names, separated by commas">
        </div>
        <div class="form-group">
          <label>Assignee / Institution (optional)</label>
          <input type="text" name="assignee" placeholder="e.g., Your University / Company">
        </div>
        <div class="form-group">
          <label>Filing / Publication Date (optional)</label>
          <input type="date" name="filing_date">
        </div>
        <div class="form-group">
          <label>Upload Certificate / Document (PDF)</label>
          <input type="file" name="pdf" accept="application/pdf" required>
        </div>
        <button type="submit" name="upload_patent" class="btn">📤 Upload</button>
      </form>
    <?php endif; ?>

    <!-- R&D-18: Issues -->
    <?php if ($rd_number == 18): ?>
      <hr style="margin:22px 0">
      <h3 class="section-title">📚 Add New Issue</h3>
      <form method="post" enctype="multipart/form-data">
        <div class="form-group">
          <label>Issue Type</label>
          <select name="issue_type" required>
            <option value="Current Issues">Current Issues</option>
            <option value="Archive">Archive</option>
          </select>
        </div>
        <div class="form-group">
          <label>Volume</label>
          <input type="text" name="volume" required placeholder="e.g., 13">
        </div>
        <div class="form-group">
          <label>Number</label>
          <input type="text" name="number" required placeholder="e.g., 1">
        </div>
        <div class="form-group">
          <label>Title</label>
          <input type="text" name="title" required placeholder="e.g., Special Issue on AI">
        </div>
        <div class="form-group">
          <label>Authors/Editors</label>
          <input type="text" name="authors" placeholder="Editor/Author names, separated by commas">
        </div>
        <div class="form-group">
          <label>Publication Date (optional)</label>
          <input type="date" name="published_date">
        </div>
        <div class="form-group">
          <label>
            <input type="checkbox" name="is_special" value="1" onchange="toggleSpecialTitle(this)">
            Special Issue
          </label>
        </div>
        <div class="form-group" id="specialTitleGroup" style="display:none">
          <label>Special Issue Title (optional)</label>
          <input type="text" name="special_title" placeholder="e.g., Special issue on Artificial Intelligence">
        </div>
        <div class="form-group">
          <label>Upload Issue PDF</label>
          <input type="file" name="pdf" accept="application/pdf" required>
        </div>
        <button type="submit" name="upload_issue" class="btn">📤 Upload</button>
      </form>
    <?php endif; ?>
  </div>

  <!-- PREVIEW -->
  <div class="preview">
    <h3 class="section-title">👁 Live Preview</h3>
    <div class="preview-box" id="livePreview">
      <h1 id="previewTitle"><?php echo htmlspecialchars($cur_title ?: "Page title will appear here..."); ?></h1>
      <div id="previewContent"><?php echo $cur_content ?: "<em>Page content will appear here...</em>"; ?></div>

      <h4 style="margin-top:14px">Images</h4>
      <div class="images-list" id="previewImages">
        <?php foreach ($cur_images as $img): ?>
          <div class="image-item" data-file="<?php echo htmlspecialchars($img); ?>">
            <div class="item-actions">
              <button type="button" onclick="removeExistingImage('<?php echo htmlspecialchars($img); ?>')">Delete</button>
            </div>
            <img src="../public/images/<?php echo htmlspecialchars($img); ?>" alt="">
            <div class="item-body">
              <span class="small"><?php echo htmlspecialchars($img); ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <h4 style="margin-top:14px">PDFs</h4>
      <div class="pdfs-list" id="previewPDFs">
        <?php foreach ($cur_pdfs as $pf): ?>
          <div class="pdf-item" data-file="<?php echo htmlspecialchars($pf); ?>">
            <div class="pdf-icon">PDF</div>
            <a class="pdf-name" target="_blank" href="../public/files/<?php echo htmlspecialchars($pf); ?>" title="<?php echo htmlspecialchars($pf); ?>">
              <?php echo htmlspecialchars($pf); ?>
            </a>
            <div class="item-actions" style="position:static;margin-left:6px;">
              <button type="button" onclick="removeExistingPDF('<?php echo htmlspecialchars($pf); ?>')">Delete</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($rd_number == 6 && !empty($departments)): ?>
      <h3 class="section-title" style="margin-top:22px">📑 Working Papers (All)</h3>
      <div class="accordion">
        <?php foreach ($departments as $dept => $items): ?>
          <div class="accordion-item">
            <div class="accordion-header" onclick="toggleAccordion(this)">
              <?php echo htmlspecialchars($dept); ?>
            </div>
            <div class="accordion-body">
              <ul style="margin-left:16px">
                <?php foreach ($items as $paper): ?>
                  <li style="margin:6px 0">
                    📄 <?php echo htmlspecialchars($paper['title']); ?>
                    <?php if(!empty($paper['authors'])): ?>
                      (<?php echo htmlspecialchars($paper['authors']); ?>)
                    <?php endif; ?>
                    <strong> — [<?php echo ucfirst($paper['status']); ?>]</strong>
                    <?php if ($paper['status'] === 'approved'): ?>
                      <a href="../<?php echo htmlspecialchars($paper['pdf_path']); ?>" target="_blank">🔗 View</a>
                    <?php endif; ?>

                    <?php if ($user_role === 'super_admin' && $paper['status'] === 'pending'): ?>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="paper_id" value="<?php echo (int)$paper['id']; ?>">
                        <input type="hidden" name="new_status" value="">
                        <button type="submit" name="change_status" value="1" class="btn btn-approve" onclick="this.form.new_status.value='approved'">✅ Approve</button>
                        <button type="submit" name="change_status" value="1" class="btn btn-reject" onclick="this.form.new_status.value='rejected'">❌ Reject</button>
                      </form>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($rd_number == 12 && !empty($patents_by_type)): ?>
      <h3 class="section-title" style="margin-top:22px">🧾 Patents / Copyright / Design (All)</h3>
      <div class="accordion">
        <?php foreach ($patents_by_type as $ptype => $items): ?>
          <div class="accordion-item">
            <div class="accordion-header" onclick="toggleAccordion(this)">
              <?php echo htmlspecialchars($ptype); ?>
            </div>
            <div class="accordion-body">
              <ul style="margin-left:16px">
                <?php foreach ($items as $pat): ?>
                  <li style="margin:6px 0">
                    🗂 <?php echo htmlspecialchars($pat['title']); ?>
                    <?php if (!empty($pat['application_number'])): ?>
                      — <span class="small">[<?php echo htmlspecialchars($pat['application_number']); ?>]</span>
                    <?php endif; ?>
                    <?php if (!empty($pat['inventors'])): ?>
                      <span class="small"> (<?php echo htmlspecialchars($pat['inventors']); ?>)</span>
                    <?php endif; ?>
                    <strong> — [<?php echo ucfirst($pat['status']); ?>]</strong>

                    <?php if ($pat['status'] === 'approved'): ?>
                      <a href="../<?php echo htmlspecialchars($pat['pdf_path']); ?>" target="_blank">🔗 View</a>
                    <?php endif; ?>

                    <?php if (!empty($pat['filing_date'])): ?>
                      <span class="small"> — <?php echo htmlspecialchars($pat['filing_date']); ?></span>
                    <?php endif; ?>

                    <?php if ($user_role === 'super_admin' && $pat['status'] === 'pending'): ?>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="patent_id" value="<?php echo (int)$pat['id']; ?>">
                        <input type="hidden" name="new_status" value="">
                        <button type="submit" name="change_patent_status" value="1" class="btn btn-approve" onclick="this.form.new_status.value='approved'">✅ Approve</button>
                        <button type="submit" name="change_patent_status" value="1" class="btn btn-reject" onclick="this.form.new_status.value='rejected'">❌ Reject</button>
                      </form>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($rd_number == 18 && !empty($issues_by_type)): ?>
      <h3 class="section-title" style="margin-top:22px">📚 Issues (All)</h3>
      <div class="accordion">
        <?php foreach ($issues_by_type as $itype => $items): ?>
          <div class="accordion-item">
            <div class="accordion-header" onclick="toggleAccordion(this)">
              <?php echo htmlspecialchars($itype); ?>
            </div>
            <div class="accordion-body">
              <ul style="margin-left:16px">
                <?php foreach ($items as $issue): ?>
                  <li style="margin:6px 0">
                    📖 Vol <?php echo htmlspecialchars($issue['volume']); ?> No <?php echo htmlspecialchars($issue['number']); ?>:
                    <?php echo htmlspecialchars($issue['title']); ?>
                    <?php if ($issue['is_special'] && !empty($issue['special_title'])): ?>
                      <span class="small">(<?php echo htmlspecialchars($issue['special_title']); ?>)</span>
                    <?php endif; ?>
                    <?php if(!empty($issue['authors'])): ?>
                      <span class="small"> — <?php echo htmlspecialchars($issue['authors']); ?></span>
                    <?php endif; ?>
                    <strong> — [<?php echo ucfirst($issue['status']); ?>]</strong>
                    <?php if (!empty($issue['published_date'])): ?>
                      <span class="small"> — <?php echo htmlspecialchars($issue['published_date']); ?></span>
                    <?php endif; ?>

                    <?php if ($issue['status'] === 'approved'): ?>
                      <a href="../<?php echo htmlspecialchars($issue['pdf_path']); ?>" target="_blank">🔗 View</a>
                    <?php endif; ?>

                    <?php if ($user_role === 'super_admin' && $issue['status'] === 'pending'): ?>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="issue_id" value="<?php echo (int)$issue['id']; ?>">
                        <input type="hidden" name="new_status" value="">
                        <button type="submit" name="change_issue_status" value="1" class="btn btn-approve" onclick="this.form.new_status.value='approved'">✅ Approve</button>
                        <button type="submit" name="change_issue_status" value="1" class="btn btn-reject" onclick="this.form.new_status.value='rejected'">❌ Reject</button>
                      </form>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
// CKEditor
CKEDITOR.replace('content', { height: 300, removePlugins:'elementspath', resize_enabled:false });
CKEDITOR.instances.content?.on('change', function() {
  document.getElementById('previewContent').innerHTML = CKEDITOR.instances.content.getData() || "<em>Page content will appear here...</em>";
});

// Title live update
$("#titleInput").on("input", function(){
  const t = $(this).val().trim();
  $("#previewTitle").text(t || "Page title will appear here...");
});

// Sortable (Images)
$("#imageSortable").sortable({
  items: ".image-item",
  handle: ".handle, img",
  update: function(){
    $("#imageSortable .image-item").each(function(){
      $(this).find("input[name='image_order[]']").remove();
      $(this).append(`<input type="hidden" name="image_order[]" value="${$(this).data('file')}">`);
    });
    rebuildPreviewImagesFromEditor();
  }
});

// Sortable (PDFs)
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

// New uploads: IMAGES (preview only)
function previewNewImages(input) {
  const box = document.getElementById("previewImages");
  box.querySelectorAll('.new-image').forEach(n => n.remove());
  for (let file of input.files) {
    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(e){
        const wrap = document.createElement("div");
        wrap.className = "image-item new-image";
        wrap.innerHTML = `<img src="${e.target.result}" alt=""><div class="item-body"><span class="small">${escapeHTML(file.name)}</span></div>`;
        box.appendChild(wrap);
      };
      reader.readAsDataURL(file);
    }
  }
}

// New uploads: PDFs (preview only)
function previewNewPDFs(input) {
  const box = document.getElementById("previewPDFs");
  box.querySelectorAll('.new-pdf').forEach(n => n.remove());
  for (let file of input.files) {
    if (file.type === 'application/pdf') {
      const wrap = document.createElement("div");
      wrap.className = "pdf-item new-pdf";
      wrap.innerHTML = `<div class="pdf-icon">PDF</div><span class="pdf-name" title="${escapeHTML(file.name)}">${escapeHTML(file.name)}</span>`;
      box.appendChild(wrap);
    }
  }
}

// Delete existing image
function removeExistingImage(filename){
  filename = filename.split('/').pop();
  $("#imageDeleteBucket").append(`<input type="hidden" name="delete_images[]" value="${escapeAttr(filename)}">`);
  $(`#imageSortable .image-item[data-file='${cssEscape(filename)}']`).remove();
  $(`#previewImages .image-item[data-file='${cssEscape(filename)}']`).remove();
}

// Delete existing PDF
function removeExistingPDF(filename){
  filename = filename.split('/').pop();
  $("#pdfDeleteBucket").append(`<input type="hidden" name="delete_pdfs[]" value="${escapeAttr(filename)}">`);
  $(`#pdfSortable .pdf-item[data-file='${cssEscape(filename)}']`).remove();
  $(`#previewPDFs .pdf-item[data-file='${cssEscape(filename)}']`).remove();
}

// Rebuild preview (images) from editor order
function rebuildPreviewImagesFromEditor(){
  const names = [];
  $("#imageSortable .image-item").each(function(){ names.push($(this).data('file')); });
  const prev = $("#previewImages");
  prev.find(".image-item").not(".new-image").remove();
  names.forEach(n=>{
    prev.append(`
      <div class="image-item" data-file="${escapeAttr(n)}">
        <div class="item-actions"><button type="button" onclick="removeExistingImage('${jsQuote(n)}')">Delete</button></div>
        <img src="../public/images/${escapeAttr(n)}" alt="">
        <div class="item-body"><span class="small">${escapeHTML(n)}</span></div>
      </div>
    `);
  });
}

// Rebuild preview (PDFs) from editor order
function rebuildPreviewPDFsFromEditor(){
  const names = [];
  $("#pdfSortable .pdf-item").each(function(){ names.push($(this).data('file')); });
  const prev = $("#previewPDFs");
  prev.find(".pdf-item").not(".new-pdf").remove();
  names.forEach(n=>{
    prev.append(`
      <div class="pdf-item" data-file="${escapeAttr(n)}">
        <div class="pdf-icon">PDF</div>
        <a class="pdf-name" target="_blank" href="../public/files/${escapeAttr(n)}" title="${escapeAttr(n)}">${escapeHTML(n)}</a>
        <div class="item-actions" style="position:static;margin-left:6px;">
          <button type="button" onclick="removeExistingPDF('${jsQuote(n)}')">Delete</button>
        </div>
      </div>
    `);
  });
}

// Toggle special title field for issues
function toggleSpecialTitle(checkbox) {
  document.getElementById('specialTitleGroup').style.display = checkbox.checked ? 'block' : 'none';
}

// Accordion
function toggleAccordion(headerEl){
  const body = headerEl.nextElementSibling;
  body.style.display = (body.style.display === "none" || body.style.display === "" ? "block" : "none");
}

// Utilities
function cssEscape(s){ return String(s).replace(/["\\'#.:]/g, "\\$&"); }
function escapeHTML(s){ return String(s).replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }
function escapeAttr(s){ return escapeHTML(s).replace(/`/g,"&#96;"); }
function jsQuote(s){ return String(s).replace(/\\/g,'\\\\').replace(/'/g,"\\'"); }
</script>
</body>
</html>