<?php
$basePath = '../';
require_once '../includes/config.php';
requireAdminLogin();
$pageTitle = 'Manage Students';
$db = getDB();

$search = trim($_GET['q']??'');
$sql = "SELECT * FROM students WHERE 1=1";
$params = [];
if($search){
    $sql .= " AND (index_number LIKE ? OR full_name LIKE ? OR email LIKE ? OR department LIKE ?)";
    $params = ["%$search%","%$search%","%$search%","%$search%"];
}
$sql .= " ORDER BY registered_at DESC LIMIT 500";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$total = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$voted = $db->query("SELECT COUNT(*) FROM students WHERE has_voted=1")->fetchColumn();

include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-content">
    <h1 class="admin-page-title">👥 Student Management</h1>

    <?php $f=getFlash(); if($f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>

    <!-- Summary -->
    <div class="dashboard-stats" style="margin-bottom:1.5rem;">
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#dbeafe;">👥</div><div><div class="dash-stat-number"><?= $total ?></div><div class="dash-stat-label">Total Registered</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#d1fae5;">✅</div><div><div class="dash-stat-number"><?= $voted ?></div><div class="dash-stat-label">Voted</div></div></div>
      <div class="dash-stat"><div class="dash-stat-icon" style="background:#fef3c7;">⏳</div><div><div class="dash-stat-number"><?= $total-$voted ?></div><div class="dash-stat-label">Not Yet Voted</div></div></div>
    </div>

    <!-- Search -->
    <form method="GET" style="margin-bottom:1.5rem;display:flex;gap:.75rem;flex-wrap:wrap;">
      <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search by name, index number, email..." style="max-width:380px;">
      <button type="submit" class="btn btn-blue">🔍 Search</button>
      <?php if($search): ?><a href="students.php" class="btn btn-outline">✕ Clear</a><?php endif; ?>
    </form>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Index Number</th>
            <th>Full Name</th>
            <th>Department</th>
            <th>Email</th>
            <th>Voting Status</th>
            <th>Registered</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($students)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--gray-400);padding:2rem;">No students found.</td></tr>
          <?php else: ?>
          <?php foreach($students as $i=>$s): ?>
          <tr>
            <td style="color:var(--gray-400);"><?= $i+1 ?></td>
            <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:.82rem;"><?= e($s['index_number']) ?></code></td>
            <td><strong><?= e($s['full_name']) ?></strong></td>
            <td><?= e($s['department']) ?></td>
            <td style="font-size:.85rem;"><?= e($s['email']) ?></td>
            <td>
              <?php if($s['has_voted']): ?>
                <span class="badge badge-success">✅ Voted</span>
              <?php else: ?>
                <span class="badge badge-warning">⏳ Pending</span>
              <?php endif; ?>
            </td>
            <td style="font-size:.82rem;color:var(--gray-500);"><?= date('M j, Y', strtotime($s['registered_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
