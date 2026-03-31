<?php
// ============================================================
// admin/comments.php  –  Moderate Reviews
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $pdo->prepare("DELETE FROM comments WHERE id=?")->execute([(int)$_GET['delete']]);
  flash('success','Review deleted.');
  header('Location: comments.php'); exit;
}

$st = $pdo->query("SELECT c.*,u.username,u.avatar,m.title AS movie_title,m.slug AS movie_slug
                   FROM comments c
                   JOIN users u ON u.id=c.user_id
                   JOIN movies m ON m.id=c.movie_id
                   ORDER BY c.created_at DESC LIMIT 200");
$comments = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Reviews</title>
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
      <h1>Reviews <span style="font-size:1rem;color:var(--text3);font-family:var(--font-body)">(<?= count($comments) ?>)</span></h1>
    </div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <table class="data-table">
      <thead>
        <tr><th>User</th><th>Movie</th><th>Comment</th><th>Date</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach($comments as $c): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px;min-width:120px">
              <img src="../uploads/<?= htmlspecialchars($c['avatar']??'default.png') ?>"
                   onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($c['username']) ?>&background=e50914&color=fff&size=28'"
                   style="width:28px;height:28px;border-radius:50%">
              <span style="font-weight:600;font-size:.85rem"><?= htmlspecialchars($c['username']) ?></span>
            </div>
          </td>
          <td style="max-width:150px">
            <a href="../movie-detail.php?slug=<?= htmlspecialchars($c['movie_slug']) ?>"
               style="color:var(--accent);font-size:.83rem" target="_blank">
              <?= htmlspecialchars(truncate($c['movie_title'],40)) ?>
            </a>
          </td>
          <td style="max-width:300px">
            <p style="font-size:.85rem;color:var(--text2);line-height:1.5">
              <?= htmlspecialchars(truncate($c['body'],120)) ?>
            </p>
          </td>
          <td style="color:var(--text3);font-size:.78rem;white-space:nowrap">
            <?= date('M j, Y', strtotime($c['created_at'])) ?>
          </td>
          <td>
            <a href="comments.php?delete=<?= $c['id'] ?>"
               class="btn btn-sm" style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.25)"
               onclick="return confirm('Delete this review?')">
              <i class="fa fa-trash"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($comments)): ?>
        <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text3)">No reviews yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
