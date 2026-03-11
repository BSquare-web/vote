<?php
require_once 'includes/config.php';
$pageTitle = 'Home';
$election = getElectionStatus();
$db = getDB();

// Announcements preview only
$announcements = $db->query("SELECT * FROM announcements WHERE is_published=1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
$endDate = $election ? $election['end_date'] : date('Y-m-d H:i:s', strtotime('+1 day'));

include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero" aria-label="Hero section">
  <div class="hero-grid">
    <div class="hero-content">
      <div class="hero-badge">🗳️ <?= $election && $election['is_active'] ? 'Voting Now Open' : 'University Elections' ?></div>
      <h1 class="hero-title">
        Your Vote,<br>Your Voice.
        <span class="accent">Shape Your Campus.</span>
      </h1>
      <p class="hero-desc">
        Participate in the <?= e($election['election_name'] ?? 'SRC General Elections 2024') ?>.
        Cast your vote securely for student leaders who will represent and champion your interests.
      </p>

      <?php if($election && $election['start_date']): ?>
      <div style="background:rgba(201,162,39,.12);border:1px solid rgba(201,162,39,.3);border-radius:var(--radius-md);padding:1rem 1.25rem;margin-bottom:1.5rem;display:inline-flex;align-items:center;gap:10px;">
        <span style="font-size:1.3rem;">🗓</span>
        <div>
          <div style="color:var(--gold-300);font-weight:700;font-size:.95rem;">
            Voting Date: <?= date('F j, Y', strtotime($election['start_date'])) ?>
          </div>
          <div style="color:rgba(255,255,255,.7);font-size:.82rem;">
            6:00 AM – 6:00 PM &nbsp;•&nbsp;
            <?php if($election['is_active']): ?>
              <span style="color:#4ade80;font-weight:600;">🟢 Voting is OPEN now</span>
            <?php elseif(date('Y-m-d') === date('Y-m-d', strtotime($election['start_date']))): ?>
              <span style="color:#fbbf24;font-weight:600;">⏳ Opens at 6:00 AM today</span>
            <?php else: ?>
              <span style="color:rgba(255,255,255,.6);">Coming soon</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="hero-actions">
        <?php if(empty($_SESSION['student_logged_in'])): ?>
        <a href="register.php" class="btn btn-primary btn-lg">Register to Vote</a>
        <a href="login.php" class="btn btn-secondary">Already Registered?</a>
        <?php else: ?>
        <a href="dashboard.php" class="btn btn-primary btn-lg">Go to Voting Booth</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right side: Countdown only when election is scheduled -->
    <div>
      <?php if($election && $election['end_date']): ?>
      <div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:var(--radius-xl);padding:2rem;backdrop-filter:blur(10px);">
        <div style="text-align:center;margin-bottom:1.5rem;">
          <div style="font-family:var(--font-display);color:var(--gold-300);font-size:1rem;text-transform:uppercase;letter-spacing:.1em;">
            <?= $election['is_active'] ? '⏳ Voting Closes In' : '📅 Next Election' ?>
          </div>
        </div>
        <div class="countdown-grid" id="countdown" data-end="<?= e($election['end_date']) ?>" style="justify-content:center;">
          <div class="countdown-unit"><span class="countdown-number" id="days">00</span><span class="countdown-label">Days</span></div>
          <div class="countdown-unit"><span class="countdown-number" id="hours">00</span><span class="countdown-label">Hours</span></div>
          <div class="countdown-unit"><span class="countdown-number" id="minutes">00</span><span class="countdown-label">Mins</span></div>
          <div class="countdown-unit"><span class="countdown-number" id="seconds">00</span><span class="countdown-label">Secs</span></div>
        </div>
        <?php if($election['is_active']): ?>
        <div style="text-align:center;margin-top:1.25rem;padding:.75rem;background:rgba(74,222,128,.1);border-radius:var(--radius-md);border:1px solid rgba(74,222,128,.3);">
          <span style="color:#4ade80;font-weight:700;font-size:.9rem;">🟢 Voting is currently OPEN</span>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section" style="background:white;">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">Process</span>
      <h2 class="section-title">How Voting Works</h2>
      <p class="section-desc">Simple, secure, and transparent — your democratic right in three easy steps.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon">📝</div>
        <h3 class="feature-title">1. Register</h3>
        <p class="feature-desc">Create your account using your university index number. Only eligible students within the approved range can register.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🔐</div>
        <h3 class="feature-title">2. Log In Securely</h3>
        <p class="feature-desc">Sign in with your index number and password on election day. Your session is protected with industry-standard security.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🗳️</div>
        <h3 class="feature-title">3. Cast Your Vote</h3>
        <p class="feature-desc">Select your preferred candidate for each position between 6:00 AM and 6:00 PM on the election date. You can only vote once.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">📊</div>
        <h3 class="feature-title">4. View Results</h3>
        <p class="feature-desc">After voting closes at 6:00 PM, the admin publishes official results with full vote counts for every position.</p>
      </div>
    </div>
  </div>
</section>

<!-- SECURITY -->
<section class="section" style="background:var(--gray-50);">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">Security</span>
      <h2 class="section-title">Built on Security & Trust</h2>
      <p class="section-desc">Our system implements OWASP best practices to ensure every vote is safe, private, and counted correctly.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card"><div class="feature-icon">🛡️</div><h3 class="feature-title">SQL Injection Protection</h3><p class="feature-desc">All database queries use prepared statements — no injection possible.</p></div>
      <div class="feature-card"><div class="feature-icon">🔒</div><h3 class="feature-title">Password Hashing</h3><p class="feature-desc">Passwords are hashed using bcrypt. Your credentials are never stored in plain text.</p></div>
      <div class="feature-card"><div class="feature-icon">🔑</div><h3 class="feature-title">CSRF Protection</h3><p class="feature-desc">Every form submission is validated with a unique token to prevent cross-site attacks.</p></div>
      <div class="feature-card"><div class="feature-icon">🚫</div><h3 class="feature-title">One Vote Per Student</h3><p class="feature-desc">Database-level constraints ensure every student can vote only once per position.</p></div>
      <div class="feature-card"><div class="feature-icon">⏰</div><h3 class="feature-title">Time-Locked Voting</h3><p class="feature-desc">Voting is only accepted between 6:00 AM and 6:00 PM on the official election date.</p></div>
      <div class="feature-card"><div class="feature-icon">⚡</div><h3 class="feature-title">Brute Force Prevention</h3><p class="feature-desc">Login attempts are rate-limited. Accounts are locked after repeated failed attempts.</p></div>
    </div>
  </div>
</section>

<!-- ANNOUNCEMENTS -->
<?php if(!empty($announcements)): ?>
<section class="section" style="background:white;">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">Updates</span>
      <h2 class="section-title">Latest Announcements</h2>
    </div>
    <div style="max-width:780px;margin:0 auto;">
      <?php foreach($announcements as $ann): ?>
      <div class="announcement-card">
        <h3 class="announcement-title"><?= e($ann['title']) ?></h3>
        <p class="announcement-body"><?= e($ann['message']) ?></p>
        <div class="announcement-date">📅 <?= date('F j, Y', strtotime($ann['created_at'])) ?></div>
      </div>
      <?php endforeach; ?>
      <div class="text-center mt-3">
        <a href="announcements.php" class="btn btn-outline">View All Announcements →</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
