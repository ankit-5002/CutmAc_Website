<?php
// superadmin_placement_review.php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

// --- Placement Titles ---
$placement_titles = [
    1 => "Our Placement",
    2 => "Training",
    3 => "Student Verification",
    4 => "Job Readiness Training",
    5 => "Testimonials"
];

/* -----------------------------
   HANDLE APPROVAL / REJECTION
--------------------------------*/

// Approve
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'approve') {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE placement_projects 
        SET status = 'approved', reviewed_by=?, reviewed_at=NOW() 
        WHERE id=?");
    $stmt->execute([$_SESSION['user_id'], $id]);

    header("Location: superadmin_placement_review.php?id=" . $id);
    exit;
}

// Reject
if (isset($_POST['reject_reason'], $_POST['id'])) {
    $id = intval($_POST['id']);
    $reason = trim($_POST['reject_reason']);

    $stmt = $conn->prepare("UPDATE placement_projects
        SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() 
        WHERE id=?");
    $stmt->execute([$reason, $_SESSION['user_id'], $id]);

    header("Location: superadmin_placement_review.php?id=" . $id);
    exit;
}

/* -----------------------------
   FETCH PROJECT(S)
--------------------------------*/
$requests = [];

if (isset($_GET['id'])) {
    // Single project
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT pp.*, u.username 
        FROM placement_projects pp 
        LEFT JOIN users u ON pp.created_by = u.id 
        WHERE pp.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) $requests[] = $row;
} else {
    // All projects
    $stmt = $conn->prepare("SELECT pp.*, u.username 
        FROM placement_projects pp 
        LEFT JOIN users u ON pp.created_by = u.id 
        ORDER BY pp.created_at DESC");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Super Admin - Placement Review</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: #f8f9fa; }
        .container { margin-top: 40px; max-width: 1000px; }
        .card { margin-bottom: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        .card-header { background: #6a1b9a; color: #fff; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .btn-approve { background: green; color: #fff; }
        .btn-reject { background: red; color: #fff; }
        .preview-box { background:#fff; border:1px solid #ddd; border-radius:8px; padding:15px; margin-top:10px; }
        .preview-box img { max-width:100%; margin:5px 0; border:1px solid #ccc; border-radius:6px; }

        /* Modal */
        .modal-custom {
            display:none; 
            position:fixed; 
            top:0; left:0; width:100%; height:100%; 
            background:rgba(0,0,0,0.6); 
            justify-content:center; 
            align-items:center;
            z-index:1000;
        }
        .modal-content-custom {
            background:#fff;
            padding:2rem;
            border-radius:12px;
            max-width:500px;
            width:90%;
            text-align:center;
            box-shadow:0 10px 25px rgba(0,0,0,0.3);
        }
        .modal-content-custom textarea {
            width:100%; height:120px; padding:0.8rem;
            border:1px solid #ddd; border-radius:8px;
            resize:none; margin-bottom:1rem; font-size:1rem;
        }
        .btn-cancel { background:#ccc; margin-right:10px; padding:10px 20px; border:none; border-radius:6px; cursor:pointer; }
        .btn-submit { background:#e74c3c; color:#fff; padding:10px 20px; border:none; border-radius:6px; cursor:pointer; }
    </style>
</head>
<body>
<div class="container">
    <h2 class="mb-4 text-center">📑 Super Admin - Placement Review</h2>

    <?php if (empty($requests)): ?>
        <div class="alert alert-info text-center">No placement project found.</div>
    <?php else: ?>
        <?php foreach ($requests as $req): ?>
            <?php 
                $details = json_decode($req['details'], true);
                $title   = $req['project_title'] ?? '';
                $content = "";
                $images  = [];
                $pdfs    = [];

                if (is_array($details)) {
                    foreach ($details as $item) {
                        switch ($item['type']) {
                            case 'title':
                                $title = $item['text'] ?? $title;
                                break;
                            case 'details':
                                // ✅ Allow HTML (no escaping)
                                $content .= $item['text'] ?? '';
                                break;
                            case 'image':
                                $images[] = $item['file'];
                                break;
                            case 'pdf':
                                $pdfs[] = $item['file'];
                                break;
                        }
                    }
                }
            ?>
            <div class="card">
                <div class="card-header">
                    <?= htmlspecialchars($placement_titles[$req['placement_no']] ?? 'Unknown Section') ?>
                </div>
                <div class="card-body">
                    <p><strong>Submitted By:</strong> <?= htmlspecialchars($req['username'] ?? 'Unknown User') ?></p>
                    <p><strong>Submitted At:</strong> <?= htmlspecialchars($req['created_at']) ?></p>

                    <div class="preview-box">
                        <h4><?= htmlspecialchars($title) ?></h4>
                        <!-- ✅ Render full HTML content -->
                        <div><?= $content ?></div>

                        <?php if (!empty($images)): ?>
                            <h5 class="mt-3">🖼 Images</h5>
                            <?php foreach ($images as $img): ?>
                                <img src="../public/images/<?= htmlspecialchars($img) ?>" alt="">
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($pdfs)): ?>
                            <h5 class="mt-3">📂 PDFs</h5>
                            <ul>
                                <?php foreach ($pdfs as $pdf): ?>
                                    <li>
                                        <a href="../public/files/<?= htmlspecialchars($pdf) ?>" target="_blank">
                                            <?= htmlspecialchars($pdf) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <p class="mt-3"><strong>Status:</strong> 
                        <span class="status-<?= strtolower($req['status']) ?>">
                            <?= ucfirst($req['status']) ?>
                        </span>
                    </p>

                    <?php if ($req['status'] === 'rejected' && !empty($req['reject_reason'])): ?>
                        <p><strong>Reject Reason:</strong> <?= htmlspecialchars($req['reject_reason']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-end">
                    <?php if ($req['status'] === 'pending'): ?>
                        <a href="?action=approve&id=<?= $req['id'] ?>" class="btn btn-approve btn-sm">✅ Approve</a>
                        <button onclick="openRejectModal(<?= $req['id'] ?>)" class="btn btn-reject btn-sm">❌ Reject</button>
                    <?php else: ?>
                        <span class="badge bg-secondary">No Action Available</span>
                    <?php endif; ?>
                    <a href="superadmin_placement_requests.php" class="btn btn-secondary btn-sm">⬅ Back</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Reject Modal -->
<div class="modal-custom" id="rejectModal">
  <div class="modal-content-custom">
    <h3>Reject Project</h3>
    <form method="POST">
      <input type="hidden" name="id" id="reject_id">
      <textarea name="reject_reason" placeholder="Enter reason for rejection..." required></textarea>
      <div>
        <button type="button" class="btn-cancel" onclick="closeRejectModal()">Cancel</button>
        <button type="submit" class="btn-submit">Reject</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(id){
    document.getElementById("reject_id").value = id;
    document.getElementById("rejectModal").style.display="flex";
}
function closeRejectModal(){
    document.getElementById("rejectModal").style.display="none";
}
</script>

</body>
</html>
