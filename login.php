<?php
require_once 'includes/config.php';
$pageTitle = 'Login';
$error = '';

if (!empty($_SESSION['student_logged_in'])) {
    header('Location: dashboard.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');
    
    $indexNumber = trim($_POST['index_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip = getClientIP();
    
    if (empty($indexNumber) || empty($password)) {
        $error = 'Please enter your index number and password.';
    } elseif (checkBruteForce($indexNumber, $ip)) {
        $error = 'Too many failed attempts. Please wait 15 minutes before trying again.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM students WHERE index_number=? AND is_active=1 LIMIT 1");
        $stmt->execute([$indexNumber]);
        $student = $stmt->fetch();
        
        if ($student && password_verify($password, $student['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['student_logged_in'] = true;
            $_SESSION['student_name'] = $student['full_name'];
            $_SESSION['student_index'] = $student['index_number'];
            $_SESSION['has_voted'] = (bool)$student['has_voted'];
            
            // Update last login
            $db->prepare("UPDATE students SET last_login=NOW() WHERE id=?")->execute([$student['id']]);
            
            // Clear brute force logs
            $db->prepare("DELETE FROM login_attempts WHERE index_number=? OR ip_address=?")->execute([$indexNumber,$ip]);
            
            header('Location: dashboard.php'); exit;
        } else {
            logFailedLogin($indexNumber, $ip);
            // Generic error message to prevent user enumeration
            $error = 'Invalid index number or password. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<section class="form-page">
  <div class="form-card">
    <div class="form-header">
      <div class="form-icon">
        <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
      </div>
      <h1 class="form-title">Welcome Back</h1>
      <p class="form-subtitle">Sign in to access the voting booth</p>
    </div>
    
    <?php if($error): ?>
    <div class="alert alert-error">⚠️ <?= e($error) ?></div>
    <?php endif; ?>
    
    <?php $flash = getFlash(); if($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    
    <form method="POST" id="loginForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
      
      <div class="form-group">
        <label for="index_number">Index Number</label>
        <input type="text" class="form-control" id="index_number" name="index_number" placeholder="e.g. 5230100802" autocomplete="username" required maxlength="12">
      </div>
      
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" class="form-control" id="password" name="password" placeholder="Your password" autocomplete="current-password" required>
      </div>
      
      <button type="submit" class="btn btn-blue btn-full btn-lg" style="margin-top:.5rem;">Sign In</button>
    </form>
    
    <div class="form-footer">
      Don't have an account? <a href="register.php">Register here</a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
