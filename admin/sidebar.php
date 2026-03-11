<aside class="admin-sidebar">
  <div style="padding:1.5rem 1.25rem 1rem;border-bottom:1px solid rgba(255,255,255,.1);">
    <div style="font-family:var(--font-display);font-size:1.1rem;color:var(--gold-400);font-weight:700;">⚙️ Admin Panel</div>
    <div style="color:rgba(255,255,255,.5);font-size:.8rem;margin-top:4px;"><?= e($_SESSION['admin_name']??'Administrator') ?></div>
  </div>
  <?php $cp = basename($_SERVER['PHP_SELF'],'php'); ?>
  <div class="admin-nav-title">Navigation</div>
  <a href="index.php" class="admin-nav-link <?= $cp==='index'?'active':'' ?>">📊 Dashboard</a>
  <a href="candidates.php" class="admin-nav-link <?= $cp==='candidates'?'active':'' ?>">🏃 Candidates</a>
  <a href="students.php" class="admin-nav-link <?= $cp==='students'?'active':'' ?>">👥 Students</a>
  <a href="announcements.php" class="admin-nav-link <?= $cp==='announcements'?'active':'' ?>">📢 Announcements</a>
  <a href="results.php" class="admin-nav-link <?= $cp==='results'?'active':'' ?>">📈 Results</a>
  <div class="admin-nav-title">Settings</div>
  <a href="../index.php" class="admin-nav-link">🏠 Main Site</a>
  <a href="logout.php" class="admin-nav-link" style="color:#fca5a5;">🚪 Logout</a>
</aside>
