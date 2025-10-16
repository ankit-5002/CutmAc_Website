<?php
session_start();
require_once("../config/db.php");

// --- Only Super Admin can access ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die("Access Denied. Only Super Admin can access this page.");
}

/* -----------------------------
   HANDLE REJECTION (from modal POST)
--------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_submit'])) {
    $type   = $_POST['reject_type'] ?? '';
    $id     = intval($_POST['reject_id'] ?? 0);
    $reason = trim($_POST['reject_reason'] ?? '');

    if ($id > 0 && in_array($type, ['paper','patent','issue'])) {
        if ($type === 'paper') {
            $stmt = $conn->prepare("UPDATE working_papers SET status='rejected', reject_reason=? WHERE id=?");
            $stmt->execute([$reason, $id]);
            header("Location: superadmin_rd_requests.php#papers");
            exit;
        }
        if ($type === 'patent') {
            $stmt = $conn->prepare("UPDATE patents SET status='rejected', reject_reason=? WHERE id=?");
            $stmt->execute([$reason, $id]);
            header("Location: superadmin_rd_requests.php#patents");
            exit;
        }
        if ($type === 'issue') {
            $stmt = $conn->prepare("UPDATE issues SET status='rejected', reject_reason=? WHERE id=?");
            $stmt->execute([$reason, $id]);
            header("Location: superadmin_rd_requests.php#issues");
            exit;
        }
    }
}

/* -----------------------------
   HANDLE UNDO for Revisions
--------------------------------*/
if (isset($_GET['undo_id'])) {
    $undo_id = intval($_GET['undo_id']);
    if ($undo_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM rd_page_revisions WHERE id=?");
        $stmt->execute([$undo_id]);
        $rev = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rev) {
            $stmt = $conn->prepare("UPDATE rd_page_revisions SET status='pending' WHERE id=?");
            $stmt->execute([$undo_id]);

            $rd_number = $rev['rd_number'];
            $stmt2 = $conn->prepare("UPDATE rd_pages SET status='pending' WHERE rd_number=?");
            $stmt2->execute([$rd_number]);
        }

        header("Location: superadmin_rd_requests.php#revisions");
        exit;
    }
}

/* -----------------------------
   HANDLE STATUS CHANGE (Approve / Undo to pending) -- NOT rejection
   Rejection must go through modal POST (to collect reason)
--------------------------------*/
// Papers: allow only 'approved' and 'pending' via GET (reject via modal POST)
if (isset($_GET['paper_action'], $_GET['paper_id'])) {
    $paper_id = intval($_GET['paper_id']);
    $action = $_GET['paper_action'];

    if (in_array($action, ['approved','pending'])) {
        $stmt = $conn->prepare("UPDATE working_papers SET status=?, reject_reason=NULL WHERE id=?");
        $stmt->execute([$action, $paper_id]);
    }

    header("Location: superadmin_rd_requests.php#papers");
    exit;
}

// Patents
if (isset($_GET['patent_action'], $_GET['patent_id'])) {
    $patent_id = intval($_GET['patent_id']);
    $action = $_GET['patent_action'];

    if (in_array($action, ['approved','pending'])) {
        $stmt = $conn->prepare("UPDATE patents SET status=?, reject_reason=NULL WHERE id=?");
        $stmt->execute([$action, $patent_id]);
    }

    header("Location: superadmin_rd_requests.php#patents");
    exit;
}

// Issues
if (isset($_GET['issue_action'], $_GET['issue_id'])) {
    $issue_id = intval($_GET['issue_id']);
    $action = $_GET['issue_action'];

    if (in_array($action, ['approved','pending'])) {
        $stmt = $conn->prepare("UPDATE issues SET status=?, reject_reason=NULL WHERE id=?");
        $stmt->execute([$action, $issue_id]);
    }

    header("Location: superadmin_rd_requests.php#issues");
    exit;
}

/* -----------------------------
   FETCH DATA
--------------------------------*/
// Revisions
$stmt = $conn->prepare("SELECT rr.*, u.username 
    FROM rd_page_revisions rr 
    LEFT JOIN users u ON rr.created_by = u.id 
    ORDER BY rr.created_at DESC");
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Working Papers
$stmt2 = $conn->query("SELECT wp.*, u.username 
    FROM working_papers wp
    LEFT JOIN users u ON wp.created_by = u.id
    ORDER BY wp.created_at DESC");
$papers = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Patents
$stmt3 = $conn->query("SELECT pt.*, u.username 
    FROM patents pt
    LEFT JOIN users u ON pt.created_by = u.id
    ORDER BY pt.created_at DESC");
$patents = $stmt3->fetchAll(PDO::FETCH_ASSOC);

// Issues
$stmt4 = $conn->query("SELECT i.*, u.username 
    FROM issues i
    LEFT JOIN users u ON i.created_by = u.id
    ORDER BY i.created_at DESC");
$issues = $stmt4->fetchAll(PDO::FETCH_ASSOC);

// R&D Titles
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


// Admin info
$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$role = htmlspecialchars($_SESSION['role']);
?>
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>R&D Revision & Paper Requests</title>
<style>


body { font-family:"Segoe UI", Arial, sans-serif; background:#f4f6f9; padding:20px; }

body { font-family:"Segoe UI", Arial, sans-serif; background:#f4f6f9; margin:0; padding-top:90px; }

/* Navbar */
.navbar {
    position:fixed; top:0; left:0; width:100%; background:#482264; 
    display:flex; justify-content:center; align-items:center;
    box-shadow:0 2px 8px rgba(0,0,0,0.2); z-index:1000; padding:12px 0;
}
.navbar a {
    color:#fff; text-decoration:none; font-weight:600; margin:0 15px; font-size:15px;
}
.navbar a:hover { text-decoration:underline; }

/* Header */
.header {
    position:fixed; top:50px; left:0; width:100%; 
    background:#6a1b9a; color:#fff; text-align:center; 
    padding:10px; font-size:18px; z-index:999;
}

h2 { text-align:center; color:#482264; margin-top:40px; }
.table-wrap { max-width:1200px; margin:20px auto; background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
table { width:100%; border-collapse:collapse; margin-top:15px; }
th, td { padding:12px; text-align:center; border-bottom:1px solid #e0dcec; vertical-align:middle; }
th { background:#6a1b9a; color:#fff; }
.status { padding:5px 10px; border-radius:6px; font-weight:600; display:inline-block; }
.status-pending { background:#fff3cd; color:#856404; }
.status-approved { background:#d4edda; color:#155724; }
.status-rejected { background:#f8d7da; color:#721c24; }
.action-btn { padding:6px 12px; border-radius:6px; text-decoration:none; font-size:0.85rem; font-weight:600; margin:0 3px; display:inline-block; }
.view-btn { background:#7e48be; color:#fff; }
.view-btn:hover { background:#5a3491; }
.undo-btn { background:#e67e22; color:#fff; }
.undo-btn:hover { background:#ba6018; }
.approve-btn { background:#28a745; color:#fff; }
.approve-btn:hover { background:#1e7e34; }
.reject-btn { background:#dc3545; color:#fff; }
.reject-btn:hover { background:#a71d2a; }

/* Modal */
#rejectModal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:999; justify-content:center; align-items:center; }
.modal-content { background:#fff; padding:20px; border-radius:10px; max-width:560px; width:95%; box-shadow:0 6px 30px rgba(0,0,0,0.2); }
.modal-content h3 { margin-top:0; color:#482264; }
.modal-content textarea { width:100%; height:120px; padding:8px; border:1px solid #ccc; border-radius:6px; resize:vertical; }
.modal-actions { text-align:right; margin-top:10px; }
.modal-content button { padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-weight:600; }
.btn-close { background:#6c757d; color:#fff; margin-left:8px; }
.btn-submit { background:#dc3545; color:#fff; }
.info-small { font-size:0.9rem; color:#666; margin-bottom:8px; }
.reject-reason-cell { max-width:250px; text-align:left; word-break:break-word; padding:8px; }
</style>
<script>
function openRejectModal(type,id){
    document.getElementById('rejectModal').style.display='flex';
    document.getElementById('reject_type').value=type;
    document.getElementById('reject_id').value=id;
    // clear previous reason text
    document.getElementById('reject_reason').value = '';
    // focus textarea slightly after opening
    setTimeout(function(){ document.getElementById('reject_reason').focus(); }, 150);
}
function closeRejectModal(){
    document.getElementById('rejectModal').style.display='none';
}
window.addEventListener('keydown', function(e){
    if (e.key === "Escape") closeRejectModal();
});
</script>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
  <a href="#revisions">📑 Revisions</a>
  <a href="#papers">📂 Papers</a>
  <a href="#patents">🔬 Patents</a>
  <a href="#issues">📚 Issues</a>
</div>

<!-- Header -->
<div class="header">
  🎓 University Admin Panel | Welcome, <?= $username; ?> (<?= $role; ?>)
</div>

<h2 id="revisions">📑 R&D Revision Requests</h2>
<div class="table-wrap">
<table>
  <tr>
    <th>ID</th>
    <th>Section</th>
    <th>Submitted By</th>
    <th>Submitted At</th>
    <th>Status</th>
    <th>Action</th>
  </tr>
  <?php if (empty($requests)): ?>
    <tr><td colspan="6">No revision requests found.</td></tr>
  <?php else: ?>
    <?php foreach ($requests as $r): ?>
    <tr>
        <td><?= htmlspecialchars($r['id']); ?></td>
        <td><?= htmlspecialchars($rd_titles[$r['rd_number']] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($r['username'] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($r['created_at']); ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($r['status'])); ?>"><?= ucfirst(htmlspecialchars($r['status'])); ?></span></td>
        <td>
            <a class="action-btn view-btn" href="superadmin_rd_reviews.php?rev_id=<?= intval($r['id']); ?>">👁 View</a>
            <?php if ($r['status'] !== 'pending'): ?>
                <a class="action-btn undo-btn" href="?undo_id=<?= intval($r['id']); ?>" onclick="return confirm('Reset this revision and page to Pending?');">↩ Undo</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>


<h2 id="papers">📂 Working Paper Requests</h2>
<div class="table-wrap">
<table>
  <tr>
    <th>ID</th>
    <th>Department</th>
    <th>Title</th>
    <th>Authors</th>
    <th>Submitted By</th>
    <th>Uploaded At</th>
    <th>Status</th>
    <th>Reject Reason</th>
    <th>Action</th>
  </tr>
  <?php if (empty($papers)): ?>
    <tr><td colspan="9">No working papers found.</td></tr>
  <?php else: ?>
    <?php foreach ($papers as $p): ?>
    <tr>
        <td><?= intval($p['id']); ?></td>
        <td><?= htmlspecialchars($p['department']); ?></td>
        <td style="text-align:left;"><?= htmlspecialchars($p['title']); ?></td>
        <td><?= htmlspecialchars($p['authors']); ?></td>
        <td><?= htmlspecialchars($p['username'] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($p['created_at']); ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($p['status'])); ?>"><?= ucfirst(htmlspecialchars($p['status'])); ?></span></td>
        <td class="reject-reason-cell"><?= $p['reject_reason'] ? nl2br(htmlspecialchars($p['reject_reason'])) : '-'; ?></td>
        <td>
            <?php if (!empty($p['pdf_path'])): ?>
                <a class="action-btn view-btn" href="../<?= htmlspecialchars($p['pdf_path']); ?>" target="_blank">📄 View</a>
            <?php endif; ?>
            
            <?php if ($p['status'] === 'pending'): ?>
                <a class="action-btn approve-btn" href="?paper_action=approved&paper_id=<?= intval($p['id']); ?>">✅ Approve</a>
                <a class="action-btn reject-btn" href="javascript:void(0)" onclick="openRejectModal('paper',<?= intval($p['id']); ?>)">❌ Reject</a>
            <?php else: ?>
                <a class="action-btn undo-btn" href="?paper_action=pending&paper_id=<?= intval($p['id']); ?>">↩ Undo</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>


<h2 id="patents">🔬 Patent Requests</h2>
<div class="table-wrap">
<table>
  <tr>
    <th>ID</th>
    <th>Patent Title</th>
    <th>Inventors</th>
    <th>Filed Year</th>
    <th>Submitted By</th>
    <th>Uploaded At</th>
    <th>Status</th>
    <th>Reject Reason</th>
    <th>Action</th>
  </tr>
  <?php if (empty($patents)): ?>
    <tr><td colspan="9">No patents found.</td></tr>
  <?php else: ?>
    <?php foreach ($patents as $pt): ?>
    <tr>
        <td><?= intval($pt['id']); ?></td>
        <td style="text-align:left;"><?= htmlspecialchars($pt['title']); ?></td>
        <td><?= htmlspecialchars($pt['inventors']); ?></td>
        <td><?= htmlspecialchars($pt['filed_year'] ?? 'N/A'); ?></td>
        <td><?= htmlspecialchars($pt['username'] ?? 'Unknown'); ?></td>
        <td><?= htmlspecialchars($pt['created_at']); ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($pt['status'])); ?>"><?= ucfirst(htmlspecialchars($pt['status'])); ?></span></td>
        <td class="reject-reason-cell"><?= $pt['reject_reason'] ? nl2br(htmlspecialchars($pt['reject_reason'])) : '-'; ?></td>
        <td>
            <?php if (!empty($pt['pdf_path'])): ?>
                <a class="action-btn view-btn" href="../<?= htmlspecialchars($pt['pdf_path']); ?>" target="_blank">📄 View</a>
            <?php endif; ?>

            <?php if ($pt['status'] === 'pending'): ?>
                <a class="action-btn approve-btn" href="?patent_action=approved&patent_id=<?= intval($pt['id']); ?>">✅ Approve</a>
                <a class="action-btn reject-btn" href="javascript:void(0)" onclick="openRejectModal('patent',<?= intval($pt['id']); ?>)">❌ Reject</a>
            <?php else: ?>
                <a class="action-btn undo-btn" href="?patent_action=pending&patent_id=<?= intval($pt['id']); ?>">↩ Undo</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>

<h2 id="issues">📚 Issue Requests</h2>
<div class="table-wrap">
<table>
  <tr>
    <th>ID</th>
    <th>Type</th>
    <th>Volume</th>
    <th>Number</th>
    <th>Title</th>
    <th>Authors</th>
    <th>Submitted By</th>
    <th>Published Date</th>
    <th>Status</th>
    <th>Reject Reason</th>
    <th>Action</th>
  </tr>
  <?php if (empty($issues)): ?>
    <tr><td colspan="11">No issues found.</td></tr>
  <?php else: ?>
    <?php foreach ($issues as $issue): ?>
    <tr>
        <td><?= intval($issue['id']); ?></td>
        <td><?= htmlspecialchars($issue['issue_type']); ?></td>
        <td><?= htmlspecialchars($issue['volume']); ?></td>
        <td><?= htmlspecialchars($issue['number']); ?></td>
        <td style="text-align:left;"><?= htmlspecialchars($issue['title']); ?></td>
        <td><?= htmlspecialchars($issue['authors']); ?></td>
        <td><?= htmlspecialchars($issue['username'] ?? 'Unknown'); ?></td>
        <td><?= $issue['published_date'] ? date('M d, Y', strtotime($issue['published_date'])) : 'N/A'; ?></td>
        <td><span class="status status-<?= strtolower(htmlspecialchars($issue['status'])); ?>"><?= ucfirst(htmlspecialchars($issue['status'])); ?></span></td>
        <td class="reject-reason-cell"><?= $issue['reject_reason'] ? nl2br(htmlspecialchars($issue['reject_reason'])) : '-'; ?></td>
        <td>
            <?php if (!empty($issue['pdf_path'])): ?>
                <a class="action-btn view-btn" href="../<?= htmlspecialchars($issue['pdf_path']); ?>" target="_blank">📄 View</a>
            <?php endif; ?>

            <?php if ($issue['status'] === 'pending'): ?>
                <a class="action-btn approve-btn" href="?issue_action=approved&issue_id=<?= intval($issue['id']); ?>">✅ Approve</a>
                <a class="action-btn reject-btn" href="javascript:void(0)" onclick="openRejectModal('issue',<?= intval($issue['id']); ?>)">❌ Reject</a>
            <?php else: ?>
                <a class="action-btn undo-btn" href="?issue_action=pending&issue_id=<?= intval($issue['id']); ?>">↩ Undo</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
</table>
</div>

<!-- Reject Modal -->
<div id="rejectModal" style="display:none;">
  <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="rejectTitle">
    <h3 id="rejectTitle">Provide Rejection Reason</h3>
    <p class="info-small">Please provide a clear reason to store in the record. This will be visible to submitter and in the admin panel.</p>
    <form method="POST" onsubmit="document.getElementById('rejectModal').style.display='none';">
      <input type="hidden" name="reject_type" id="reject_type" value="">
      <input type="hidden" name="reject_id" id="reject_id" value="">
      <textarea name="reject_reason" id="reject_reason" required placeholder="Enter rejection reason..."></textarea>
      <div class="modal-actions">
        <button type="button" class="btn-close" onclick="closeRejectModal()">Cancel</button>
        <button type="submit" name="reject_submit" class="btn-submit">Submit Rejection</button>
      </div>
    </form>
  </div>
</div>

</body>
</html>
