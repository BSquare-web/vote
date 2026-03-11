<?php
$basePath = '../';
require_once '../includes/config.php';
requireAdminLogin();
$pageTitle = 'Announcements';
$db = getDB();

if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    verifyCSRF($_GET['token']??'');
    $db->prepare("DELETE FROM announcements WHERE announcement_id=?")->execute([(int)$_GET['delete']]);
    flash('success','Announcement deleted.'); header('Location: announcements.php'); exit;
}

if($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCSRF($_POST['csrf_token']??'');
    $title = trim($_POST['title']??'');
    $msg = trim($_POST['message']??'');
    if($title && $msg) {
        $db->prepare("INSERT INTO announcements(title,message,created_by) VALUES(?,?,?)")->execute([$title,$msg,$_SESSION['admin_id']]);
        flash('success','Announcement posted.'); header('Location: announcements.php'); exit;
    }
}

$announcements = $db->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll();
include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-content">
    <h1 class="admin-page-title">📢 Announcements</h1>
    <?php $f=getFlash(); if($f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    
    <div class="results-card mb-3">
      <h2 style="font-family:var(--font-display);font-size:1.1rem;color:var(--blue-900);margin-bottom:1.25rem;">➕ Post Announcement</h2>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
        <div class="form-group">
          <label>Title</label>
          <input type="text" class="form-control" name="title" placeholder="Announcement title" required maxlength="200">
        </div>
        <div class="form-group">
          <label>Message</label>
          <textarea class="form-control" name="message" rows="4" placeholder="Announcement content..." required></textarea>
        </div>
        <button type="submit" class="btn btn-blue">Post Announcement</button>
      </form>
    </div>
    
    <?php foreach($announcements as $ann): ?>
    <div class="announcement-card">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
        <div>
          <div class="announcement-title"><?= e($ann['title']) ?></div>
          <div class="announcement-body"><?= nl2br(e($ann['message'])) ?></div>
          <div class="announcement-date">📅 <?= date('F j, Y g:i A', strtotime($ann['created_at'])) ?></div>
        </div>
        <a href="announcements.php?delete=<?= $ann['announcement_id'] ?>&token=<?= e(generateCSRF()) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this announcement?')" style="flex-shrink:0;">🗑</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
