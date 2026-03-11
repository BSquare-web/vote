<?php
// includes/security.php — OWASP-aligned security helpers
require_once __DIR__ . '/config.php';

/* ── Session Management ─────────────────────────────── */
function secureSessionStart(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),   // HTTPS only in production
            'httponly' => true,                         // Prevent JS access
            'samesite' => 'Strict'                      // CSRF protection
        ]);
        session_start();
        // Regenerate session ID on start to prevent fixation
        if (empty($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
        }
    }
}

function requireLogin(): void {
    secureSessionStart();
    if (empty($_SESSION['student_id'])) {
        header('Location: login.php?msg=login_required');
        exit;
    }
    // Session timeout check
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        header('Location: login.php?msg=session_expired');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function requireAdmin(): void {
    secureSessionStart();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ../login.php?msg=admin_required');
        exit;
    }
    if (!empty($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity']) > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        header('Location: login.php?msg=session_expired');
        exit;
    }
    $_SESSION['admin_last_activity'] = time();
}

/* ── CSRF Protection ────────────────────────────────── */
function generateCSRF(): string {
    secureSessionStart();
    if (empty($_SESSION['csrf_token']) || (time() - ($_SESSION['csrf_time'] ?? 0)) > CSRF_TOKEN_EXPIRE) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_time']  = time();
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF(string $token): bool {
    secureSessionStart();
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRF()) . '">';
}

/* ── Input Sanitization & Output Encoding ───────────── */
function sanitizeInput(string $input): string {
    return trim(htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function sanitizeOutput(string $input): string {
    return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/* ── Index Number Validation ────────────────────────── */
function validateIndexNumber(string $index): bool {
    // Must be purely numeric and within allowed range
    if (!ctype_digit($index)) return false;
    return ($index >= INDEX_MIN && $index <= INDEX_MAX);
}

/* ── Brute Force Protection ─────────────────────────── */
function checkLoginAttempts(string $indexNumber, string $ip): bool {
    $db = getDB();
    $cutoff = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts WHERE (index_number = ? OR ip_address = ?) AND attempted_at > ?"
    );
    $stmt->execute([$indexNumber, $ip, $cutoff]);
    return $stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

function recordLoginAttempt(string $indexNumber, string $ip): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO login_attempts (index_number, ip_address) VALUES (?, ?)");
    $stmt->execute([$indexNumber, $ip]);
}

function clearLoginAttempts(string $indexNumber, string $ip): void {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE index_number = ? OR ip_address = ?");
    $stmt->execute([$indexNumber, $ip]);
}

/* ── Password Validation ────────────────────────────── */
function validatePassword(string $password): array {
    $errors = [];
    if (strlen($password) < 8)              $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password))  $errors[] = 'Password must contain an uppercase letter.';
    if (!preg_match('/[a-z]/', $password))  $errors[] = 'Password must contain a lowercase letter.';
    if (!preg_match('/[0-9]/', $password))  $errors[] = 'Password must contain a number.';
    if (!preg_match('/[\W_]/', $password))  $errors[] = 'Password must contain a special character.';
    return $errors;
}

/* ── Security Headers ───────────────────────────────── */
function setSecurityHeaders(): void {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:;");
}

/* ── Client IP Helper ───────────────────────────────── */
function getClientIP(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
