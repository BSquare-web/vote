<?php
$basePath = '../';
require_once '../includes/config.php';
$pageTitle = 'Admin Login';
$error = '';

if (!empty($_SESSION['admin_logged_in'])) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip = getClientIP();
    
    if(empty($username)||empty($password)){$error='Enter credentials.';}
    elseif(checkBruteForce($username,$ip)){$error='Too many attempts. Wait 15 minutes.';}
    else{
        $db=getDB();
        $stmt=$db->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
        $stmt->execute([$username]);
        $admin=$stmt->fetch();
        if($admin&&password_verify($password,$admin['password_hash'])){
            session_regenerate_id(true);
            $_SESSION['admin_id']=$admin['admin_id'];
            $_SESSION['admin_logged_in']=true;
            $_SESSION['admin_name']=$admin['full_name'];
            $db->prepare("UPDATE admins SET last_login=NOW() WHERE admin_id=?")->execute([$admin['admin_id']]);
            header('Location: index.php');exit;
        }else{
            logFailedLogin($username,$ip);
            $error='Invalid credentials.';
        }
    }
}
include '../includes/header.php';
?>
<section class="form-page">
  <div class="form-card">
    <div class="form-header">
      <div class="form-icon"><svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg></div>
      <h1 class="form-title">Admin Panel</h1>
      <p class="form-subtitle">Restricted access — administrators only</p>
    </div>
    <?php if($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>
    <form method="POST" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" class="form-control" id="username" name="username" autocomplete="username" required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn-blue btn-full btn-lg" style="margin-top:.5rem;">Access Panel</button>
    </form>
    <div class="form-footer"><a href="../index.php">← Back to main site</a></div>
  </div>
</section>
<?php include '../includes/footer.php'; ?>
