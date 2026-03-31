<?php
// ============================================================
// tvshows.php  –  TV Shows
// ============================================================
require_once 'includes/functions.php';

$genre   = $_GET['genre']  ?? '';
$sort    = $_GET['sort']   ?? 'views DESC';
$page    = max(1,(int)($_GET['page']??1));
$perPage = 24; $offset = ($page-1)*$perPage;

$opts = ['type'=>'tvshow','limit'=>$perPage,'offset'=>$offset,'order'=>$sort];
if($genre) $opts['genre'] = $genre;

$shows  = getMovies($opts);
$genres = getGenres();
$pageTitle = 'TV Shows';

require_once 'includes/header.php';
?>

<div class="pt-nav"></div>
<section class="section">
  <div style="margin-bottom:28px">
    <h1 class="section-title" style="font-size:clamp(2rem,4vw,2.8rem)">
      <span class="line"></span>📺 TV Shows
    </h1>
  </div>

  <div class="genre-strip" style="margin-bottom:24px">
    <a href="tvshows.php" class="genre-pill <?= !$genre?'active':'' ?>">All</a>
    <?php foreach($genres as $g): ?>
    <a href="tvshows.php?genre=<?= $g['slug'] ?>"
       class="genre-pill <?= $genre===$g['slug']?'active':'' ?>">
      <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if(!empty($shows)): ?>
  <div class="movie-grid">
    <?php foreach($shows as $m):
      $inList = isLoggedIn() ? inWatchlist($_SESSION['user_id'], $m['id']) : false;
    ?>
    <div class="card">
      <img class="card-poster"
           data-src="<?= htmlspecialchars(posterUrl($m['poster'])) ?>"
           src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 270'%3E%3Crect width='180' height='270' fill='%230f0f1a'/%3E%3C/svg%3E"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
      <span class="badge-new" style="position:absolute;top:8px;left:8px;z-index:2">TV</span>
      <button class="card-watchlist <?= $inList?'in-list':'' ?>"
              data-wl="<?= $m['id'] ?>" onclick="event.preventDefault();event.stopPropagation()">
        <i class="fa fa-bookmark"></i>
      </button>
      <div class="card-overlay">
        <a href="watch.php?id=<?= $m['id'] ?>" class="card-play" onclick="event.stopPropagation()">
          <i class="fa fa-play"></i>
        </a>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year"><?= $m['release_year']??'' ?></div>
      </div>
      <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>"
         style="position:absolute;inset:0;z-index:1"></a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty-state">
    <div class="icon">📺</div>
    <h3>No TV Shows yet</h3>
    <p>Add TV Shows via the admin panel to see them here.</p>
  </div>
  <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
