<?php
require_once 'includes/config.php';
$pageTitle = 'Announcements';
$db = getDB();
$announcements = $db->query("SELECT * FROM announcements WHERE is_published=1 ORDER BY created_at DESC")->fetchAll();
include 'includes/header.php';
?>

<section class="section" style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));padding:3rem 2rem;text-align:center;">
  <span class="section-tag">Updates</span>
  <h1 class="section-title" style="color:white;">Announcements</h1>
  <p style="color:rgba(255,255,255,.7);">Stay informed about election updates, guidelines, and results.</p>
</section>

<section class="section">
  <div class="container" style="max-width:800px;">
    <?php if(empty($announcements)): ?>
    <div class="alert alert-info">No announcements at this time. Check back soon.</div>
    <?php else: ?>
    <?php foreach($announcements as $ann): ?>
    <div class="announcement-card">
      <h2 class="announcement-title">📢 <?= e($ann['title']) ?></h2>
      <p class="announcement-body"><?= nl2br(e($ann['message'])) ?></p>
      <div class="announcement-date">📅 <?= date('F j, Y \a\t g:i A', strtotime($ann['created_at'])) ?></div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
