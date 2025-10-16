<?php
// superadmin_rd_reviews.php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

// --- R&D Titles ---
$rd_titles = [
     1 => "Overview", 
     2 => "Ph.D Programme", 
     3 => "Ph.D Awarded Scholars", 
     4 => "Ph.D Guidelines", 
     5 => "Institute Ethics Committee", 
     6 => "Working Papers",

     
     7 => "Research",
     8 => "CUTM Research Centers",
     9 => "Research Policies & Guidelines",
     10 => "Support for research facilities",
     11 => "Research Labs and Equipment",
     12 => "Patents",


     13 => "Centurion Journal of Multidisciplinary Research",
     14 => "Editorial Board",
     15 => "General Guideline for Authors",
     16 => "Peer Review Process",
     17 => "Submissions",
     18 => "Issues"
];

/* -----------------------------
   HANDLE APPROVAL / REJECTION
--------------------------------*/

// Approve
if (isset($_GET['action'], $_GET['rev_id']) && $_GET['action'] === 'approve') {
    $rev_id = intval($_GET['rev_id']);
    $stmt = $conn->prepare("SELECT * FROM rd_page_revisions WHERE id = ?");
    $stmt->execute([$rev_id]);
    $revision = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($revision) {
        $data = json_decode($revision['revision_data'], true);

        $stmt = $conn->prepare("
            INSERT INTO rd_pages (rd_number, title, content, updated_by) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                title = VALUES(title),
                content = VALUES(content),
                updated_by = VALUES(updated_by),
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            $revision['rd_number'],
            $data['title'] ?? '',
            $data['content'] ?? '',
            $_SESSION['user_id']
        ]);

        $stmt = $conn->prepare("UPDATE rd_page_revisions 
            SET status = 'approved', reviewed_by=?, reviewed_at=NOW() 
            WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $rev_id]);
    }

    header("Location: superadmin_rd_reviews.php?rev_id=" . $rev_id);
    exit;
}

// Reject with reason
if (isset($_POST['reject_reason'], $_POST['rev_id'])) {
    $rev_id = intval($_POST['rev_id']);
    $reason = trim($_POST['reject_reason']);

    $stmt = $conn->prepare("UPDATE rd_page_revisions 
        SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() 
        WHERE id=?");
    $stmt->execute([$reason, $_SESSION['user_id'], $rev_id]);

    header("Location: superadmin_rd_reviews.php?rev_id=" . $rev_id);
    exit;
}

/* -----------------------------
   FETCH REVISION(S)
--------------------------------*/
$requests = [];

if (isset($_GET['rev_id'])) {
    // Show only one revision
    $rev_id = intval($_GET['rev_id']);
    $stmt = $conn->prepare("SELECT rr.*, u.username 
        FROM rd_page_revisions rr 
        LEFT JOIN users u ON rr.created_by = u.id 
        WHERE rr.id = ?");
    $stmt->execute([$rev_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) $requests[] = $row;
} else {
    // Show all
    $stmt = $conn->prepare("SELECT rr.*, u.username 
        FROM rd_page_revisions rr 
        LEFT JOIN users u ON rr.created_by = u.id 
        ORDER BY rr.created_at DESC");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Super Admin - R&D Review</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: #f8f9fa; }
        .container { margin-top: 40px; max-width: 1000px; }
        .card { margin-bottom: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        .card-header { background: #8e44ad; color: #fff; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .btn-approve { background: green; color: #fff; }
        .btn-reject { background: red; color: #fff; }
        .preview-box { background:#fff; border:1px solid #ddd; border-radius:8px; padding:15px; margin-top:10px; }
        .preview-box img { max-width:150px; margin:5px; border:1px solid #ccc; border-radius:6px; }

        /* Modal styles */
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
        .modal-content-custom button {
            padding:10px 20px; border:none; border-radius:6px;
            cursor:pointer; font-weight:600;
        }
        .btn-cancel { background:#ccc; margin-right:10px; }
        .btn-submit { background:#e74c3c; color:#fff; }
    </style>
</head>
<body>
<div class="container">
    <h2 class="mb-4 text-center">📑 Super Admin - R&D Review</h2>

    <?php if (empty($requests)): ?>
        <div class="alert alert-info text-center">No revision found.</div>
    <?php else: ?>
        <?php foreach ($requests as $req): ?>
            <?php 
                $data = json_decode($req['revision_data'], true);
                $title = $data['title'] ?? '';
                $content = $data['content'] ?? '';
                $images = $data['images'] ?? [];
                $pdfs   = $data['pdfs'] ?? [];
            ?>
            <div class="card">
                <div class="card-header">
                    <?= htmlspecialchars($rd_titles[$req['rd_number']] ?? 'Unknown Section') ?>
                </div>
                <div class="card-body">
                    <p><strong>Submitted By:</strong> <?= htmlspecialchars($req['username'] ?? 'Unknown User') ?></p>
                    <p><strong>Submitted At:</strong> <?= htmlspecialchars($req['created_at']) ?></p>

                    <div class="preview-box">
                        <h4><?= htmlspecialchars($title) ?></h4>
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
                        <a href="?action=approve&rev_id=<?= $req['id'] ?>" class="btn btn-approve btn-sm">✅ Approve</a>
                        <button onclick="openRejectModal(<?= $req['id'] ?>)" class="btn btn-reject btn-sm">❌ Reject</button>
                    <?php else: ?>
                        <span class="badge bg-secondary">No Action Available</span>
                    <?php endif; ?>
                    <a href="superadmin_rd_requests.php" class="btn btn-secondary btn-sm">⬅ Back</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Reject Modal -->
<div class="modal-custom" id="rejectModal">
  <div class="modal-content-custom">
    <h3>Reject Revision</h3>
    <form method="POST">
      <input type="hidden" name="rev_id" id="reject_rev_id">
      <textarea name="reject_reason" placeholder="Enter reason for rejection..." required></textarea>
      <div>
        <button type="button" class="btn-cancel" onclick="closeRejectModal()">Cancel</button>
        <button type="submit" class="btn-submit">Reject</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(revId){
    document.getElementById("reject_rev_id").value = revId;
    document.getElementById("rejectModal").style.display="flex";
}
function closeRejectModal(){
    document.getElementById("rejectModal").style.display="none";
}
</script>

</body>
</html>
