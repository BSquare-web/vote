<?php
require_once 'includes/config.php';
requireStudentLogin();
$pageTitle = 'Vote Confirmed';
$already = isset($_GET['already']);
include 'includes/header.php';
?>

<section class="confirmation-page">
  <div class="confirmation-card">
    <?php if($already): ?>
    <div class="check-circle" style="background:linear-gradient(135deg,var(--gold-500),var(--gold-400));">🏆</div>
    <h1 style="font-family:var(--font-display);font-size:2rem;color:var(--blue-900);margin-bottom:1rem;">Already Voted</h1>
    <p style="color:var(--gray-500);margin-bottom:2rem;">Our records show you have already submitted your vote. Each student may only vote once.</p>
    <?php else: ?>
    <div class="check-circle">✓</div>
    <h1 style="font-family:var(--font-display);font-size:2rem;color:var(--blue-900);margin-bottom:1rem;">Vote Submitted!</h1>
    <p style="color:var(--gray-500);margin-bottom:1rem;font-size:1.05rem;">Your vote has been <strong>successfully recorded</strong> and securely stored in our system.</p>
    <div class="alert alert-success" style="text-align:left;">
      <div>
        <strong>What happens next?</strong><br>
        Results will be published after the voting period ends. You can view live statistics and final results on the Results page.
      </div>
    </div>
    <?php endif; ?>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-top:1.5rem;">
      <a href="results.php" class="btn btn-blue">📊 View Results</a>
      <a href="announcements.php" class="btn btn-outline">📢 Announcements</a>
    </div>
    <p style="margin-top:1.5rem;color:var(--gray-400);font-size:.85rem;">
      Voted as: <strong><?= e($_SESSION['student_name']??'') ?></strong> (<?= e($_SESSION['student_index']??'') ?>)
    </p>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
