<?php
$basePath = '../';
require_once '../includes/config.php';
requireAdminLogin();
$pageTitle = 'Admin Dashboard';
$db = getDB();

$totalStudents = $db->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetchColumn();
$totalVoted = $db->query("SELECT COUNT(*) FROM students WHERE has_voted=1")->fetchColumn();
$totalCandidates = $db->query("SELECT COUNT(*) FROM candidates WHERE is_active=1")->fetchColumn();
$totalVotes = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$turnout = $totalStudents > 0 ? round(($totalVoted/$totalStudents)*100,1) : 0;
$election = getElectionStatus();

include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-content">
    <h1 class="admin-page-title">📊 Dashboard Overview</h1>

    <?php $flash=getFlash(); if($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="dashboard-stats">
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#dbeafe;">👥</div><div><div class="dash-stat-number"><?= $totalStudents ?></div><div class="dash-stat-label">Registered Students</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#d1fae5;">🗳️</div><div><div class="dash-stat-number"><?= $totalVoted ?></div><div class="dash-stat-label">Votes Cast</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:var(--gold-100);">📈</div><div><div class="dash-stat-number"><?= $turnout ?>%</div><div class="dash-stat-label">Voter Turnout</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#fce7f3;">🏃</div><div><div class="dash-stat-number"><?= $totalCandidates ?></div><div class="dash-stat-label">Candidates</div></div></div>
    </div>

    <!-- Election Control -->
    <div class="results-card">
      <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--blue-900);margin-bottom:1.25rem;">⚡ Election Control</h2>

      <?php if($election): ?>
      <!-- Current Status -->
      <div style="background:var(--gray-50);border-radius:var(--radius-md);padding:1.25rem;margin-bottom:1.5rem;border:1px solid var(--gray-200);">
        <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
          <div style="flex:1;">
            <strong style="font-size:1rem;color:var(--blue-900);"><?= e($election['election_name']) ?></strong><br>
            <?php if($election['start_date'] && $election['end_date']): ?>
            <span style="font-size:.85rem;color:var(--gray-500);">
              🗓 <?= date('M j, Y', strtotime($election['start_date'])) ?> &nbsp;
              ⏰ <?= date('g:i A', strtotime($election['start_date'])) ?> → <?= date('g:i A', strtotime($election['end_date'])) ?>
            </span>
            <?php endif; ?>
          </div>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
            <span class="badge <?= $election['is_active']?'badge-success':'badge-error' ?>">
              <?= $election['is_active']?'🟢 Voting Active':'🔴 Voting Inactive' ?>
            </span>
            <?php if($election['results_published']): ?>
            <span class="badge badge-gold">📢 Results Published</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Set Voting Date Form -->
      <?php if(!$election['is_active']): ?>
      <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:var(--radius-md);padding:1.5rem;margin-bottom:1.5rem;">
        <h3 style="font-size:1rem;color:var(--blue-800);margin-bottom:1rem;">📅 Set Voting Date</h3>
        <form method="POST" action="election_control.php">
          <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
          <input type="hidden" name="action" value="schedule">
          <div class="form-row" style="margin-bottom:1rem;">
            <div class="form-group" style="margin-bottom:0;">
              <label style="font-size:.85rem;font-weight:600;color:var(--gray-700);">Voting Date</label>
              <input type="date" class="form-control" name="voting_date"
                     min="<?= date('Y-m-d') ?>"
                     value="<?= $election['start_date'] ? date('Y-m-d', strtotime($election['start_date'])) : date('Y-m-d') ?>"
                     required>
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label style="font-size:.85rem;font-weight:600;color:var(--gray-700);">Election Name</label>
              <input type="text" class="form-control" name="election_name"
                     value="<?= e($election['election_name']) ?>"
                     placeholder="e.g. SRC General Elections 2024">
            </div>
          </div>
          <div style="background:rgba(30,77,140,.06);border-radius:var(--radius-sm);padding:.75rem;margin-bottom:1rem;font-size:.85rem;color:var(--blue-700);">
            ℹ️ Voting will automatically run from <strong>6:00 AM to 6:00 PM</strong> on the selected date and close automatically.
          </div>
          <button type="submit" class="btn btn-blue btn-sm">💾 Save Date</button>
        </form>
      </div>
      <?php endif; ?>

      <!-- Action Buttons -->
      <form method="POST" action="election_control.php" style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
        <?php if($election['is_active']): ?>
          <button type="submit" name="action" value="stop" class="btn btn-danger btn-sm"
                  onclick="return confirm('Stop the election now? Voting will close immediately.')">
            ⏹ Stop Election Now
          </button>
        <?php else: ?>
          <?php
            $today = date('Y-m-d');
            $votingDate = $election['start_date'] ? date('Y-m-d', strtotime($election['start_date'])) : '';
            $canStart = ($votingDate === $today);
          ?>
          <button type="submit" name="action" value="start" class="btn btn-success btn-sm"
                  <?= !$canStart ? 'disabled title="Voting can only be started on the set voting date"' : '' ?>
                  onclick="return confirm('Start voting now? It will auto-close at 6:00 PM today.')">
            ▶ Start Election
          </button>
          <?php if(!$canStart && $votingDate): ?>
          <span style="color:var(--gray-500);font-size:.85rem;align-self:center;">
            ⏳ Start button activates on <?= date('M j, Y', strtotime($election['start_date'])) ?>
          </span>
          <?php endif; ?>
        <?php endif; ?>

        <?php if(!$election['results_published'] && !$election['is_active'] && $totalVotes > 0): ?>
        <button type="submit" name="action" value="publish" class="btn btn-primary btn-sm"
                onclick="return confirm('Publish results? This will make them visible to all students.')">
          📢 Publish Results
        </button>
        <?php endif; ?>
      </form>
      <?php endif; ?>
    </div>

    <!-- Turnout -->
    <div class="results-card">
      <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--blue-900);margin-bottom:1.25rem;">📊 Voter Turnout</h2>
      <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:.9rem;">
        <span><?= $totalVoted ?> of <?= $totalStudents ?> students voted</span>
        <strong><?= $turnout ?>%</strong>
      </div>
      <div class="progress-bar" style="height:16px;"><div class="progress-fill" style="width:<?= $turnout ?>%"></div></div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
