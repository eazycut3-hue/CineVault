<?php
// ============================================================
// index.php  –  CineVault Home
// ============================================================
$pageTitle = 'Home';
$pageDesc  = 'Stream the latest movies and TV shows on CineVault';
require_once 'includes/header.php';

// Hero: fetch featured movies
$featured  = getMovies(['featured'=>1,'limit'=>5]);
$trending  = getMovies(['trending'=>1,'limit'=>20]);
$action    = getMovies(['genre'=>'action','limit'=>20]);
$scifi     = getMovies(['genre'=>'sci-fi','limit'=>20]);
$recent    = getMovies(['order'=>'created_at DESC','limit'=>20]);
$tvshows   = getMovies(['type'=>'tvshow','limit'=>20]);

// If DB is empty, fetch from TMDB on-the-fly
if(empty($trending) && TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE') {
  $tmdbTrending = tmdbGet('/trending/all/week',['language'=>'en-US']);
  $trending     = $tmdbTrending['results'] ?? [];
}
?>

<!-- ── HERO ──────────────────────────────────────────────── -->
<section class="hero" style="height:95vh">
  <?php if(!empty($featured)): ?>
  <?php foreach($featured as $i => $f): ?>
  <div class="hero-slide" style="position:absolute;inset:0;opacity:0;transition:opacity 1s;pointer-events:none">
    <div class="hero-bg" style="background-image:url('<?= htmlspecialchars($f['backdrop']??posterUrl($f['poster'])) ?>')"></div>
    <div class="hero-content" style="pointer-events:auto">
      <div class="hero-badge">🔥 Featured</div>
      <h1 class="hero-title"><?= htmlspecialchars($f['title']) ?></h1>
      <div class="hero-meta">
        <?php if($f['release_year']): ?><span>📅 <?= $f['release_year'] ?></span><?php endif; ?>
        <?php if($f['duration']): ?><span>⏱ <?= durationFmt((int)$f['duration']) ?></span><?php endif; ?>
        <?php if($f['rating']): ?><span style="color:var(--gold)">⭐ <?= number_format($f['rating'],1) ?>/10</span><?php endif; ?>
        <span style="color:var(--accent);text-transform:uppercase;font-size:.75rem;font-weight:700;letter-spacing:1px">
          <?= $f['type']==='tvshow' ? 'TV Show' : 'Movie' ?>
        </span>
      </div>
      <p class="hero-desc"><?= htmlspecialchars(truncate($f['description']??'',200)) ?></p>
      <div class="hero-actions">
        <?php if($f['video_url']||$f['video_file']): ?>
        <a href="<?= BASE_URL ?>/watch.php?id=<?= $f['id'] ?>" class="btn btn-primary">
          <i class="fa fa-play"></i> Watch Now
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/movie-detail.php?slug=<?= htmlspecialchars($f['slug']) ?>" class="btn btn-ghost">
          <i class="fa fa-info-circle"></i> More Info
        </a>
        <?php if($f['trailer_url']??''): ?>
        <button class="btn btn-ghost" onclick="openTrailer('<?= htmlspecialchars($f['trailer_url']) ?>')">
          <i class="fa fa-film"></i> Trailer
        </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php else: ?>
  <!-- Placeholder hero when no data -->
  <div class="hero-slide active" style="position:absolute;inset:0">
    <div class="hero-bg" style="background:linear-gradient(135deg,#0f0f1a,#1a0a0a)"></div>
    <div class="hero-content">
      <div class="hero-badge">🎬 Welcome</div>
      <h1 class="hero-title">Stream Unlimited<br>Movies & Shows</h1>
      <p class="hero-desc">Set up your TMDB API key and add movies via the Admin panel to see content here.</p>
      <div class="hero-actions">
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add Content</a>
        <a href="<?= BASE_URL ?>/movies.php" class="btn btn-ghost">Browse</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Dots -->
  <?php if(count($featured)>1): ?>
  <div class="hero-dots">
    <?php for($d=0;$d<count($featured);$d++): ?>
    <button class="hero-dot <?= $d===0?'active':'' ?>" aria-label="Slide <?=$d+1?>"></button>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</section>

<!-- ── Continue Watching (logged-in users) ───────────────── -->
<?php if(isLoggedIn()): ?>
<?php $history = getHistory($_SESSION['user_id'],10); ?>
<?php if(!empty($history)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>Continue Watching</h2>
    <a href="<?= BASE_URL ?>/profile.php?tab=history" class="see-all">See all →</a>
  </div>
  <div class="movie-row">
    <?php foreach($history as $m): ?>
    <?php renderCardWide($m); ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php endif; ?>

<!-- ── Trending ───────────────────────────────────────────── -->
<?php if(!empty($trending)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>Trending Now</h2>
    <a href="<?= BASE_URL ?>/movies.php?filter=trending" class="see-all">See all →</a>
  </div>
  <div class="movie-row">
    <?php foreach($trending as $m): renderCard($m); endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── Genre pills ────────────────────────────────────────── -->
<section class="section" style="padding-bottom:8px">
  <div class="genre-strip" id="genreStrip">
    <button class="genre-pill active" data-genre="">All</button>
    <?php foreach($genres as $g): ?>
    <button class="genre-pill" data-genre="<?= htmlspecialchars($g['slug']) ?>">
      <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
    </button>
    <?php endforeach; ?>
  </div>
</section>

<!-- ── Dynamic genre row ─────────────────────────────────── -->
<section class="section" id="dynamicSection">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span><span id="genreLabel">All Movies</span></h2>
  </div>
  <div class="movie-row" id="genreMovieRow">
    <?php foreach($recent as $m): renderCard($m); endforeach; ?>
  </div>
</section>

<!-- ── Action ─────────────────────────────────────────────── -->
<?php if(!empty($action)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>💥 Action & Thrills</h2>
    <a href="<?= BASE_URL ?>/movies.php?genre=action" class="see-all">See all →</a>
  </div>
  <div class="movie-row">
    <?php foreach($action as $m): renderCard($m); endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── Sci-Fi ─────────────────────────────────────────────── -->
<?php if(!empty($scifi)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>🚀 Sci-Fi & Fantasy</h2>
    <a href="<?= BASE_URL ?>/movies.php?genre=sci-fi" class="see-all">See all →</a>
  </div>
  <div class="movie-row">
    <?php foreach($scifi as $m): renderCard($m); endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── TV Shows ───────────────────────────────────────────── -->
<?php if(!empty($tvshows)): ?>
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>📺 TV Shows</h2>
    <a href="<?= BASE_URL ?>/tvshows.php" class="see-all">See all →</a>
  </div>
  <div class="movie-row">
    <?php foreach($tvshows as $m): renderCard($m); endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ── Categories grid ───────────────────────────────────── -->
<section class="section">
  <div class="section-header">
    <h2 class="section-title"><span class="line"></span>Browse Categories</h2>
  </div>
  <div class="categories-grid">
    <?php
    $colors = ['#e50914','#ff6b35','#f5c518','#22c55e','#3b82f6','#8b5cf6','#ec4899','#06b6d4','#f97316','#14b8a6','#ef4444','#84cc16'];
    foreach($genres as $idx => $g):
      $c = $colors[$idx % count($colors)];
    ?>
    <a href="<?= BASE_URL ?>/movies.php?genre=<?= $g['slug'] ?>" class="cat-card"
       data-emoji="<?= $g['icon'] ?>"
       style="background:linear-gradient(135deg,<?= $c ?>22,<?= $c ?>44);border:1px solid <?= $c ?>44">
      <span class="name" style="color:<?= $c ?>"><?= htmlspecialchars($g['name']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ── Trailer modal ─────────────────────────────────────── -->
<div id="trailerModal" style="
  display:none;position:fixed;inset:0;z-index:9000;
  background:rgba(0,0,0,.92);align-items:center;justify-content:center">
  <div style="position:relative;width:90%;max-width:900px">
    <button onclick="closeTrailer()" style="
      position:absolute;top:-40px;right:0;
      background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer">
      <i class="fa fa-times"></i>
    </button>
    <div style="aspect-ratio:16/9;border-radius:12px;overflow:hidden">
      <iframe id="trailerFrame" src="" allow="autoplay;fullscreen" style="width:100%;height:100%;border:none"></iframe>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Genre pill filter (AJAX)
document.querySelectorAll('#genreStrip .genre-pill').forEach(pill => {
  pill.addEventListener('click', async () => {
    document.querySelectorAll('#genreStrip .genre-pill').forEach(p=>p.classList.remove('active'));
    pill.classList.add('active');
    const genre = pill.dataset.genre;
    document.getElementById('genreLabel').textContent = genre ? pill.textContent.trim() : 'All Movies';
    const row = document.getElementById('genreMovieRow');
    row.innerHTML = `${[...Array(8)].map(()=>'<div class="card skeleton"><div class="card-poster skeleton-poster"></div></div>').join('')}`;
    try {
      const res  = await fetch(`${BASE_URL}/api/search.php?genre=${encodeURIComponent(genre)}&type=movie`);
      const data = await res.json();
      if(!data.length) {
        row.innerHTML = '<p style="color:var(--text3);padding:20px">No movies found in this genre.</p>';
        return;
      }
      row.innerHTML = data.map(m => `
        <div class="card">
          <img class="card-poster" src="${m.poster||'https://via.placeholder.com/180x270/0f0f1a/e50914?text=?'}" alt="${escHtml(m.title)}" loading="lazy">
          <div class="card-rating">⭐ ${m.rating||'?'}</div>
          <button class="card-watchlist${m.in_list?' in-list':''}" data-wl="${m.id}">
            <i class="fa fa-bookmark"></i>
          </button>
          <div class="card-overlay">
            <a href="${BASE_URL}/watch.php?id=${m.id}" class="card-play"><i class="fa fa-play"></i></a>
            <div class="card-title">${escHtml(m.title)}</div>
            <div class="card-year">${m.release_year||''}</div>
          </div>
          <a href="${BASE_URL}/movie-detail.php?slug=${m.slug}" style="position:absolute;inset:0;z-index:1"></a>
        </div>`).join('');
    } catch(e) { row.innerHTML = '<p style="color:var(--text3);padding:20px">Error loading movies.</p>'; }
  });
});

// Trailer modal
function openTrailer(url) {
  document.getElementById('trailerFrame').src = url + '?autoplay=1';
  document.getElementById('trailerModal').style.display = 'flex';
}
function closeTrailer() {
  document.getElementById('trailerFrame').src = '';
  document.getElementById('trailerModal').style.display = 'none';
}
document.getElementById('trailerModal').addEventListener('click', function(e) {
  if(e.target === this) closeTrailer();
});
</script>

<?php
// ─── Card render helpers ─────────────────────────────────────
function renderCard(array $m): void {
  global $user;
  $inList = $user ? inWatchlist($user['id'], $m['id']) : false;
  $poster = isset($m['poster_path']) ? TMDB_IMG.'w300'.$m['poster_path'] : posterUrl($m['poster']??'');
  $title  = $m['title'] ?? $m['name'] ?? 'Unknown';
  $year   = $m['release_year'] ?? substr($m['release_date']??'',0,4) ?? '';
  $rating = $m['rating'] ?? round(($m['vote_average']??0),1);
  $slug   = $m['slug'] ?? makeSlug($title);
  $id     = $m['id'] ?? 0;
  ?>
  <div class="card">
    <img class="card-poster"
         data-src="<?= htmlspecialchars($poster) ?>"
         src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 270'%3E%3Crect width='180' height='270' fill='%230f0f1a'/%3E%3C/svg%3E"
         alt="<?= htmlspecialchars($title) ?>" loading="lazy">
    <?php if($rating): ?>
    <div class="card-rating">⭐ <?= number_format((float)$rating,1) ?></div>
    <?php endif; ?>
    <button class="card-watchlist <?= $inList?'in-list':'' ?>"
            data-wl="<?= (int)$id ?>"
            onclick="event.preventDefault();event.stopPropagation()">
      <i class="fa fa-bookmark <?= $inList?'':'fa-regular' ?>" style="<?= $inList?'':'font-weight:300' ?>"></i>
    </button>
    <div class="card-overlay">
      <a href="<?= BASE_URL ?>/watch.php?id=<?= (int)$id ?>" class="card-play"
         onclick="event.stopPropagation()"><i class="fa fa-play"></i></a>
      <div class="card-title"><?= htmlspecialchars($title) ?></div>
      <div class="card-year"><?= htmlspecialchars((string)$year) ?></div>
    </div>
    <a href="<?= BASE_URL ?>/movie-detail.php?slug=<?= htmlspecialchars($slug) ?>"
       style="position:absolute;inset:0;z-index:1" aria-label="<?= htmlspecialchars($title) ?>"></a>
  </div>
  <?php
}

function renderCardWide(array $m): void {
  global $user;
  $poster = posterUrl($m['poster']??'','w780');
  $title  = $m['title'] ?? '';
  $prog   = isset($m['progress']) && $m['duration'] ? min(100, round($m['progress'] / ($m['duration']*60) * 100)) : 0;
  ?>
  <div class="card card-wide">
    <img class="card-poster"
         data-src="<?= htmlspecialchars($m['backdrop']??$poster) ?>"
         src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 280 158'%3E%3Crect width='280' height='158' fill='%230f0f1a'/%3E%3C/svg%3E"
         alt="<?= htmlspecialchars($title) ?>" loading="lazy">
    <div class="card-overlay" style="opacity:1">
      <?php if($prog > 0): ?>
      <div style="width:100%;height:3px;background:rgba(255,255,255,.2);border-radius:2px;margin-bottom:6px">
        <div style="width:<?= $prog ?>%;height:100%;background:var(--accent);border-radius:2px"></div>
      </div>
      <?php endif; ?>
      <div class="card-title"><?= htmlspecialchars($title) ?></div>
    </div>
    <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
    <a href="<?= BASE_URL ?>/watch.php?id=<?= (int)$m['id'] ?>" style="position:absolute;inset:0;z-index:1"></a>
  </div>
  <?php
}
?>
