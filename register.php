<?php
require_once 'includes/config.php';
$pageTitle = 'Register';
$errors = [];
$success = false;
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF($_POST['csrf_token'] ?? '');
    
    $indexNumber = trim($_POST['index_number'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $formData = compact('indexNumber','fullName','department','email');
    
    // Validate index number
    if (empty($indexNumber)) {
        $errors['index_number'] = 'Index number is required.';
    } elseif (!validateIndexNumber($indexNumber)) {
        $errors['index_number'] = 'Invalid index number. Must be between 5230100800 and 5230100899.';
    }
    
    // Validate full name
    if (empty($fullName)) {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($fullName) < 3 || strlen($fullName) > 100) {
        $errors['full_name'] = 'Full name must be between 3 and 100 characters.';
    } elseif (!preg_match('/^[a-zA-Z\s\-\.]+$/', $fullName)) {
        $errors['full_name'] = 'Full name may only contain letters, spaces, hyphens, and periods.';
    }
    
    // Validate department
    if (empty($department)) {
        $errors['department'] = 'Department is required.';
    }
    
    // Validate email
    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    
    // Validate password
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $errors['password'] = 'Password must contain at least one uppercase letter, one lowercase letter, and one number.';
    }
    
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        try {
            $db = getDB();
            // Check uniqueness
            $stmt = $db->prepare("SELECT id FROM students WHERE index_number=? OR email=?");
            $stmt->execute([$indexNumber, $email]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $checkIdx = $db->prepare("SELECT id FROM students WHERE index_number=?");
                $checkIdx->execute([$indexNumber]);
                if ($checkIdx->fetch()) {
                    $errors['index_number'] = 'This index number is already registered.';
                } else {
                    $errors['email'] = 'This email address is already registered.';
                }
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $db->prepare("INSERT INTO students(index_number,full_name,department,email,password_hash) VALUES(?,?,?,?,?)");
                $stmt->execute([$indexNumber, $fullName, $department, $email, $hash]);
                $success = true;
                $formData = [];
            }
        } catch (PDOException $e) {
            error_log("Registration error: ".$e->getMessage());
            $errors['general'] = 'Registration failed. Please try again.';
        }
    }
}

$departments = ['Computer Science','Engineering','Business Administration','Law','Medicine','Nursing','Accounting','Economics','Social Work','Fine Arts','Communications','Physical Education','Banking & Finance','Architecture','Agriculture','Education','Psychology','Pharmacy','Political Science','Mathematics'];
sort($departments);

include 'includes/header.php';
?>

<section class="form-page">
  <div class="form-card form-card-wide">
    <div class="form-header">
      <div class="form-icon">
        <svg viewBox="0 0 24 24"><path d="M12 2a5 5 0 1 0 0 10A5 5 0 0 0 12 2zM4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
      </div>
      <h1 class="form-title">Create Account</h1>
      <p class="form-subtitle">Register to participate in the student elections</p>
    </div>
    
    <?php if($success): ?>
    <div class="alert alert-success">
      <span>✅</span>
      <div><strong>Registration successful!</strong> You can now <a href="login.php">log in to vote</a>.</div>
    </div>
    <?php endif; ?>
    
    <?php if(!empty($errors['general'])): ?>
    <div class="alert alert-error">⚠️ <?= e($errors['general']) ?></div>
    <?php endif; ?>
    
    <?php if(!$success): ?>
    <form method="POST" id="registerForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(generateCSRF()) ?>">
      
      <div class="form-group">
        <label for="index_number">Index Number <span class="required">*</span></label>
        <input type="text" class="form-control <?= isset($errors['index_number'])?'is-invalid':'' ?>" id="index_number" name="index_number" value="<?= e($formData['indexNumber']??'') ?>" placeholder="e.g. 5230100802" autocomplete="off" maxlength="12">
        <?php if(isset($errors['index_number'])): ?>
        <div class="field-error">⚠ <?= e($errors['index_number']) ?></div>
        <?php else: ?>
        <div style="color:var(--gray-400);font-size:.78rem;margin-top:4px;">Eligible range: 5230100800 – 5230100899</div>
        <?php endif; ?>
      </div>
      
      <div class="form-group">
        <label for="full_name">Full Name <span class="required">*</span></label>
        <input type="text" class="form-control <?= isset($errors['full_name'])?'is-invalid':'' ?>" id="full_name" name="full_name" value="<?= e($formData['fullName']??'') ?>" placeholder="e.g. Emmanuel Kwame Asante" autocomplete="name" maxlength="100">
        <?php if(isset($errors['full_name'])): ?><div class="field-error">⚠ <?= e($errors['full_name']) ?></div><?php endif; ?>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label for="department">Department <span class="required">*</span></label>
          <select class="form-control <?= isset($errors['department'])?'is-invalid':'' ?>" id="department" name="department">
            <option value="">Select department...</option>
            <?php foreach($departments as $dept): ?>
            <option value="<?= e($dept) ?>" <?= ($formData['department']??'')===$dept?'selected':'' ?>><?= e($dept) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if(isset($errors['department'])): ?><div class="field-error">⚠ <?= e($errors['department']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
          <label for="email">Email Address <span class="required">*</span></label>
          <input type="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>" id="email" name="email" value="<?= e($formData['email']??'') ?>" placeholder="your@email.com" autocomplete="email">
          <?php if(isset($errors['email'])): ?><div class="field-error">⚠ <?= e($errors['email']) ?></div><?php endif; ?>
        </div>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label for="password">Password <span class="required">*</span></label>
          <input type="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>" id="password" name="password" placeholder="Min. 8 chars" autocomplete="new-password">
          <?php if(isset($errors['password'])): ?><div class="field-error">⚠ <?= e($errors['password']) ?></div>
          <?php else: ?><div style="color:var(--gray-400);font-size:.78rem;margin-top:4px;">Uppercase, lowercase & number required</div><?php endif; ?>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password <span class="required">*</span></label>
          <input type="password" class="form-control <?= isset($errors['confirm_password'])?'is-invalid':'' ?>" id="confirm_password" name="confirm_password" placeholder="Repeat password" autocomplete="new-password">
          <?php if(isset($errors['confirm_password'])): ?><div class="field-error">⚠ <?= e($errors['confirm_password']) ?></div><?php endif; ?>
        </div>
      </div>
      
      <div id="passwordStrength" style="margin-bottom:1rem;"></div>
      
      <button type="submit" class="btn btn-blue btn-full btn-lg">Create Account</button>
    </form>
    <?php endif; ?>
    
    <div class="form-footer">
      Already have an account? <a href="login.php">Log in here</a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
