<?php
require_once 'includes/config.php';
requireStudentLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
verifyCSRF($_POST['csrf_token'] ?? '');

$db = getDB();
$studentId = $_SESSION['student_id'];
$ip = getClientIP();

// Re-check student
$student = $db->prepare("SELECT * FROM students WHERE id=? AND is_active=1 LIMIT 1");
$student->execute([$studentId]);
$student = $student->fetch();

if (!$student) { session_destroy(); header('Location: login.php'); exit; }
if ($student['has_voted']) { header('Location: confirmation.php?already=1'); exit; }

// Check voting window (6am-6pm)
if (!isVotingOpen()) {
    flash('error', 'Voting is not currently open. Voting hours are 6:00 AM – 6:00 PM on election day.');
    header('Location: dashboard.php'); exit;
}

$votes = $_POST['votes'] ?? [];
if (empty($votes) || !is_array($votes)) {
    flash('error', 'No votes were submitted. Please select at least one candidate.');
    header('Location: dashboard.php'); exit;
}

try {
    $db->beginTransaction();

    foreach ($votes as $position => $candidateId) {
        $position = trim($position);
        $candidateId = (int)$candidateId;
        if (empty($position) || $candidateId <= 0) continue;

        // Verify candidate exists and belongs to position
        $verify = $db->prepare("SELECT candidate_id FROM candidates WHERE candidate_id=? AND position=? AND is_active=1");
        $verify->execute([$candidateId, $position]);
        if (!$verify->fetch()) continue;

        $stmt = $db->prepare("INSERT INTO votes(student_id,candidate_id,position,ip_address) VALUES(?,?,?,?)");
        $stmt->execute([$studentId, $candidateId, $position, $ip]);
    }

    $db->prepare("UPDATE students SET has_voted=1 WHERE id=?")->execute([$studentId]);
    $_SESSION['has_voted'] = true;
    $db->commit();
    header('Location: confirmation.php'); exit;

} catch (PDOException $e) {
    $db->rollBack();
    error_log("Vote error: ".$e->getMessage());
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        flash('error', 'You have already voted for one or more positions.');
    } else {
        flash('error', 'Voting failed. Please try again.');
    }
    header('Location: dashboard.php'); exit;
}
