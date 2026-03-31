<?php
// ============================================================
// admin/users.php  –  Manage Users
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

// Handle actions
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $uid = (int)$_GET['delete'];
  if($uid !== (int)$_SESSION['user_id']) {
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
    flash('success','User deleted.');
  }
  header('Location: users.php'); exit;
}

if(isset($_GET['toggle_role']) && is_numeric($_GET['toggle_role'])) {
  $uid = (int)$_GET['toggle_role'];
  $st  = $pdo->prepare("SELECT role FROM users WHERE id=?"); $st->execute([$uid]);
  $cur = $st->fetchColumn();
  $new = $cur==='admin' ? 'user' : 'admin';
  $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$new,$uid]);
  flash('success','Role updated to '.$new.'.');
  header('Location: users.php'); exit;
}

$search = trim($_GET['q']??'');
$where  = $search ? "WHERE username LIKE ? OR email LIKE ?" : '';
$params = $search ? ["%$search%","%$search%"] : [];

$st    = $pdo->prepare("SELECT u.*,
         (SELECT COUNT(*) FROM watchlist WHERE user_id=u.id) AS wl_count,
         (SELECT COUNT(*) FROM comments  WHERE user_id=u.id) AS cm_count
         FROM users u $where ORDER BY u.created_at DESC");
$st->execute($params);
$users = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Users</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <h1>Users <span style="font-size:1rem;color:var(--text3);font-family:var(--font-body)">(<?= count($users) ?>)</span></h1>
    </div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <form method="GET" style="display:flex;gap:10px;margin-bottom:20px">
      <input type="text" name="q" class="form-control" style="max-width:300px"
             placeholder="Search users…" value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-ghost btn-sm"><i class="fa fa-search"></i> Search</button>
      <?php if($search): ?><a href="users.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
    </form>

    <table class="data-table">
      <thead>
        <tr><th>User</th><th>Role</th><th>Plan</th><th>Watchlist</th><th>Reviews</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach($users as $u): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <img src="../uploads/<?= htmlspecialchars($u['avatar']??'default.png') ?>"
                   onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($u['username']) ?>&background=e50914&color=fff&size=36'"
                   style="width:36px;height:36px;border-radius:50%;object-fit:cover">
              <div>
                <div style="font-weight:600"><?= htmlspecialchars($u['username']) ?></div>
                <div style="font-size:.75rem;color:var(--text3)"><?= htmlspecialchars($u['email']) ?></div>
              </div>
            </div>
          </td>
          <td><span class="badge <?= $u['role']==='admin'?'badge-red':'badge-blue' ?>"><?= $u['role'] ?></span></td>
          <td><span class="badge <?= $u['plan']==='premium'?'badge-yellow':($u['plan']==='basic'?'badge-green':'') ?>"><?= $u['plan'] ?></span></td>
          <td><?= $u['wl_count'] ?></td>
          <td><?= $u['cm_count'] ?></td>
          <td style="color:var(--text3);font-size:.8rem"><?= date('M j, Y',strtotime($u['created_at'])) ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <?php if($u['id'] !== (int)$_SESSION['user_id']): ?>
              <a href="users.php?toggle_role=<?= $u['id'] ?>"
                 class="btn btn-ghost btn-sm" title="Toggle Role"
                 onclick="return confirm('Toggle role for <?= addslashes($u['username']) ?>?')">
                <i class="fa fa-shield-alt"></i>
              </a>
              <a href="users.php?delete=<?= $u['id'] ?>"
                 class="btn btn-sm" style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.25)"
                 title="Delete" onclick="return confirm('Delete user <?= addslashes($u['username']) ?>?')">
                <i class="fa fa-trash"></i>
              </a>
              <?php else: ?>
              <span style="font-size:.78rem;color:var(--text3);padding:6px">(You)</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($users)): ?>
        <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text3)">No users found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
