<?php
$basePath = '../';
require_once '../includes/config.php';
requireAdminLogin();
$pageTitle = 'Election Results';
$db = getDB();

$results = $db->query("
    SELECT c.candidate_id, c.name, c.position, c.department, COUNT(v.vote_id) as vote_count
    FROM candidates c
    LEFT JOIN votes v ON c.candidate_id = v.candidate_id
    WHERE c.is_active = 1
    GROUP BY c.candidate_id
    ORDER BY c.position, vote_count DESC
")->fetchAll();

$byPosition = [];
$totalByPos = [];
foreach($results as $r){
    $byPosition[$r['position']][] = $r;
    $totalByPos[$r['position']] = ($totalByPos[$r['position']]??0) + $r['vote_count'];
}

$totalVotes  = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalVoters = $db->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetchColumn();
$totalVoted  = $db->query("SELECT COUNT(*) FROM students WHERE has_voted=1")->fetchColumn();
$turnout     = $totalVoters > 0 ? round(($totalVoted/$totalVoters)*100,1) : 0;
$election    = getElectionStatus();

include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-content">
    <h1 class="admin-page-title">📈 Election Results</h1>

    <div class="alert alert-info" style="margin-bottom:1.5rem;">
      🔒 <strong>View Only</strong> — Votes are securely recorded and cannot be edited or deleted to ensure election integrity.
    </div>

    <div class="dashboard-stats" style="margin-bottom:1.5rem;">
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#dbeafe;">🗳️</div><div><div class="dash-stat-number"><?= $totalVotes ?></div><div class="dash-stat-label">Total Votes Cast</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#d1fae5;">👥</div><div><div class="dash-stat-number"><?= $totalVoted ?> / <?= $totalVoters ?></div><div class="dash-stat-label">Students Voted</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:var(--gold-100);">📊</div><div><div class="dash-stat-number"><?= $turnout ?>%</div><div class="dash-stat-label">Voter Turnout</div></div></div>
      <div class="dash-stat">
        <div class="dash-stat-icon" style="background:<?= $election&&$election['results_published']?'#d1fae5':'#fef3c7' ?>;">
          <?= $election&&$election['results_published']?'📢':'🔒' ?>
        </div>
        <div>
          <div class="dash-stat-number"><?= $election&&$election['results_published']?'Public':'Private' ?></div>
          <div class="dash-stat-label">Results Status</div>
        </div>
      </div>
    </div>

    <?php if($totalVotes === 0): ?>
    <div class="alert alert-warning">No votes have been cast yet.</div>
    <?php else: ?>
    <?php foreach($byPosition as $pos => $cands): ?>
    <?php $posTotal = $totalByPos[$pos] ?: 1; ?>
    <div class="results-card">
      <h2 class="results-position">🏛️ <?= e($pos) ?></h2>
      <?php foreach($cands as $i => $c): ?>
      <?php $pct = round(($c['vote_count']/$posTotal)*100,1); ?>
      <div class="result-row <?= ($i===0&&$c['vote_count']>0)?'winner':'' ?>">
        <?php if($i===0&&$c['vote_count']>0): ?><span class="winner-badge">🏆 Leading</span><?php endif; ?>
        <div class="result-info">
          <div class="result-name"><?= e($c['name']) ?></div>
          <div class="result-dept"><?= e($c['department']) ?></div>
        </div>
        <div class="progress-bar-wrap">
          <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
          <div class="result-votes"><?= $c['vote_count'] ?> vote<?= $c['vote_count']!=1?'s':'' ?></div>
        </div>
        <div class="result-percent"><?= $pct ?>%</div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
