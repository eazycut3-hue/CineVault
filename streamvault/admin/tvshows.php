<?php
// admin/tvshows.php
require_once '../includes/functions.php';
requireAdmin();
global $pdo;

if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $pdo->prepare("DELETE FROM movies WHERE id=? AND type='tvshow'")->execute([(int)$_GET['delete']]);
  flash('success','TV Show deleted.');
  header('Location: tvshows.php'); exit;
}

$st = $pdo->query("SELECT * FROM movies WHERE type='tvshow' ORDER BY created_at DESC");
$shows = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – TV Shows</title>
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
      <h1>TV Shows</h1>
      <a href="add-movie.php" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add TV Show</a>
    </div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <table class="data-table">
      <thead>
        <tr><th>Title</th><th>Year</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach($shows as $m): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <img src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
                   style="width:32px;height:46px;border-radius:4px;object-fit:cover"
                   onerror="this.style.display='none'" loading="lazy">
              <?= htmlspecialchars($m['title']) ?>
            </div>
          </td>
          <td><?= $m['release_year']??'–' ?></td>
          <td style="color:var(--gold)">⭐ <?= number_format((float)($m['rating']??0),1) ?></td>
          <td><span class="badge <?= $m['status']==='published'?'badge-green':'badge-yellow' ?>"><?= $m['status'] ?></span></td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="edit-movie.php?id=<?= $m['id'] ?>" class="btn btn-ghost btn-sm"><i class="fa fa-edit"></i></a>
              <a href="tvshows.php?delete=<?= $m['id'] ?>"
                 class="btn btn-sm" style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.25)"
                 onclick="return confirm('Delete this show?')"><i class="fa fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($shows)): ?>
        <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text3)">
          No TV shows yet. <a href="add-movie.php" style="color:var(--accent)">Add one</a>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
