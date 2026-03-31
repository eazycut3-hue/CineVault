<?php
// ============================================================
// admin/add-movie.php  &  admin/edit-movie.php (combined)
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

$editId = (int)($_GET['id'] ?? 0);
$movie  = $editId ? getMovie($editId) : null;
$genres = getGenres();
$isEdit = (bool)$movie;
$pageTitle = $isEdit ? 'Edit: '.$movie['title'] : 'Add New Content';

// ── Handle form submission ───────────────────────────────────
$errors = [];
if($_SERVER['REQUEST_METHOD']==='POST') {
  $title       = trim($_POST['title']??'');
  $slug        = trim($_POST['slug']??'') ?: makeSlug($title);
  $desc        = trim($_POST['description']??'');
  $year        = (int)($_POST['release_year']??0) ?: null;
  $dur         = (int)($_POST['duration']??0) ?: null;
  $type        = in_array($_POST['type']??'',['movie','tvshow']) ? $_POST['type'] : 'movie';
  $status      = in_array($_POST['status']??'',['published','draft']) ? $_POST['status'] : 'draft';
  $featured    = isset($_POST['is_featured']) ? 1 : 0;
  $trending    = isset($_POST['is_trending']) ? 1 : 0;
  $trailerUrl  = trim($_POST['trailer_url']??'');
  $videoUrl    = trim($_POST['video_url']??'');
  $backdropUrl = trim($_POST['backdrop']??'');
  $genreIds    = array_map('intval', $_POST['genres']??[]);
  $language    = trim($_POST['language']??'en');
  $tmdbId      = (int)($_POST['tmdb_id']??0) ?: null;

  if(!$title) $errors[] = 'Title is required.';

  // Check slug uniqueness
  if(!$isEdit) {
    $stSlug = $pdo->prepare("SELECT id FROM movies WHERE slug=?");
    $stSlug->execute([$slug]);
    if($stSlug->fetch()) $slug .= '-'.rand(100,999);
  }

  // Handle poster upload
  $poster = $movie['poster'] ?? '';
  if(!empty($_FILES['poster']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','gif','webp'])) {
      if(!is_dir(UPLOAD_PATH.'posters')) mkdir(UPLOAD_PATH.'posters',0755,true);
      $fname = 'posters/'.time().'_'.uniqid().'.'.$ext;
      if(move_uploaded_file($_FILES['poster']['tmp_name'], UPLOAD_PATH.$fname))
        $poster = $fname;
    }
  } elseif(trim($_POST['poster_url']??'')) {
    $poster = trim($_POST['poster_url']);
  }

  // Handle video file upload
  $videoFile = $movie['video_file'] ?? '';
  if(!empty($_FILES['video_file']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
    if(in_array($ext,['mp4','webm','ogg','mkv'])) {
      if(!is_dir(UPLOAD_PATH.'videos')) mkdir(UPLOAD_PATH.'videos',0755,true);
      $fname = 'videos/'.time().'_'.uniqid().'.'.$ext;
      if(move_uploaded_file($_FILES['video_file']['tmp_name'], UPLOAD_PATH.$fname))
        $videoFile = $fname;
    }
  }

  if(empty($errors)) {
    if($isEdit) {
      $pdo->prepare("UPDATE movies SET
        title=?,slug=?,description=?,release_year=?,duration=?,type=?,status=?,
        is_featured=?,is_trending=?,poster=?,backdrop=?,trailer_url=?,video_url=?,
        video_file=?,language=?,tmdb_id=?,updated_at=NOW()
        WHERE id=?")
        ->execute([$title,$slug,$desc,$year,$dur,$type,$status,$featured,$trending,
                   $poster,$backdropUrl,$trailerUrl,$videoUrl,$videoFile,$language,$tmdbId,$editId]);
      $movieDbId = $editId;
    } else {
      $pdo->prepare("INSERT INTO movies
        (title,slug,description,release_year,duration,type,status,is_featured,is_trending,
         poster,backdrop,trailer_url,video_url,video_file,language,tmdb_id)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$title,$slug,$desc,$year,$dur,$type,$status,$featured,$trending,
                   $poster,$backdropUrl,$trailerUrl,$videoUrl,$videoFile,$language,$tmdbId]);
      $movieDbId = (int)$pdo->lastInsertId();
    }

    // Sync genres
    $pdo->prepare("DELETE FROM movie_genres WHERE movie_id=?")->execute([$movieDbId]);
    foreach($genreIds as $gid) {
      if($gid > 0)
        $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id,genre_id) VALUES(?,?)")
            ->execute([$movieDbId,$gid]);
    }

    flash('success', $isEdit ? 'Movie updated successfully!' : 'Movie added successfully!');
    header('Location: edit-movie.php?id='.$movieDbId); exit;
  }
}

// Get linked genre IDs
$linkedGenreIds = [];
if($isEdit && !empty($movie['genres'])) {
  $linkedGenreIds = array_column($movie['genres'], 'id');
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
      <h1><?= htmlspecialchars($pageTitle) ?></h1>
      <div style="display:flex;gap:10px">
        <?php if($isEdit): ?>
        <a href="../movie-detail.php?slug=<?= htmlspecialchars($movie['slug']) ?>"
           class="btn btn-ghost btn-sm" target="_blank">
          <i class="fa fa-eye"></i> View
        </a>
        <?php endif; ?>
        <a href="movies.php" class="btn btn-ghost btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
      </div>
    </div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <?php if(!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom:20px">
      <i class="fa fa-exclamation-circle"></i>
      <div><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">

        <!-- Left column: main fields -->
        <div>
          <div class="admin-form-card">
            <h2>Basic Information</h2>

            <div class="form-group">
              <label>Title *</label>
              <input type="text" name="title" class="form-control"
                     value="<?= htmlspecialchars($movie['title']??$_POST['title']??'') ?>"
                     required oninput="autoSlug(this.value)" id="titleInput">
            </div>

            <div class="form-group">
              <label>Slug (URL)</label>
              <input type="text" name="slug" id="slugInput" class="form-control"
                     value="<?= htmlspecialchars($movie['slug']??'') ?>"
                     placeholder="auto-generated-from-title">
              <small style="color:var(--text3)">Used in the URL: /movie-detail.php?slug=<strong id="slugPreview"></strong></small>
            </div>

            <div class="form-group">
              <label>Description / Plot</label>
              <textarea name="description" class="form-control" rows="5"
                        placeholder="Movie synopsis…"><?= htmlspecialchars($movie['description']??'') ?></textarea>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Release Year</label>
                <input type="number" name="release_year" class="form-control"
                       min="1900" max="<?= date('Y')+2 ?>"
                       value="<?= $movie['release_year']??'' ?>" placeholder="<?= date('Y') ?>">
              </div>
              <div class="form-group">
                <label>Duration (minutes)</label>
                <input type="number" name="duration" class="form-control"
                       min="1" value="<?= $movie['duration']??'' ?>" placeholder="120">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control">
                  <option value="movie"  <?= ($movie['type']??'movie')==='movie'?'selected':'' ?>>🎬 Movie</option>
                  <option value="tvshow" <?= ($movie['type']??'')==='tvshow'?'selected':'' ?>>📺 TV Show</option>
                </select>
              </div>
              <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="published" <?= ($movie['status']??'published')==='published'?'selected':'' ?>>✅ Published</option>
                  <option value="draft"     <?= ($movie['status']??'')==='draft'?'selected':'' ?>>📝 Draft</option>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Language</label>
                <input type="text" name="language" class="form-control"
                       value="<?= $movie['language']??'en' ?>" placeholder="en">
              </div>
              <div class="form-group">
                <label>TMDB ID</label>
                <input type="number" name="tmdb_id" class="form-control"
                       value="<?= $movie['tmdb_id']??'' ?>" placeholder="Optional">
              </div>
            </div>

            <!-- Flags -->
            <div style="display:flex;gap:20px;margin-bottom:18px">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="is_featured" style="accent-color:var(--accent)"
                       <?= ($movie['is_featured']??0)?'checked':'' ?>> Featured on Home
              </label>
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="is_trending" style="accent-color:var(--accent)"
                       <?= ($movie['is_trending']??0)?'checked':'' ?>> Trending
              </label>
            </div>
          </div>

          <!-- Video & Links -->
          <div class="admin-form-card" style="margin-top:16px">
            <h2>Video & Media Links</h2>

            <div class="form-group">
              <label>Trailer URL (YouTube embed URL)</label>
              <input type="url" name="trailer_url" class="form-control"
                     value="<?= htmlspecialchars($movie['trailer_url']??'') ?>"
                     placeholder="https://www.youtube.com/embed/VIDEO_ID">
            </div>

            <div class="form-group">
              <label>Stream Video URL (embed / direct)</label>
              <input type="url" name="video_url" class="form-control"
                     value="<?= htmlspecialchars($movie['video_url']??'') ?>"
                     placeholder="https://…">
            </div>

            <div class="form-group">
              <label>Upload Video File (MP4) – overrides URL if set</label>
              <input type="file" name="video_file" class="form-control" accept="video/*">
              <?php if($movie['video_file']??''): ?>
              <small style="color:#4ade80">✅ Video uploaded: <?= htmlspecialchars($movie['video_file']) ?></small>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Right column: poster, genres -->
        <div>
          <div class="admin-form-card">
            <h2>Poster</h2>
            <div class="form-group">
              <label>Poster URL</label>
              <input type="url" name="poster_url" class="form-control"
                     value="<?= str_starts_with($movie['poster']??'','http') ? htmlspecialchars($movie['poster']) : '' ?>"
                     placeholder="https://image.tmdb.org/…"
                     oninput="document.getElementById('posterPreview').src=this.value||'';document.getElementById('posterPreview').classList.add('show')">
            </div>
            <div class="form-group">
              <label>Or Upload Poster Image</label>
              <input type="file" name="poster" class="form-control" accept="image/*" data-preview="posterPreview">
            </div>
            <img id="posterPreview" class="img-preview <?= ($movie['poster']??'')?'show':'' ?>"
                 src="<?= htmlspecialchars($movie['poster']??'') ?>" alt="Poster Preview">
          </div>

          <div class="admin-form-card" style="margin-top:16px">
            <h2>Backdrop</h2>
            <div class="form-group">
              <label>Backdrop URL (wide image)</label>
              <input type="url" name="backdrop" class="form-control"
                     value="<?= htmlspecialchars($movie['backdrop']??'') ?>"
                     placeholder="https://image.tmdb.org/…">
            </div>
          </div>

          <div class="admin-form-card" style="margin-top:16px">
            <h2>Genres</h2>
            <div style="display:flex;flex-direction:column;gap:8px;max-height:280px;overflow-y:auto">
              <?php foreach($genres as $g): ?>
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="genres[]" value="<?= $g['id'] ?>"
                       style="accent-color:var(--accent)"
                       <?= in_array($g['id'],$linkedGenreIds)?'checked':'' ?>>
                <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="margin-top:16px;display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center">
              <i class="fa fa-save"></i> <?= $isEdit ? 'Update Movie' : 'Add Movie' ?>
            </button>
          </div>

          <!-- Auto-fill from TMDB -->
          <?php if(!$isEdit): ?>
          <div style="margin-top:12px;padding:14px;background:var(--surface);border-radius:10px;border:1px solid var(--border)">
            <p style="font-size:.82rem;color:var(--text3);margin-bottom:8px">⚡ Auto-fill from TMDB ID:</p>
            <div style="display:flex;gap:8px">
              <input type="number" id="tmdbPrefill" class="form-control" style="flex:1" placeholder="TMDB ID">
              <button type="button" onclick="prefillTMDB()" class="btn btn-ghost btn-sm">Fill</button>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
// Slug auto-generator
function makeSlug(str) {
  return str.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
}
function autoSlug(val) {
  const s = makeSlug(val);
  document.getElementById('slugInput').value = s;
  document.getElementById('slugPreview').textContent = s;
}
const slugInput = document.getElementById('slugInput');
slugInput.addEventListener('input', () => {
  document.getElementById('slugPreview').textContent = slugInput.value;
});
// Init preview
document.getElementById('slugPreview').textContent = slugInput.value;

// Auto-fill from TMDB
async function prefillTMDB() {
  const id  = document.getElementById('tmdbPrefill').value;
  if(!id) return;
  try {
    const res  = await fetch(`../api/tmdb-import.php`, {
      method:'POST',
      body: (() => { const f=new FormData(); f.append('tmdb_id',id); f.append('type','movie'); return f; })()
    });
    const data = await res.json();
    if(data.success) {
      showToast('Imported: '+data.title,'success');
      setTimeout(()=>location.href='edit-movie.php?id='+data.movie_id, 800);
    } else showToast(data.message,'error');
  } catch(e) { showToast('Error','error'); }
}

function showToast(msg,type) {
  const d=document.createElement('div');
  d.style.cssText='position:fixed;bottom:20px;right:20px;z-index:9999;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:12px 16px;font-size:.88rem;box-shadow:0 8px 30px rgba(0,0,0,.5)';
  d.textContent=(type==='success'?'✅ ':'❌ ')+msg;
  document.body.appendChild(d);
  setTimeout(()=>d.remove(),3000);
}
</script>
</body>
</html>
