<?php
// ============================================================
// admin/index.php  –  Admin Dashboard
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

$stats    = adminStats();
$recent   = getMovies(['limit'=>8,'order'=>'created_at DESC']);
$pageTitle = 'Admin Dashboard';

// Recent users
global $pdo;
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 8")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= SITE_NAME ?> Admin – Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>

<div class="admin-layout">
  <?php include 'sidebar.php'; ?>

  <main class="admin-main">
    <div class="admin-topbar">
      <h1>Dashboard</h1>
      <div style="display:flex;gap:10px">
        <a href="add-movie.php" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Movie</a>
        <a href="../index.php" class="btn btn-ghost btn-sm" target="_blank"><i class="fa fa-external-link-alt"></i> View Site</a>
      </div>
    </div>

    <!-- Flash messages -->
    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <!-- Stat cards -->
    <div class="stats-cards">
      <div class="stat-card">
        <div class="ico">🎬</div>
        <div class="val"><?= number_format($stats['movies']) ?></div>
        <div class="lbl">Movies</div>
      </div>
      <div class="stat-card">
        <div class="ico">📺</div>
        <div class="val"><?= number_format($stats['shows']) ?></div>
        <div class="lbl">TV Shows</div>
      </div>
      <div class="stat-card">
        <div class="ico">👥</div>
        <div class="val"><?= number_format($stats['users']) ?></div>
        <div class="lbl">Users</div>
      </div>
      <div class="stat-card">
        <div class="ico">💬</div>
        <div class="val"><?= number_format($stats['comments']) ?></div>
        <div class="lbl">Reviews</div>
      </div>
      <div class="stat-card">
        <div class="ico">👁️</div>
        <div class="val"><?= number_format($stats['views']) ?></div>
        <div class="lbl">Total Views</div>
      </div>
    </div>

    <!-- Quick TMDB import -->
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:28px">
      <h3 style="font-family:var(--font-head);font-size:1.2rem;letter-spacing:1px;margin-bottom:14px">
        ⚡ Quick TMDB Import
      </h3>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <input type="number" id="tmdbIdInput" placeholder="TMDB ID (e.g. 299536)"
               class="form-control" style="width:220px">
        <select id="tmdbTypeSelect" class="form-control" style="width:130px">
          <option value="movie">Movie</option>
          <option value="tvshow">TV Show</option>
        </select>
        <button onclick="importTMDB()" class="btn btn-primary">
          <i class="fa fa-download"></i> Import
        </button>
        <a href="https://www.themoviedb.org/movie" target="_blank" class="btn btn-ghost">
          <i class="fa fa-search"></i> Find TMDB IDs
        </a>
      </div>
      <p id="importMsg" style="margin-top:10px;font-size:.85rem;color:var(--text3)"></p>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
      <!-- Recent movies -->
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-family:var(--font-head);font-size:1.2rem;letter-spacing:1px">Recent Movies</h3>
          <a href="movies.php" class="see-all">Manage →</a>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>Title</th><th>Type</th><th>Rating</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach($recent as $m): ?>
            <tr>
              <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <div style="display:flex;align-items:center;gap:10px">
                  <img src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
                       style="width:32px;height:46px;border-radius:4px;object-fit:cover;flex:0 0 auto"
                       onerror="this.style.display='none'">
                  <?= htmlspecialchars($m['title']) ?>
                </div>
              </td>
              <td><span class="badge <?= $m['type']==='tvshow'?'badge-blue':'badge-green' ?>">
                <?= $m['type']==='tvshow'?'TV':'Movie' ?>
              </span></td>
              <td style="color:var(--gold)">⭐ <?= number_format((float)($m['rating']??0),1) ?></td>
              <td>
                <a href="edit-movie.php?id=<?= $m['id'] ?>" style="color:var(--accent);font-size:.8rem">Edit</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($recent)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--text3);padding:20px">No movies yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Recent users -->
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <h3 style="font-family:var(--font-head);font-size:1.2rem;letter-spacing:1px">Recent Users</h3>
          <a href="users.php" class="see-all">Manage →</a>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>User</th><th>Role</th><th>Plan</th><th>Joined</th></tr>
          </thead>
          <tbody>
            <?php foreach($recentUsers as $u): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($u['avatar']??'default.png') ?>"
                       onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($u['username']) ?>&background=e50914&color=fff&size=32'"
                       style="width:28px;height:28px;border-radius:50%;object-fit:cover">
                  <div>
                    <div style="font-weight:600;font-size:.85rem"><?= htmlspecialchars($u['username']) ?></div>
                    <div style="font-size:.75rem;color:var(--text3)"><?= htmlspecialchars($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge <?= $u['role']==='admin'?'badge-red':'badge-blue' ?>">
                <?= $u['role'] ?>
              </span></td>
              <td><span class="badge <?= $u['plan']==='premium'?'badge-yellow':($u['plan']==='basic'?'badge-green':'') ?>">
                <?= $u['plan'] ?>
              </span></td>
              <td style="color:var(--text3);font-size:.8rem"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
async function importTMDB() {
  const id   = document.getElementById('tmdbIdInput').value.trim();
  const type = document.getElementById('tmdbTypeSelect').value;
  const msg  = document.getElementById('importMsg');
  if(!id) { msg.textContent='Please enter a TMDB ID.'; msg.style.color='var(--accent)'; return; }
  msg.textContent='Importing…'; msg.style.color='var(--text3)';
  const fd = new FormData();
  fd.append('tmdb_id', id);
  fd.append('type', type);
  try {
    const res  = await fetch('../api/tmdb-import.php', { method:'POST', body:fd });
    const data = await res.json();
    if(data.success) {
      msg.style.color='#4ade80';
      msg.textContent=`✅ "${data.title}" imported! Movie ID: ${data.movie_id}`;
      document.getElementById('tmdbIdInput').value='';
    } else {
      msg.style.color='#f87171';
      msg.textContent='❌ '+data.message;
    }
  } catch(e) { msg.style.color='#f87171'; msg.textContent='❌ Network error.'; }
}
</script>
</body>
</html>
