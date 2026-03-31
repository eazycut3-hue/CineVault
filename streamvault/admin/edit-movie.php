<?php
// ============================================================
// admin/edit-movie.php  –  Edit Existing Movie / TV Show
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

$editId = (int)($_GET['id'] ?? 0);
if (!$editId) { header('Location: movies.php'); exit; }

$movie = getMovie($editId);
if (!$movie) { flash('error','Movie not found.'); header('Location: movies.php'); exit; }

$genres         = getGenres();
$pageTitle      = 'Edit: ' . $movie['title'];
$linkedGenreIds = array_column($movie['genres'] ?? [], 'id');

// ── Handle form submission ───────────────────────────────────
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title       = trim($_POST['title']        ?? '');
  $slug        = trim($_POST['slug']         ?? '') ?: makeSlug($title);
  $desc        = trim($_POST['description']  ?? '');
  $year        = (int)($_POST['release_year']?? 0) ?: null;
  $dur         = (int)($_POST['duration']    ?? 0) ?: null;
  $type        = in_array($_POST['type']??'',['movie','tvshow']) ? $_POST['type'] : 'movie';
  $status      = in_array($_POST['status']??'',['published','draft']) ? $_POST['status'] : 'published';
  $featured    = isset($_POST['is_featured']) ? 1 : 0;
  $trending    = isset($_POST['is_trending']) ? 1 : 0;
  $trailerUrl  = trim($_POST['trailer_url']  ?? '');
  $videoUrl    = trim($_POST['video_url']    ?? '');
  $backdropUrl = trim($_POST['backdrop']     ?? '');
  $genreIds    = array_map('intval', $_POST['genres'] ?? []);
  $language    = trim($_POST['language']     ?? 'en');
  $country     = trim($_POST['country']      ?? '');
  $tmdbId      = (int)($_POST['tmdb_id']    ?? 0) ?: null;

  if (!$title) $errors[] = 'Title is required.';

  // Poster handling
  $poster = $movie['poster'] ?? '';
  if (!empty($_FILES['poster']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
      if (!is_dir(UPLOAD_PATH.'posters')) mkdir(UPLOAD_PATH.'posters', 0755, true);
      $fname = 'posters/'.time().'_'.uniqid().'.'.$ext;
      if (move_uploaded_file($_FILES['poster']['tmp_name'], UPLOAD_PATH.$fname)) $poster = $fname;
    }
  } elseif (trim($_POST['poster_url'] ?? '')) {
    $poster = trim($_POST['poster_url']);
  }

  // Video file
  $videoFile = $movie['video_file'] ?? '';
  if (!empty($_FILES['video_file']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['mp4','webm','ogg','mkv'])) {
      if (!is_dir(UPLOAD_PATH.'videos')) mkdir(UPLOAD_PATH.'videos', 0755, true);
      $fname = 'videos/'.time().'_'.uniqid().'.'.$ext;
      if (move_uploaded_file($_FILES['video_file']['tmp_name'], UPLOAD_PATH.$fname)) $videoFile = $fname;
    }
  }

  if (empty($errors)) {
    $pdo->prepare("UPDATE movies SET
        title=?,slug=?,description=?,release_year=?,duration=?,type=?,status=?,
        is_featured=?,is_trending=?,poster=?,backdrop=?,trailer_url=?,video_url=?,
        video_file=?,language=?,country=?,tmdb_id=?,updated_at=NOW()
        WHERE id=?")
      ->execute([$title,$slug,$desc,$year,$dur,$type,$status,$featured,$trending,
                 $poster,$backdropUrl,$trailerUrl,$videoUrl,$videoFile,$language,$country,$tmdbId,$editId]);

    $pdo->prepare("DELETE FROM movie_genres WHERE movie_id=?")->execute([$editId]);
    foreach ($genreIds as $gid) {
      if ($gid > 0)
        $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id,genre_id) VALUES(?,?)")->execute([$editId,$gid]);
    }

    flash('success','Movie updated successfully!');
    header('Location: edit-movie.php?id='.$editId); exit;
  }
}

// Stats for the banner
$viewsSt = $pdo->prepare("SELECT views FROM movies WHERE id=?"); $viewsSt->execute([$editId]);
$wlSt    = $pdo->prepare("SELECT COUNT(*) FROM watchlist WHERE movie_id=?"); $wlSt->execute([$editId]);
$rtSt    = $pdo->prepare("SELECT COUNT(*),ROUND(AVG(score),1) FROM ratings WHERE movie_id=?"); $rtSt->execute([$editId]);
$cmSt    = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE movie_id=?"); $cmSt->execute([$editId]);
$views   = (int)$viewsSt->fetchColumn();
$wl      = (int)$wlSt->fetchColumn();
$rtRow   = $rtSt->fetch(PDO::FETCH_NUM);
$cm      = (int)$cmSt->fetchColumn();

// Seasons for TV shows
$seasonList = [];
if ($movie['type'] === 'tvshow') {
  $sSt = $pdo->prepare("SELECT s.*,(SELECT COUNT(*) FROM episodes WHERE season_id=s.id) AS ep_count
                         FROM seasons s WHERE s.movie_id=? ORDER BY s.number");
  $sSt->execute([$editId]);
  $seasonList = $sSt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – <?= htmlspecialchars($pageTitle) ?></title>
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
      <h1>Edit: <span style="color:var(--accent)"><?= htmlspecialchars($movie['title']) ?></span></h1>
      <div style="display:flex;gap:8px">
        <a href="../movie-detail.php?slug=<?= htmlspecialchars($movie['slug']) ?>"
           class="btn btn-ghost btn-sm" target="_blank"><i class="fa fa-eye"></i> View</a>
        <a href="../watch.php?id=<?= $editId ?>" class="btn btn-ghost btn-sm" target="_blank">
          <i class="fa fa-play"></i> Watch
        </a>
        <a href="<?= $movie['type']==='tvshow'?'tvshows':'movies' ?>.php"
           class="btn btn-ghost btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
      </div>
    </div>

    <?php $fl = flash('success'); if ($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?= $fl ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom:20px">
      <i class="fa fa-exclamation-circle"></i>
      <div><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    </div>
    <?php endif; ?>

    <!-- Quick stats -->
    <div class="stats-cards" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px">
      <div class="stat-card"><div class="ico">👁️</div><div class="val"><?= number_format($views) ?></div><div class="lbl">Views</div></div>
      <div class="stat-card"><div class="ico">🔖</div><div class="val"><?= number_format($wl) ?></div><div class="lbl">Watchlists</div></div>
      <div class="stat-card">
        <div class="ico">⭐</div>
        <div class="val"><?= $rtRow[0] ? $rtRow[1] : '–' ?></div>
        <div class="lbl"><?= $rtRow[0] ?> Ratings</div>
      </div>
      <div class="stat-card"><div class="ico">💬</div><div class="val"><?= $cm ?></div><div class="lbl">Reviews</div></div>
    </div>

    <form method="POST" enctype="multipart/form-data">
      <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">

        <!-- LEFT -->
        <div>
          <div class="admin-form-card">
            <h2>Basic Information</h2>
            <div class="form-group">
              <label>Title *</label>
              <input type="text" name="title" class="form-control"
                     value="<?= htmlspecialchars($movie['title']) ?>" required id="titleInput">
            </div>
            <div class="form-group">
              <label>URL Slug</label>
              <input type="text" name="slug" id="slugInput" class="form-control"
                     value="<?= htmlspecialchars($movie['slug']) ?>">
              <small style="color:var(--text3)">
                /movie-detail.php?slug=<strong id="slugPreview"><?= htmlspecialchars($movie['slug']) ?></strong>
              </small>
            </div>
            <div class="form-group">
              <label>Description</label>
              <textarea name="description" class="form-control" rows="6"
                        placeholder="Movie synopsis…"><?= htmlspecialchars($movie['description'] ?? '') ?></textarea>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Release Year</label>
                <input type="number" name="release_year" class="form-control"
                       min="1900" max="<?= date('Y')+3 ?>"
                       value="<?= $movie['release_year'] ?? '' ?>">
              </div>
              <div class="form-group">
                <label>Duration (min)</label>
                <input type="number" name="duration" class="form-control"
                       min="1" value="<?= $movie['duration'] ?? '' ?>" placeholder="120">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control">
                  <option value="movie"  <?= $movie['type']==='movie'?'selected':'' ?>>🎬 Movie</option>
                  <option value="tvshow" <?= $movie['type']==='tvshow'?'selected':'' ?>>📺 TV Show</option>
                </select>
              </div>
              <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="published" <?= $movie['status']==='published'?'selected':'' ?>>✅ Published</option>
                  <option value="draft"     <?= $movie['status']==='draft'?'selected':'' ?>>📝 Draft</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Language</label>
                <input type="text" name="language" class="form-control"
                       value="<?= htmlspecialchars($movie['language'] ?? 'en') ?>" maxlength="10">
              </div>
              <div class="form-group">
                <label>Country</label>
                <input type="text" name="country" class="form-control"
                       value="<?= htmlspecialchars($movie['country'] ?? '') ?>" placeholder="USA">
              </div>
            </div>
            <div class="form-group">
              <label>TMDB ID</label>
              <input type="number" name="tmdb_id" class="form-control"
                     value="<?= $movie['tmdb_id'] ?? '' ?>" placeholder="Optional">
            </div>
            <div style="display:flex;gap:24px;padding:14px 16px;background:var(--bg3);border-radius:10px">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="is_featured" style="accent-color:var(--accent)"
                       <?= $movie['is_featured'] ? 'checked' : '' ?>> ⭐ Featured on Home
              </label>
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="is_trending" style="accent-color:var(--accent)"
                       <?= $movie['is_trending'] ? 'checked' : '' ?>> 🔥 Trending
              </label>
            </div>
          </div>

          <!-- Video -->
          <div class="admin-form-card" style="margin-top:16px">
            <h2>Video & Streaming</h2>
            <div class="form-group">
              <label>Trailer URL <small style="color:var(--text3)">(YouTube embed URL)</small></label>
              <input type="url" name="trailer_url" class="form-control"
                     value="<?= htmlspecialchars($movie['trailer_url'] ?? '') ?>"
                     placeholder="https://www.youtube.com/embed/VIDEO_ID">
              <?php if ($movie['trailer_url'] ?? ''): ?>
              <a href="<?= htmlspecialchars($movie['trailer_url']) ?>" target="_blank"
                 style="font-size:.78rem;color:var(--accent);margin-top:4px;display:inline-block">
                ▶ Preview ↗
              </a>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label>Stream Video URL</label>
              <input type="url" name="video_url" class="form-control"
                     value="<?= htmlspecialchars($movie['video_url'] ?? '') ?>"
                     placeholder="https://… or embed URL">
            </div>
            <div class="form-group" style="margin-bottom:0">
              <label>Upload Video File <small style="color:var(--text3)">(MP4, max <?= ini_get('upload_max_filesize') ?>)</small></label>
              <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
              <?php if ($movie['video_file'] ?? ''): ?>
              <div style="margin-top:8px;padding:8px 12px;background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.25);border-radius:8px;font-size:.8rem;color:var(--text2)">
                ✅ <code><?= htmlspecialchars($movie['video_file']) ?></code>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Seasons (TV Shows) -->
          <?php if ($movie['type'] === 'tvshow'): ?>
          <div class="admin-form-card" style="margin-top:16px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
              <h2 style="margin:0">Seasons & Episodes</h2>
              <a href="episodes.php?show_id=<?= $editId ?>" class="btn btn-ghost btn-sm">
                <i class="fa fa-plus"></i> Manage
              </a>
            </div>
            <?php if (!empty($seasonList)): ?>
            <?php foreach ($seasonList as $s): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:11px 14px;background:var(--bg3);border-radius:8px;margin-bottom:8px">
              <div>
                <strong>Season <?= $s['number'] ?></strong>
                <?php if ($s['title']): ?>
                <span style="color:var(--text3);font-size:.82rem"> – <?= htmlspecialchars($s['title']) ?></span>
                <?php endif; ?>
              </div>
              <div style="display:flex;align-items:center;gap:10px">
                <span style="font-size:.8rem;color:var(--text3)"><?= $s['ep_count'] ?> eps</span>
                <a href="episodes.php?show_id=<?= $editId ?>&season_id=<?= $s['id'] ?>"
                   class="btn btn-ghost btn-sm" style="padding:5px 10px">Edit</a>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <p style="color:var(--text3);font-size:.88rem">
              No seasons yet.
              <a href="episodes.php?show_id=<?= $editId ?>" style="color:var(--accent)">Add seasons & episodes →</a>
            </p>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- RIGHT -->
        <div>
          <!-- Poster -->
          <div class="admin-form-card">
            <h2>Poster</h2>
            <img id="posterPreview"
                 src="<?= htmlspecialchars(posterUrl($movie['poster'] ?? '')) ?>"
                 alt="Poster"
                 style="width:100%;aspect-ratio:2/3;object-fit:cover;border-radius:10px;margin-bottom:12px;background:var(--bg)"
                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 200 300\'%3E%3Crect width=\'200\' height=\'300\' fill=\'%230f0f1a\'/%3E%3Ctext x=\'100\' y=\'155\' text-anchor=\'middle\' fill=\'%23333\' font-size=\'40\'%3E🎬%3C/text%3E%3C/svg%3E'">
            <div class="form-group">
              <label>Replace via URL</label>
              <input type="url" name="poster_url" class="form-control"
                     value="<?= str_starts_with($movie['poster'] ?? '', 'http') ? htmlspecialchars($movie['poster']) : '' ?>"
                     placeholder="https://…"
                     oninput="document.getElementById('posterPreview').src=this.value||document.getElementById('posterPreview').src">
            </div>
            <div class="form-group" style="margin:0">
              <label>Or Upload</label>
              <input type="file" name="poster" class="form-control" accept="image/*" data-preview="posterPreview">
            </div>
          </div>

          <!-- Backdrop -->
          <div class="admin-form-card" style="margin-top:14px">
            <h2>Backdrop</h2>
            <?php if ($movie['backdrop'] ?? ''): ?>
            <img src="<?= htmlspecialchars($movie['backdrop']) ?>" alt="Backdrop"
                 style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:8px;margin-bottom:10px"
                 onerror="this.style.display='none'">
            <?php endif; ?>
            <input type="url" name="backdrop" class="form-control"
                   value="<?= htmlspecialchars($movie['backdrop'] ?? '') ?>"
                   placeholder="https://image.tmdb.org/… (wide 16:9)">
          </div>

          <!-- Genres -->
          <div class="admin-form-card" style="margin-top:14px">
            <h2>Genres</h2>
            <div style="display:flex;flex-direction:column;gap:6px;max-height:250px;overflow-y:auto">
              <?php foreach ($genres as $g): ?>
              <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:6px 8px;border-radius:6px;transition:background .15s"
                     onmouseover="this.style.background='var(--bg3)'" onmouseout="this.style.background=''">
                <input type="checkbox" name="genres[]" value="<?= $g['id'] ?>"
                       style="accent-color:var(--accent)"
                       <?= in_array($g['id'], $linkedGenreIds) ? 'checked' : '' ?>>
                <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Save -->
          <button type="submit" class="btn btn-primary"
                  style="width:100%;justify-content:center;padding:14px;margin-top:14px">
            <i class="fa fa-save"></i> Save Changes
          </button>

          <!-- Delete -->
          <div style="margin-top:12px;padding:12px;border:1px solid rgba(239,68,68,.2);border-radius:10px">
            <a href="<?= $movie['type']==='tvshow'?'tvshows':'movies' ?>.php?delete=<?= $editId ?>"
               class="btn btn-sm"
               style="width:100%;justify-content:center;background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25)"
               onclick="return confirm('Delete \'<?= addslashes($movie['title']) ?>\'? This cannot be undone.')">
              <i class="fa fa-trash"></i> Delete Movie
            </a>
          </div>
        </div>
      </div>
    </form>
  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.getElementById('slugInput').addEventListener('input', function() {
  document.getElementById('slugPreview').textContent = this.value;
});
</script>
</body>
</html>
