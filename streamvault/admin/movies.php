<?php
// ============================================================
// admin/movies.php  –  Manage Movies
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

// Handle delete
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $pdo->prepare("DELETE FROM movies WHERE id=? AND type='movie'")->execute([(int)$_GET['delete']]);
  flash('success','Movie deleted.');
  header('Location: movies.php'); exit;
}

$page    = max(1,(int)($_GET['page']??1));
$perPage = 20; $offset = ($page-1)*$perPage;
$search  = trim($_GET['q']??'');

$where  = "WHERE type='movie'";
$params = [];
if($search) { $where .= " AND title LIKE ?"; $params[] = "%$search%"; }

$total   = (int)$pdo->prepare("SELECT COUNT(*) FROM movies $where")->execute($params)
           ? $pdo->query("SELECT COUNT(*) FROM movies $where".($params?" AND title LIKE '%$search%'":''))->fetchColumn() : 0;

$st = $pdo->prepare("SELECT * FROM movies $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$st->execute($params);
$movies = $st->fetchAll();
$pages  = ceil($total/$perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Movies</title>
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
      <h1>Movies</h1>
      <a href="add-movie.php" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Movie</a>
    </div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <!-- Search -->
    <form method="GET" style="display:flex;gap:10px;margin-bottom:20px">
      <input type="text" name="q" class="form-control" style="max-width:320px"
             placeholder="Search movies…" value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-ghost btn-sm"><i class="fa fa-search"></i> Search</button>
      <?php if($search): ?>
      <a href="movies.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php endif; ?>
    </form>

    <table class="data-table">
      <thead>
        <tr>
          <th width="50">#</th>
          <th>Title</th>
          <th>Year</th>
          <th>Rating</th>
          <th>Views</th>
          <th>Status</th>
          <th>Featured</th>
          <th width="140">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($movies as $m): ?>
        <tr>
          <td style="color:var(--text3)"><?= $m['id'] ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <img src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
                   style="width:36px;height:52px;border-radius:4px;object-fit:cover;flex:0 0 auto;background:var(--bg)"
                   onerror="this.style.display='none'" loading="lazy">
              <div>
                <div style="font-weight:600"><?= htmlspecialchars($m['title']) ?></div>
                <div style="font-size:.75rem;color:var(--text3)"><?= htmlspecialchars(truncate($m['description']??'',60)) ?></div>
              </div>
            </div>
          </td>
          <td><?= $m['release_year']??'–' ?></td>
          <td style="color:var(--gold)">⭐ <?= number_format((float)($m['rating']??0),1) ?></td>
          <td><?= number_format($m['views']??0) ?></td>
          <td>
            <span class="badge <?= $m['status']==='published'?'badge-green':'badge-yellow' ?>">
              <?= $m['status'] ?>
            </span>
          </td>
          <td>
            <?php if($m['is_featured']): ?>
            <span class="badge badge-yellow">✓ Featured</span>
            <?php else: ?>
            <span style="color:var(--text3);font-size:.78rem">–</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="edit-movie.php?id=<?= $m['id'] ?>" class="btn btn-ghost btn-sm" title="Edit">
                <i class="fa fa-edit"></i>
              </a>
              <a href="../movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>"
                 class="btn btn-ghost btn-sm" title="View" target="_blank">
                <i class="fa fa-eye"></i>
              </a>
              <a href="movies.php?delete=<?= $m['id'] ?>" class="btn btn-sm"
                 style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.25)"
                 title="Delete"
                 onclick="return confirm('Delete \'<?= addslashes($m['title']) ?>\'?')">
                <i class="fa fa-trash"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($movies)): ?>
        <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text3)">
          No movies found. <a href="add-movie.php" style="color:var(--accent)">Add one</a>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if($pages > 1): ?>
    <div class="pagination" style="justify-content:flex-start;padding:16px 0">
      <?php for($p=1;$p<=$pages;$p++): ?>
      <a href="?page=<?=$p?><?=$search?'&q='.urlencode($search):''?>"
         class="page-btn <?= $p===$page?'active':'' ?>"><?=$p?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
