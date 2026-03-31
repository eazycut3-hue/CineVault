<?php
// ============================================================
// movie-detail.php
// ============================================================
require_once 'includes/functions.php';

$slug  = $_GET['slug'] ?? '';
$movie = $slug ? getMovie($slug) : null;

// If not in DB, try TMDB
if(!$movie && $slug && TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE') {
  $search = tmdbGet('/search/movie',['query'=>str_replace('-',' ',$slug)]);
  if(!empty($search['results'][0])) {
    $r = $search['results'][0];
    // Build synthetic movie array
    $movie = [
      'id'          => 0,
      'title'       => $r['title'],
      'slug'        => $slug,
      'description' => $r['overview'],
      'release_year'=> substr($r['release_date'],0,4),
      'rating'      => round($r['vote_average'],1),
      'vote_count'  => $r['vote_count'],
      'poster'      => TMDB_IMG.'w500'.$r['poster_path'],
      'backdrop'    => TMDB_IMG.'original'.$r['backdrop_path'],
      'type'        => 'movie',
      'duration'    => 120,
      'genres'      => [],
    ];
  }
}

if(!$movie) {
  header('HTTP/1.0 404 Not Found');
  $pageTitle = '404 Not Found';
  require_once 'includes/header.php';
  echo '<div class="empty-state pt-nav"><div class="icon">🎬</div><h3>Movie not found</h3><a href="movies.php" class="btn btn-primary" style="margin-top:20px">Browse Movies</a></div>';
  require_once 'includes/footer.php';
  exit;
}

$pageTitle = $movie['title'];
$pageDesc  = truncate($movie['description']??'',160);

// Increment view count
if($movie['id'] > 0) {
  global $pdo;
  $pdo->prepare("UPDATE movies SET views=views+1 WHERE id=?")->execute([$movie['id']]);
}

$user       = currentUser();
$inList     = ($user && $movie['id']>0) ? inWatchlist($user['id'],$movie['id']) : false;
$userRating = ($user && $movie['id']>0) ? getUserRating($user['id'],$movie['id']) : 0;
$comments   = $movie['id']>0 ? getComments($movie['id']) : [];

// Related movies (same genre)
$related = [];
if(!empty($movie['genres'][0])) {
  $related = getMovies(['genre'=>$movie['genres'][0]['slug'],'limit'=>12]);
  $related = array_filter($related, fn($r)=>$r['id']!==$movie['id']);
}

require_once 'includes/header.php';
?>

<!-- ── Hero backdrop ─────────────────────────────────────── -->
<div class="detail-hero">
  <div class="detail-bg" style="background-image:url('<?= htmlspecialchars($movie['backdrop']??posterUrl($movie['poster'])) ?>')"></div>
  <div class="detail-content">
    <?php if($movie['poster']): ?>
    <img class="detail-poster" src="<?= htmlspecialchars(posterUrl($movie['poster'])) ?>"
         alt="<?= htmlspecialchars($movie['title']) ?>">
    <?php endif; ?>
    <div class="detail-info">
      <!-- Genres -->
      <div class="detail-genres">
        <?php foreach($movie['genres'] as $g): ?>
        <span><?= htmlspecialchars($g['name']) ?></span>
        <?php endforeach; ?>
        <?php if($movie['type']==='tvshow'): ?>
        <span style="background:rgba(59,130,246,.2);color:#60a5fa;border-color:rgba(59,130,246,.3)">TV Show</span>
        <?php endif; ?>
      </div>

      <h1 class="detail-title"><?= htmlspecialchars($movie['title']) ?></h1>

      <div class="detail-meta">
        <?php if($movie['release_year']): ?>
        <span><i class="fa fa-calendar-alt"></i> <?= $movie['release_year'] ?></span>
        <?php endif; ?>
        <?php if($movie['duration']): ?>
        <span><i class="fa fa-clock"></i> <?= durationFmt($movie['duration']) ?></span>
        <?php endif; ?>
        <?php if($movie['rating']): ?>
        <span>
          <span class="detail-rating-num">⭐ <?= number_format((float)$movie['rating'],1) ?></span>
          <small style="color:var(--text3)">/10 (<?= number_format($movie['vote_count']) ?> votes)</small>
        </span>
        <?php endif; ?>
        <?php if($movie['language']??''): ?>
        <span><i class="fa fa-globe"></i> <?= strtoupper($movie['language']) ?></span>
        <?php endif; ?>
      </div>

      <p class="detail-desc"><?= htmlspecialchars($movie['description']??'') ?></p>

      <div class="detail-actions">
        <?php if($movie['video_url']||$movie['video_file']): ?>
        <a href="watch.php?id=<?= $movie['id'] ?>" class="btn btn-primary">
          <i class="fa fa-play"></i> Watch Now
        </a>
        <?php endif; ?>

        <?php if($movie['trailer_url']??''): ?>
        <button class="btn btn-ghost" onclick="openTrailer('<?= htmlspecialchars($movie['trailer_url']) ?>')">
          <i class="fa fa-film"></i> Trailer
        </button>
        <?php endif; ?>

        <?php if($movie['id']>0): ?>
        <button class="btn btn-ghost <?= $inList?'text-accent':'' ?>"
                data-wl="<?= $movie['id'] ?>">
          <i class="fa fa-<?= $inList?'check-':'bookmark' ?>"></i>
          <?= $inList ? 'In Watchlist' : 'Add to Watchlist' ?>
        </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ── Tabs ───────────────────────────────────────────────── -->
<div class="detail-tabs">
  <button class="tab-btn active" data-tab="overview">Overview</button>
  <?php if($movie['trailer_url']??''): ?>
  <button class="tab-btn" data-tab="trailer">Trailer</button>
  <?php endif; ?>
  <?php if($movie['id']>0): ?>
  <button class="tab-btn" data-tab="reviews">Reviews (<?= count($comments) ?>)</button>
  <?php endif; ?>
</div>

<!-- Overview tab -->
<div class="tab-panel active" id="tab-overview">
  <div style="max-width:800px">
    <h2 style="font-family:var(--font-head);font-size:1.5rem;margin-bottom:16px">About this title</h2>
    <p style="color:var(--text2);line-height:1.8"><?= nl2br(htmlspecialchars($movie['description']??'No description available.')) ?></p>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-top:28px">
      <?php if($movie['release_year']): ?>
      <div style="background:var(--surface);border-radius:10px;padding:16px;border:1px solid var(--border)">
        <div style="font-size:.78rem;color:var(--text3);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Release Year</div>
        <div style="font-weight:600"><?= $movie['release_year'] ?></div>
      </div>
      <?php endif; ?>
      <?php if($movie['duration']): ?>
      <div style="background:var(--surface);border-radius:10px;padding:16px;border:1px solid var(--border)">
        <div style="font-size:.78rem;color:var(--text3);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Runtime</div>
        <div style="font-weight:600"><?= durationFmt($movie['duration']) ?></div>
      </div>
      <?php endif; ?>
      <?php if($movie['rating']): ?>
      <div style="background:var(--surface);border-radius:10px;padding:16px;border:1px solid var(--border)">
        <div style="font-size:.78rem;color:var(--text3);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Rating</div>
        <div style="font-weight:600;color:var(--gold)">⭐ <?= number_format((float)$movie['rating'],1) ?> / 10</div>
      </div>
      <?php endif; ?>
      <?php if(!empty($movie['genres'])): ?>
      <div style="background:var(--surface);border-radius:10px;padding:16px;border:1px solid var(--border)">
        <div style="font-size:.78rem;color:var(--text3);text-transform:uppercase;letter-spacing:1px;margin-bottom:4px">Genres</div>
        <div style="font-weight:600"><?= implode(', ', array_column($movie['genres'],'name')) ?></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Rate this title -->
    <?php if($movie['id']>0): ?>
    <div style="margin-top:32px;background:var(--surface);border-radius:14px;padding:24px;border:1px solid var(--border)">
      <h3 style="font-size:1rem;font-weight:600;margin-bottom:12px">Rate this title</h3>
      <?php if($user): ?>
      <form id="ratingForm">
        <input type="hidden" name="movie_id" value="<?= $movie['id'] ?>">
        <div class="star-rating">
          <?php for($s=10;$s>=1;$s--): ?>
          <input type="radio" id="s<?=$s?>" name="score" value="<?=$s?>" <?= $userRating==$s?'checked':'' ?>>
          <label for="s<?=$s?>">★</label>
          <?php endfor; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:12px">Save Rating</button>
        <?php if($userRating): ?>
        <span style="margin-left:12px;font-size:.85rem;color:var(--text3)">
          Your rating: <?= $userRating ?>/10
        </span>
        <?php endif; ?>
      </form>
      <?php else: ?>
      <p style="color:var(--text3);font-size:.9rem">
        <a href="login.php" style="color:var(--accent)">Sign in</a> to rate this title.
      </p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Trailer tab -->
<?php if($movie['trailer_url']??''): ?>
<div class="tab-panel" id="tab-trailer">
  <div style="max-width:900px">
    <div class="player-wrap">
      <iframe src="<?= htmlspecialchars($movie['trailer_url']) ?>"
              allow="accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture"
              allowfullscreen></iframe>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Reviews tab -->
<?php if($movie['id']>0): ?>
<div class="tab-panel" id="tab-reviews">
  <div style="max-width:700px">
    <?php if($user): ?>
    <form id="commentForm" class="comment-form" style="margin-bottom:28px">
      <input type="hidden" name="movie_id" value="<?= $movie['id'] ?>">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <h3 style="font-size:1rem;font-weight:600;margin-bottom:12px">Write a Review</h3>
      <textarea name="body" placeholder="Share your thoughts about this title…" required maxlength="1000"></textarea>
      <button type="submit" class="btn btn-primary btn-sm">Post Review</button>
    </form>
    <?php else: ?>
    <p style="color:var(--text3);margin-bottom:24px">
      <a href="login.php" style="color:var(--accent)">Sign in</a> to write a review.
    </p>
    <?php endif; ?>

    <div id="commentList">
      <?php if(!empty($comments)): ?>
      <?php foreach($comments as $c): ?>
      <div class="comment-card">
        <img class="comment-avatar"
             src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($c['avatar']) ?>"
             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($c['username']) ?>&background=e50914&color=fff'"
             alt="<?= htmlspecialchars($c['username']) ?>">
        <div class="comment-body">
          <h5><?= htmlspecialchars($c['username']) ?>
            <span><?= date('M j, Y', strtotime($c['created_at'])) ?></span>
          </h5>
          <p><?= nl2br(htmlspecialchars($c['body'])) ?></p>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <p style="color:var(--text3)">No reviews yet. Be the first!</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ── Related movies ────────────────────────────────────── -->
<?php if(!empty($related)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>More Like This</h2>
  </div>
  <div class="movie-row">
    <?php foreach($related as $m):
      $inRel = isLoggedIn() ? inWatchlist($_SESSION['user_id'],$m['id']) : false;
    ?>
    <div class="card">
      <img class="card-poster"
           data-src="<?= htmlspecialchars(posterUrl($m['poster'])) ?>"
           src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 270'%3E%3Crect width='180' height='270' fill='%230f0f1a'/%3E%3C/svg%3E"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
      <div class="card-overlay">
        <a href="watch.php?id=<?= $m['id'] ?>" class="card-play" onclick="event.stopPropagation()">
          <i class="fa fa-play"></i>
        </a>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year"><?= $m['release_year']??'' ?></div>
      </div>
      <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>" style="position:absolute;inset:0;z-index:1"></a>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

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
// Tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-'+btn.dataset.tab).classList.add('active');
  });
});

function openTrailer(url) {
  document.getElementById('trailerFrame').src = url+'?autoplay=1';
  document.getElementById('trailerModal').style.display='flex';
}
function closeTrailer() {
  document.getElementById('trailerFrame').src='';
  document.getElementById('trailerModal').style.display='none';
}
document.getElementById('trailerModal').addEventListener('click',function(e){if(e.target===this)closeTrailer();});
</script>
