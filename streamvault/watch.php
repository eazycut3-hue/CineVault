<?php
// ============================================================
// watch.php  –  Video Player
// ============================================================
require_once 'includes/functions.php';
requireLogin();

$id    = (int)($_GET['id'] ?? 0);
$movie = $id ? getMovie($id) : null;

if(!$movie) {
  header('Location: '.BASE_URL.'/movies.php');
  exit;
}

$pageTitle = 'Watch: '.$movie['title'];
$user      = currentUser();

// Determine video source
$src  = '';
$type = 'iframe';
if($movie['video_file']) {
  $src  = BASE_URL.'/uploads/videos/'.$movie['video_file'];
  $type = 'html5';
} elseif($movie['video_url']) {
  $src = $movie['video_url'];
  // Convert YouTube watch URL to embed
  if(preg_match('~youtu(?:be\.com/watch\?v=|\.be/)([\w-]+)~i',$src,$yt))
    $src = 'https://www.youtube.com/embed/'.$yt[1].'?autoplay=1&rel=0';
  $type = 'iframe';
}

// Get watch history progress
$history  = [];
$progress = 0;
if($movie['id']) {
  global $pdo;
  $st = $pdo->prepare("SELECT progress FROM watch_history WHERE user_id=? AND movie_id=?");
  $st->execute([$user['id'],$movie['id']]);
  $progress = (int)($st->fetchColumn());
}

require_once 'includes/header.php';
?>

<div style="background:#000;min-height:100vh;padding-top:var(--nav-h)">
  <div style="max-width:1200px;margin:0 auto;padding:20px clamp(12px,3vw,28px)">

    <!-- Back link -->
    <a href="movie-detail.php?slug=<?= htmlspecialchars($movie['slug']) ?>"
       style="display:inline-flex;align-items:center;gap:8px;color:var(--text3);font-size:.88rem;margin-bottom:16px;transition:color .2s"
       onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--text3)'">
      <i class="fa fa-arrow-left"></i> Back to <?= htmlspecialchars($movie['title']) ?>
    </a>

    <!-- Player -->
    <div class="player-wrap" id="playerWrap" style="margin-bottom:24px">
      <?php if($type==='html5' && $src): ?>
      <!-- Use enhanced player via iframe for local files -->
      <iframe
        src="<?= BASE_URL ?>/assets/player.html?src=<?= urlencode($src) ?>&title=<?= urlencode($movie['title']) ?>&t=<?= $progress ?>"
        style="width:100%;aspect-ratio:16/9;border:none"
        allowfullscreen
        id="playerFrame">
      </iframe>
      <?php elseif($type==='iframe' && $src): ?>
      <iframe src="<?= htmlspecialchars($src) ?>"
              style="width:100%;aspect-ratio:16/9;border:none"
              allow="accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture"
              allowfullscreen>
      </iframe>
      <?php else: ?>
      <div style="aspect-ratio:16/9;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#0f0f1a;color:var(--text3)">
        <i class="fa fa-film" style="font-size:3rem;margin-bottom:16px;opacity:.4"></i>
        <p style="font-size:1.1rem">No video source available</p>
        <p style="font-size:.85rem;margin-top:8px">Add a video URL or upload a file in the admin panel.</p>
        <?php if(isAdmin()): ?>
        <a href="admin/edit-movie.php?id=<?= $movie['id'] ?>" class="btn btn-primary" style="margin-top:20px">
          <i class="fa fa-edit"></i> Add Video
        </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Movie info below player -->
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:20px;flex-wrap:wrap">
      <div style="flex:1;min-width:0">
        <h1 style="font-family:var(--font-head);font-size:clamp(1.4rem,3vw,2rem);letter-spacing:1px">
          <?= htmlspecialchars($movie['title']) ?>
        </h1>
        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:14px;margin:10px 0;color:var(--text3);font-size:.85rem">
          <?php if($movie['release_year']): ?><span>📅 <?= $movie['release_year'] ?></span><?php endif; ?>
          <?php if($movie['duration']): ?><span>⏱ <?= durationFmt($movie['duration']) ?></span><?php endif; ?>
          <?php if($movie['rating']): ?><span style="color:var(--gold)">⭐ <?= number_format((float)$movie['rating'],1) ?>/10</span><?php endif; ?>
          <?php if(!empty($movie['genres'])): ?>
          <span><?= implode(', ',array_column($movie['genres'],'name')) ?></span>
          <?php endif; ?>
        </div>
        <p style="color:var(--text2);line-height:1.7;max-width:700px">
          <?= htmlspecialchars($movie['description']??'') ?>
        </p>
      </div>
      <div style="flex:0 0 auto;display:flex;flex-direction:column;gap:10px;min-width:160px">
        <?php if($movie['trailer_url']??''): ?>
        <button class="btn btn-ghost btn-sm" onclick="openTrailer('<?= htmlspecialchars($movie['trailer_url']) ?>')">
          <i class="fa fa-film"></i> Watch Trailer
        </button>
        <?php endif; ?>
        <a href="movie-detail.php?slug=<?= htmlspecialchars($movie['slug']) ?>" class="btn btn-ghost btn-sm">
          <i class="fa fa-info-circle"></i> More Info
        </a>
        <button class="btn btn-ghost btn-sm" data-wl="<?= $movie['id'] ?>">
          <i class="fa fa-bookmark"></i> Watchlist
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Trailer modal -->
<div id="trailerModal" style="display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.92);align-items:center;justify-content:center">
  <div style="position:relative;width:90%;max-width:900px">
    <button onclick="closeTrailer()" style="position:absolute;top:-40px;right:0;background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer"><i class="fa fa-times"></i></button>
    <div style="aspect-ratio:16/9;border-radius:12px;overflow:hidden">
      <iframe id="trailerFrame" src="" allow="autoplay;fullscreen" style="width:100%;height:100%;border:none"></iframe>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Track watch progress from enhanced iframe player
window.addEventListener('message', function(e) {
  if (e.data && e.data.type === 'cv_progress') {
    clearTimeout(window._progTimer);
    window._progTimer = setTimeout(() => {
      fetch('<?= BASE_URL ?>/api/watchlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'history',
          movie_id: <?= $movie['id'] ?>,
          progress: e.data.t
        })
      });
    }, 5000);
  }
});

function openTrailer(url) {
  document.getElementById('trailerFrame').src=url+'?autoplay=1';
  document.getElementById('trailerModal').style.display='flex';
}
function closeTrailer() {
  document.getElementById('trailerFrame').src='';
  document.getElementById('trailerModal').style.display='none';
}
document.getElementById('trailerModal').addEventListener('click',function(e){if(e.target===this)closeTrailer();});
</script>
