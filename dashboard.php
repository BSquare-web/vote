<?php
require_once 'includes/config.php';
requireStudentLogin();
$pageTitle = 'Dashboard';

$db = getDB();
$student = $db->prepare("SELECT * FROM students WHERE id=? AND is_active=1");
$student->execute([$_SESSION['student_id']]);
$student = $student->fetch();

if (!$student) { session_destroy(); header('Location: login.php'); exit; }

$election = getElectionStatus();
$now = time();
$votingOpen = false;
$votingMessage = '';

if ($election && $election['is_active']) {
    $start = strtotime($election['start_date']);
    $end   = strtotime($election['end_date']);
    if ($now >= $start && $now <= $end) {
        $votingOpen = true;
    } elseif ($now > $end) {
        $votingMessage = 'Voting has closed for today (after 6:00 PM).';
    } else {
        $votingMessage = 'Voting opens at 6:00 AM. Please come back then.';
    }
} elseif ($election && $election['start_date']) {
    $votingDay = date('Y-m-d', strtotime($election['start_date']));
    $today = date('Y-m-d');
    if ($today < $votingDay) {
        $votingMessage = 'Voting is scheduled for ' . date('F j, Y', strtotime($election['start_date'])) . ' from 6:00 AM to 6:00 PM.';
    } elseif ($today === $votingDay) {
        $votingMessage = 'Voting day is today but has not been opened yet by the administrator.';
    } else {
        $votingMessage = 'Voting is currently closed.';
    }
} else {
    $votingMessage = 'No election has been scheduled yet.';
}

$totalCandidates = $db->query("SELECT COUNT(*) FROM candidates WHERE is_active=1")->fetchColumn();
$positions = $db->query("SELECT DISTINCT position FROM candidates WHERE is_active=1 ORDER BY position")->fetchAll(PDO::FETCH_COLUMN);
$totalPositions = count($positions);

include 'includes/header.php';
?>

<div class="dashboard">
  <div class="dashboard-header">
    <h1>Welcome, <?= e($student['full_name']) ?> 👋</h1>
    <p>Index: <?= e($student['index_number']) ?> &nbsp;•&nbsp; <?= e($student['department']) ?></p>
  </div>

  <div class="dashboard-stats">
    <div class="dash-stat">
      <div class="dash-stat-icon" style="background:#dbeafe;">📋</div>
      <div><div class="dash-stat-number"><?= $totalPositions ?></div><div class="dash-stat-label">Positions to Vote</div></div>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-icon" style="background:#d1fae5;">🏃</div>
      <div><div class="dash-stat-number"><?= $totalCandidates ?></div><div class="dash-stat-label">Total Candidates</div></div>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-icon" style="background:<?= $student['has_voted']?'#d1fae5':'#fef3c7' ?>;">
        <?= $student['has_voted']?'✅':'⏳' ?>
      </div>
      <div><div class="dash-stat-number"><?= $student['has_voted']?'Done':'Pending' ?></div><div class="dash-stat-label">Voting Status</div></div>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-icon" style="background:<?= $votingOpen?'#d1fae5':'#fee2e2' ?>;">
        <?= $votingOpen?'🟢':'🔴' ?>
      </div>
      <div><div class="dash-stat-number"><?= $votingOpen?'Open':'Closed' ?></div><div class="dash-stat-label">Voting Window</div></div>
    </div>
  </div>

  <?php $flash=getFlash(); if($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
  <?php endif; ?>

  <?php if($student['has_voted']): ?>
  <div class="alert alert-success">
    ✅ <strong>You have already voted.</strong> Thank you for participating!
    <a href="results.php" style="margin-left:8px;color:var(--success);font-weight:700;">View Results →</a>
  </div>
  <?php elseif(!$votingOpen): ?>
  <div class="alert alert-warning">
    ⏰ <strong>Voting is not currently open.</strong> <?= e($votingMessage) ?>
    <?php if($election && $election['is_active']): ?>
    <div style="margin-top:.5rem;font-size:.85rem;">Voting hours: <strong>6:00 AM – 6:00 PM</strong> on election day.</div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <div class="alert alert-info">
    🗳️ <strong>Voting is open!</strong> Select one candidate per position and submit before <strong>6:00 PM</strong>.
  </div>
  <?php endif; ?>

  <?php if(!$student['has_voted'] && $votingOpen): ?>
  <form method="POST" action="vote.php" id="voteForm">
    <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">

    <?php foreach($positions as $pos): ?>
    <?php
    $cands = $db->prepare("SELECT * FROM candidates WHERE position=? AND is_active=1 ORDER BY name");
    $cands->execute([$pos]);
    $cands = $cands->fetchAll();
    ?>
    <div class="position-group">
      <h2 class="position-title"><?= e($pos) ?></h2>
      <div class="candidates-grid">
        <?php foreach($cands as $c): ?>
        <div class="candidate-card"
             onclick="selectCandidate(this,'<?= e(preg_replace('/[^a-zA-Z0-9]','_',$pos)) ?>','<?= $c['candidate_id'] ?>')"
             role="button" tabindex="0"
             aria-label="Vote for <?= e($c['name']) ?> for <?= e($pos) ?>">
          <div class="checkmark">✓</div>
          <div class="candidate-photo-wrap">
            <?php if($c['photo_path'] && file_exists($c['photo_path'])): ?>
            <img src="<?= e($c['photo_path']) ?>" alt="<?= e($c['name']) ?>">
            <?php else: ?>
            <div class="candidate-avatar">👤</div>
            <?php endif; ?>
          </div>
          <div class="candidate-info">
            <div class="candidate-name"><?= e($c['name']) ?></div>
            <div class="candidate-dept"><?= e($c['department']) ?></div>
            <div class="candidate-bio"><?= e(substr($c['bio'],0,90)).(strlen($c['bio'])>90?'...':'') ?></div>
            <div class="vote-indicator">✓ Selected</div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <input type="hidden" name="votes[<?= e($pos) ?>]" id="vote_<?= e(preg_replace('/[^a-zA-Z0-9]','_',$pos)) ?>" value="">
    </div>
    <?php endforeach; ?>

    <div id="voteSubmitArea" style="text-align:center;padding:2rem 0;" class="hidden">
      <div style="background:white;border-radius:16px;padding:2rem;border:1px solid var(--gray-200);max-width:500px;margin:0 auto;box-shadow:var(--shadow-md);">
        <h3 style="font-family:var(--font-display);color:var(--blue-900);margin-bottom:1rem;">Ready to Submit?</h3>
        <p style="color:var(--gray-500);margin-bottom:1.5rem;font-size:.9rem;">
          You have selected candidates for <span id="selectedCount">0</span> of <?= $totalPositions ?> positions.<br>
          <strong>Once submitted, your vote cannot be changed.</strong>
        </p>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
          <button type="button" onclick="window.scrollTo({top:0,behavior:'smooth'})" class="btn btn-outline">Review Selections</button>
          <button type="submit" class="btn btn-primary btn-lg" onclick="return confirmVote()">🗳️ Submit My Vote</button>
        </div>
      </div>
    </div>
  </form>
  <?php endif; ?>
</div>

<script>
const totalPositions = <?= $totalPositions ?>;
const selections = {};

function selectCandidate(card, posKey, candidateId) {
  card.closest('.position-group').querySelectorAll('.candidate-card').forEach(c => c.classList.remove('selected'));
  card.classList.add('selected');
  document.getElementById('vote_' + posKey).value = candidateId;
  selections[posKey] = candidateId;
  const count = Object.keys(selections).length;
  const sel = document.getElementById('selectedCount');
  if(sel) sel.textContent = count;
  const area = document.getElementById('voteSubmitArea');
  if(area) area.classList.toggle('hidden', count < 1);
}

function confirmVote() {
  const count = Object.keys(selections).length;
  if(count < totalPositions) {
    if(!confirm(`You have selected candidates for ${count} of ${totalPositions} positions. Some positions will have no vote from you. Submit anyway?`)) return false;
  }
  return confirm('Are you sure you want to submit your vote? This action cannot be undone.');
}

document.querySelectorAll('.candidate-card').forEach(card => {
  card.addEventListener('keydown', e => { if(e.key==='Enter'||e.key===' '){e.preventDefault();card.click();} });
});
</script>

<?php include 'includes/footer.php'; ?>
