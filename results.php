<?php
require_once 'includes/config.php';
$pageTitle = 'Election Results';
$db = getDB();
$election = getElectionStatus();

// Get vote counts per candidate grouped by position
$results = $db->query("
    SELECT c.candidate_id, c.name, c.position, c.department, c.photo_path,
           COUNT(v.vote_id) as vote_count
    FROM candidates c
    LEFT JOIN votes v ON c.candidate_id = v.candidate_id
    WHERE c.is_active = 1
    GROUP BY c.candidate_id
    ORDER BY c.position, vote_count DESC
")->fetchAll();

// Group by position
$byPosition = [];
$totalByPosition = [];
foreach ($results as $r) {
    $byPosition[$r['position']][] = $r;
    $totalByPosition[$r['position']] = ($totalByPosition[$r['position']] ?? 0) + $r['vote_count'];
}

$totalVotes = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalVoters = $db->query("SELECT COUNT(*) FROM students WHERE is_active=1")->fetchColumn();
$turnout = $totalVoters > 0 ? round(($db->query("SELECT COUNT(*) FROM students WHERE has_voted=1")->fetchColumn() / $totalVoters) * 100, 1) : 0;
$resultsPublished = $election && $election['results_published'];

include 'includes/header.php';
?>

<section class="section" style="background:linear-gradient(135deg,var(--blue-900),var(--blue-700));padding:3rem 2rem;">
  <div class="container" style="text-align:center;color:white;">
    <span class="section-tag">Live Stats</span>
    <h1 class="section-title" style="color:white;margin-bottom:.5rem;"><?= e($election['election_name'] ?? 'SRC Elections 2024') ?></h1>
    <p style="color:rgba(255,255,255,.7);margin-bottom:2rem;">Election Results <?= $resultsPublished ? '— Official' : '— Live Preview' ?></p>
    <div style="display:flex;justify-content:center;gap:3rem;flex-wrap:wrap;">
      <div><div style="font-family:var(--font-display);font-size:2.5rem;font-weight:900;color:var(--gold-400);"><?= $totalVotes ?></div><div style="color:rgba(255,255,255,.7);font-size:.85rem;">Total Votes Cast</div></div>
      <div><div style="font-family:var(--font-display);font-size:2.5rem;font-weight:900;color:var(--gold-400);"><?= $totalVoters ?></div><div style="color:rgba(255,255,255,.7);font-size:.85rem;">Registered Voters</div></div>
      <div><div style="font-family:var(--font-display);font-size:2.5rem;font-weight:900;color:var(--gold-400);"><?= $turnout ?>%</div><div style="color:rgba(255,255,255,.7);font-size:.85rem;">Voter Turnout</div></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if(!$resultsPublished && !$election['is_active']): ?>
    <div class="alert alert-info">📊 Final results will be officially published once the election closes and results are certified.</div>
    <?php endif; ?>
    
    <?php foreach($byPosition as $position => $candidates): ?>
    <?php $posTotal = $totalByPosition[$position] ?: 1; ?>
    <div class="results-card">
      <h2 class="results-position">🏛️ <?= e($position) ?></h2>
      <?php foreach($candidates as $i => $c): ?>
      <?php $pct = round(($c['vote_count'] / $posTotal) * 100, 1); ?>
      <div class="result-row <?= $i===0&&$c['vote_count']>0?'winner':'' ?>">
        <?php if($i===0&&$c['vote_count']>0): ?>
        <span class="winner-badge">🏆 Leading</span>
        <?php endif; ?>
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
  </div>
</section>

<?php include 'includes/footer.php'; ?>
