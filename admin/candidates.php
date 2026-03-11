<?php
$basePath = '../';
require_once '../includes/config.php';
requireAdminLogin();
$pageTitle = 'Manage Candidates';
$db = getDB();
$errors = [];
$success = '';

// Delete
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    verifyCSRF($_GET['token']??'');
    $db->prepare("UPDATE candidates SET is_active=0 WHERE candidate_id=?")->execute([(int)$_GET['delete']]);
    flash('success','Candidate removed.'); header('Location: candidates.php'); exit;
}

// Add/Edit
if($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCSRF($_POST['csrf_token']??'');
    $name = trim($_POST['name']??'');
    $position = trim($_POST['position']??'');
    $dept = trim($_POST['department']??'');
    $bio = trim($_POST['bio']??'');
    $editId = (int)($_POST['edit_id']??0);
    
    if(empty($name)) $errors[] = 'Name required.';
    if(empty($position)) $errors[] = 'Position required.';
    
    $photoPath = '';
    if(!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if(!in_array($ext, ALLOWED_EXT)) { $errors[] = 'Invalid photo format.'; }
        elseif($_FILES['photo']['size'] > UPLOAD_MAX_SIZE) { $errors[] = 'Photo too large (max 2MB).'; }
        else {
            $filename = 'candidate_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $dest = UPLOAD_PATH.$filename;
            if(move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) { $photoPath = 'uploads/'.$filename; }
        }
    }
    
    if(empty($errors)) {
        if($editId) {
            $sql = $photoPath ? "UPDATE candidates SET name=?,position=?,department=?,bio=?,photo_path=? WHERE candidate_id=?" : "UPDATE candidates SET name=?,position=?,department=?,bio=? WHERE candidate_id=?";
            $params = $photoPath ? [$name,$position,$dept,$bio,$photoPath,$editId] : [$name,$position,$dept,$bio,$editId];
            $db->prepare($sql)->execute($params);
            flash('success','Candidate updated.'); header('Location: candidates.php'); exit;
        } else {
            $db->prepare("INSERT INTO candidates(name,position,department,bio,photo_path) VALUES(?,?,?,?,?)")->execute([$name,$position,$dept,$bio,$photoPath?:'uploads/default.png']);
            flash('success','Candidate added.'); header('Location: candidates.php'); exit;
        }
    }
}

$candidates = $db->query("SELECT * FROM candidates WHERE is_active=1 ORDER BY position,name")->fetchAll();
$positions = ['SRC President','Vice SRC President','SRC Treasurer','Financial Secretary','Sports Secretary','Entertainment Secretary',"Women's Commissioner"];

include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-content">
    <h1 class="admin-page-title">🏃 Manage Candidates</h1>
    
    <?php $f=getFlash(); if($f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    <?php foreach($errors as $e): ?><div class="alert alert-error">⚠ <?= e($e) ?></div><?php endforeach; ?>
    
    <!-- Add Form -->
    <div class="results-card mb-3">
      <h2 style="font-family:var(--font-display);font-size:1.1rem;color:var(--blue-900);margin-bottom:1.25rem;">➕ Add New Candidate</h2>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
        <input type="hidden" name="edit_id" value="0">
        <div class="form-row">
          <div class="form-group">
            <label>Full Name <span class="required">*</span></label>
            <input type="text" class="form-control" name="name" placeholder="Candidate name" required>
          </div>
          <div class="form-group">
            <label>Position <span class="required">*</span></label>
            <select class="form-control" name="position" required>
              <option value="">Select position...</option>
              <?php foreach($positions as $p): ?><option value="<?= e($p) ?>"><?= e($p) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Department</label>
            <input type="text" class="form-control" name="department" placeholder="Department">
          </div>
          <div class="form-group">
            <label>Photo (JPG/PNG, max 2MB)</label>
            <input type="file" class="form-control" name="photo" accept=".jpg,.jpeg,.png,.webp">
          </div>
        </div>
        <div class="form-group">
          <label>Bio / Description</label>
          <textarea class="form-control" name="bio" rows="3" placeholder="Brief candidate bio..."></textarea>
        </div>
        <button type="submit" class="btn btn-blue">Add Candidate</button>
      </form>
    </div>
    
    <!-- Table -->
    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr><th>#</th><th>Name</th><th>Position</th><th>Department</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if(empty($candidates)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--gray-400);padding:2rem;">No candidates yet.</td></tr>
          <?php else: ?>
          <?php foreach($candidates as $i=>$c): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= e($c['name']) ?></strong></td>
            <td><span class="badge badge-info"><?= e($c['position']) ?></span></td>
            <td><?= e($c['department']) ?></td>
            <td>
              <a href="candidates.php?delete=<?= $c['candidate_id'] ?>&token=<?= e(generateCSRF()) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this candidate?')">🗑 Remove</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
