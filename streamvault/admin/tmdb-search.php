<?php
// ============================================================
// admin/tmdb-search.php  –  Search & Bulk Import from TMDB
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

$query   = trim($_GET['q']    ?? '');
$type    = in_array($_GET['type']??'','movie,tv') ? $_GET['type'] : 'movie';
$page    = max(1,(int)($_GET['page']??1));
$results = [];
$totalPages = 0;

if ($query && TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE') {
  $endpoint = $type === 'tv' ? '/search/tv' : '/search/movie';
  $data = tmdbGet($endpoint, ['query'=>$query,'page'=>$page,'language'=>'en-US']);
  $results    = $data['results']    ?? [];
  $totalPages = min(10, $data['total_pages'] ?? 0);
}

// Check which TMDB IDs are already imported
$existingTmdbIds = [];
if (!empty($results)) {
  global $pdo;
  $ids = implode(',', array_map('intval', array_column($results,'id')));
  if ($ids) {
    $st = $pdo->query("SELECT tmdb_id FROM movies WHERE tmdb_id IN ($ids)");
    $existingTmdbIds = $st->fetchAll(PDO::FETCH_COLUMN);
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – TMDB Import</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
<style>
.tmdb-card {
  display:flex; gap:14px; align-items:flex-start;
  background:var(--surface); border:1px solid var(--border);
  border-radius:12px; padding:14px; transition:border-color .2s;
}
.tmdb-card:hover { border-color:rgba(229,9,20,.4); }
.tmdb-card img { width:70px; min-width:70px; height:105px; border-radius:8px; object-fit:cover; background:var(--bg); }
.tmdb-card .meta { flex:1; min-width:0; }
.tmdb-card h4 { font-size:.95rem; font-weight:700; margin-bottom:4px; }
.tmdb-card .info { font-size:.78rem; color:var(--text3); margin-bottom:8px; display:flex; gap:12px; flex-wrap:wrap; }
.tmdb-card p { font-size:.82rem; color:var(--text2); line-height:1.5; }
</style>
</head>
<body>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <h1>TMDB Import</h1>
      <a href="index.php" class="btn btn-ghost btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
    </div>

    <?php if (TMDB_API_KEY === 'YOUR_TMDB_API_KEY_HERE'): ?>
    <div class="alert alert-danger" style="margin-bottom:24px">
      <i class="fa fa-exclamation-triangle"></i>
      TMDB API key not configured.
      <a href="settings.php" style="color:inherit;font-weight:700;margin-left:4px">Configure in Settings →</a>
    </div>
    <?php endif; ?>

    <!-- Search form -->
    <div class="admin-form-card" style="margin-bottom:24px">
      <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
        <input type="text" name="q" class="form-control"
               style="flex:1;min-width:200px" placeholder="Search movies or TV shows on TMDB…"
               value="<?= htmlspecialchars($query) ?>" autofocus>
        <select name="type" class="form-control" style="width:140px">
          <option value="movie" <?= $type==='movie'?'selected':'' ?>>🎬 Movies</option>
          <option value="tv"    <?= $type==='tv'?'selected':'' ?>>📺 TV Shows</option>
        </select>
        <button class="btn btn-primary"><i class="fa fa-search"></i> Search TMDB</button>
      </form>
    </div>

    <!-- Results -->
    <?php if ($query && empty($results)): ?>
    <div class="empty-state" style="padding:40px">
      <div class="icon">🔍</div>
      <h3>No results found</h3>
      <p>Try different search terms.</p>
    </div>
    <?php elseif (!empty($results)): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
      <p style="color:var(--text3);font-size:.88rem">
        <?= count($results) ?> results for "<strong style="color:var(--text)"><?= htmlspecialchars($query) ?></strong>"
        · Page <?= $page ?> of <?= $totalPages ?>
      </p>
      <div style="display:flex;gap:8px">
        <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>" class="btn btn-ghost btn-sm">← Prev</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>" class="btn btn-ghost btn-sm">Next →</a>
        <?php endif; ?>
      </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:12px" id="resultsList">
      <?php foreach ($results as $r):
        $tmdbId     = $r['id'];
        $title      = $r['title'] ?? $r['name'] ?? 'Unknown';
        $overview   = truncate($r['overview'] ?? '', 160);
        $year       = substr($r['release_date'] ?? $r['first_air_date'] ?? '', 0, 4);
        $rating     = round($r['vote_average'] ?? 0, 1);
        $poster     = $r['poster_path'] ? TMDB_IMG.'w92'.$r['poster_path'] : '';
        $imported   = in_array($tmdbId, $existingTmdbIds);
        $importType = $type === 'tv' ? 'tvshow' : 'movie';
      ?>
      <div class="tmdb-card" id="card-<?= $tmdbId ?>">
        <img src="<?= htmlspecialchars($poster) ?>" alt="<?= htmlspecialchars($title) ?>"
             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 70 105\'%3E%3Crect width=\'70\' height=\'105\' fill=\'%230f0f1a\'/%3E%3Ctext x=\'35\' y=\'57\' text-anchor=\'middle\' fill=\'%23333\' font-size=\'28\'%3E🎬%3C/text%3E%3C/svg%3E'">
        <div class="meta">
          <h4><?= htmlspecialchars($title) ?></h4>
          <div class="info">
            <?php if ($year): ?><span>📅 <?= $year ?></span><?php endif; ?>
            <span style="color:var(--gold)">⭐ <?= $rating ?>/10</span>
            <span style="color:var(--text3)">TMDB #<?= $tmdbId ?></span>
          </div>
          <?php if ($overview): ?>
          <p><?= htmlspecialchars($overview) ?></p>
          <?php endif; ?>
        </div>
        <div style="flex:0 0 auto;display:flex;flex-direction:column;gap:8px;align-items:flex-end">
          <?php if ($imported): ?>
          <span class="badge badge-green" id="badge-<?= $tmdbId ?>">✅ Imported</span>
          <?php else: ?>
          <button class="btn btn-primary btn-sm" id="badge-<?= $tmdbId ?>"
                  onclick="importOne(<?= $tmdbId ?>,'<?= $importType ?>')">
            <i class="fa fa-download"></i> Import
          </button>
          <?php endif; ?>
          <a href="https://www.themoviedb.org/<?= $type==='tv'?'tv':'movie' ?>/<?= $tmdbId ?>"
             target="_blank" class="btn btn-ghost btn-sm">
            <i class="fa fa-external-link-alt"></i> TMDB
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Bottom pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination" style="justify-content:flex-start;padding:20px 0">
      <?php for ($p = max(1,$page-2); $p <= min($totalPages,$page+2); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"
         class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <!-- Landing state -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-top:8px">
      <?php
      // Show trending from TMDB as suggestions
      $trending = TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE'
        ? (tmdbGet('/trending/'.($type==='tv'?'tv':'movie').'/week',['language'=>'en-US'])['results'] ?? [])
        : [];
      foreach (array_slice($trending, 0, 12) as $r):
        $title   = $r['title'] ?? $r['name'] ?? '';
        $year    = substr($r['release_date'] ?? $r['first_air_date'] ?? '', 0, 4);
        $poster  = $r['poster_path'] ? TMDB_IMG.'w185'.$r['poster_path'] : '';
        $imp     = in_array($r['id'], $existingTmdbIds);
        $impType = $type === 'tv' ? 'tvshow' : 'movie';
      ?>
      <div style="background:var(--surface);border:1px solid var(--border);border-radius:12px;overflow:hidden;position:relative">
        <img src="<?= htmlspecialchars($poster) ?>" alt="<?= htmlspecialchars($title) ?>"
             style="width:100%;aspect-ratio:2/3;object-fit:cover"
             onerror="this.style.display='none'">
        <div style="position:absolute;top:8px;right:8px">
          <?php if ($imp): ?>
          <span class="badge badge-green" style="font-size:.65rem">✅ In DB</span>
          <?php endif; ?>
        </div>
        <div style="padding:10px">
          <div style="font-weight:600;font-size:.85rem;margin-bottom:4px"><?= htmlspecialchars(truncate($title,30)) ?></div>
          <div style="font-size:.75rem;color:var(--text3);margin-bottom:8px">
            <?= $year ?> · ⭐ <?= round($r['vote_average']??0,1) ?>
          </div>
          <?php if (!$imp): ?>
          <button class="btn btn-primary btn-sm" style="width:100%;justify-content:center"
                  id="badge-<?= $r['id'] ?>"
                  onclick="importOne(<?= $r['id'] ?>,'<?= $impType ?>')">
            <i class="fa fa-download"></i> Import
          </button>
          <?php else: ?>
          <span class="badge badge-green" style="display:block;text-align:center">Already imported</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (empty($trending) && TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE'): ?>
    <p style="color:var(--text3);text-align:center;margin-top:30px">
      Search for a movie or TV show above to import it.
    </p>
    <?php endif; ?>
    <?php endif; ?>
  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
async function importOne(tmdbId, type) {
  const btn = document.getElementById('badge-'+tmdbId);
  if (!btn) return;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Importing…';

  const fd = new FormData();
  fd.append('tmdb_id', tmdbId);
  fd.append('type', type);

  try {
    const res  = await fetch('../api/tmdb-import.php', { method:'POST', body:fd });
    const data = await res.json();
    if (data.success) {
      btn.outerHTML = `<span class="badge badge-green" id="badge-${tmdbId}">✅ Imported</span>`;
      showToast('Imported: '+data.title, 'success');
    } else {
      btn.innerHTML = '<i class="fa fa-download"></i> Import';
      btn.disabled = false;
      showToast(data.message, 'error');
    }
  } catch(e) {
    btn.innerHTML = '<i class="fa fa-download"></i> Import';
    btn.disabled = false;
    showToast('Network error', 'error');
  }
}

function showToast(msg, type) {
  const icons = { success:'✅', error:'❌', info:'ℹ️' };
  const d = document.createElement('div');
  d.className = `toast ${type}`;
  d.innerHTML = `<span>${icons[type]||'💬'}</span><span>${msg}</span>`;
  document.getElementById('toastContainer')?.appendChild(d) || document.body.appendChild(d);
  setTimeout(()=>d.remove(), 3200);
}
</script>

<!-- Toast container -->
<div id="toastContainer" class="toast-container"></div>
</body>
</html>
