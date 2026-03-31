<?php
// admin/genres.php
require_once '../includes/functions.php';
requireAdmin();
global $pdo;

// Handle actions
if($_SERVER['REQUEST_METHOD']==='POST') {
  $name = trim($_POST['name']??'');
  $icon = trim($_POST['icon']??'🎬');
  $slug = makeSlug($name);
  if($name && $slug) {
    $pdo->prepare("INSERT INTO genres (name,slug,icon) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),icon=VALUES(icon)")
        ->execute([$name,$slug,$icon]);
    flash('success','Genre saved!');
  }
  header('Location: genres.php'); exit;
}

if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $pdo->prepare("DELETE FROM genres WHERE id=?")->execute([(int)$_GET['delete']]);
  flash('success','Genre deleted.');
  header('Location: genres.php'); exit;
}

$genres = getGenres();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Genres</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar"><h1>Genres</h1></div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">
      <!-- Genre list -->
      <table class="data-table">
        <thead><tr><th>Icon</th><th>Name</th><th>Slug</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($genres as $g): ?>
          <tr>
            <td style="font-size:1.4rem"><?= $g['icon'] ?></td>
            <td><?= htmlspecialchars($g['name']) ?></td>
            <td style="color:var(--text3);font-size:.8rem"><?= $g['slug'] ?></td>
            <td>
              <a href="genres.php?delete=<?= $g['id'] ?>"
                 class="btn btn-sm" style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.25)"
                 onclick="return confirm('Delete this genre?')"><i class="fa fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Add genre form -->
      <div class="admin-form-card">
        <h2>Add Genre</h2>
        <form method="POST">
          <div class="form-group">
            <label>Emoji Icon</label>
            <input type="text" name="icon" class="form-control" value="🎬" required maxlength="4"
                   style="font-size:1.5rem;text-align:center;width:80px">
          </div>
          <div class="form-group">
            <label>Genre Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Horror" required>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Add Genre</button>
        </form>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
