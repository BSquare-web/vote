<?php
require_once '../includes/config.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
verifyCSRF($_POST['csrf_token'] ?? '');

$db = getDB();
$action = $_POST['action'] ?? '';

switch ($action) {

    case 'schedule':
        $votingDate = $_POST['voting_date'] ?? '';
        $electionName = trim($_POST['election_name'] ?? 'SRC General Elections 2024');

        if (!$votingDate || !strtotime($votingDate)) {
            flash('error', 'Invalid voting date.');
            header('Location: index.php'); exit;
        }

        // 6:00 AM to 6:00 PM on the selected date
        $startDate = $votingDate . ' 06:00:00';
        $endDate   = $votingDate . ' 18:00:00';

        $election = $db->query("SELECT id FROM election_settings LIMIT 1")->fetch();
        if ($election) {
            $db->prepare("UPDATE election_settings SET election_name=?, start_date=?, end_date=?, is_active=0 WHERE id=?")
               ->execute([$electionName, $startDate, $endDate, $election['id']]);
        } else {
            $db->prepare("INSERT INTO election_settings (election_name, start_date, end_date, is_active) VALUES (?,?,?,0)")
               ->execute([$electionName, $startDate, $endDate]);
        }
        flash('success', 'Voting date set to ' . date('F j, Y', strtotime($votingDate)) . ' (6:00 AM – 6:00 PM).');
        break;

    case 'start':
        // Only allow starting on the set voting date
        $election = $db->query("SELECT * FROM election_settings LIMIT 1")->fetch();
        if (!$election) { flash('error', 'No election scheduled.'); break; }

        $today = date('Y-m-d');
        $votingDay = date('Y-m-d', strtotime($election['start_date']));
        if ($today !== $votingDay) {
            flash('error', 'Election can only be started on the scheduled voting date (' . date('M j, Y', strtotime($election['start_date'])) . ').');
            break;
        }

        // Set start to now, keep end at 6pm today
        $endToday = $today . ' 18:00:00';
        $db->prepare("UPDATE election_settings SET is_active=1, start_date=NOW(), end_date=? WHERE id=?")
           ->execute([$endToday, $election['id']]);
        flash('success', 'Election started! Voting is now open and will auto-close at 6:00 PM.');
        break;

    case 'stop':
        $db->query("UPDATE election_settings SET is_active=0 LIMIT 1");
        flash('success', 'Election stopped. Voting is now closed.');
        break;

    case 'publish':
        $db->query("UPDATE election_settings SET results_published=1 LIMIT 1");
        flash('success', 'Results have been published and are now visible to students.');
        break;
}

header('Location: index.php');
exit;
