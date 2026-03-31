<?php
// ============================================================
// movies.php  –  Browse Movies
// ============================================================
require_once 'includes/functions.php';

$genre   = $_GET['genre']  ?? '';
$filter  = $_GET['filter'] ?? '';
$sort    = $_GET['sort']   ?? 'views DESC';
$page    = max(1,(int)($_GET['page']??1));
$perPage = 24;
$offset  = ($page-1)*$perPage;

$validSorts = ['views DESC'=>'Most Watched','rating DESC'=>'Top Rated',
               'created_at DESC'=>'Newest','title ASC'=>'A-Z'];
if(!isset($validSorts[$sort])) $sort = 'views DESC';

$opts = ['type'=>'movie','limit'=>$perPage,'offset'=>$offset,'order'=>$sort];
if($genre)           $opts['genre']    = $genre;
if($filter==='trending') $opts['trending'] = 1;
if($filter==='featured') $opts['featured'] = 1;

$movies = getMovies($opts);
$total  = countMovies('movie');
$pages  = ceil($total/$perPage);
$genres = getGenres();

$activeGenre = $genres[array_search($genre, array_column($genres,'slug'))] ?? null;
$pageTitle   = $activeGenre ? $activeGenre['name'].' Movies' : 'Movies';

require_once 'includes/header.php';
?>

<div class="pt-nav"></div>

<section class="section">
  <!-- Page header -->
  <div style="margin-bottom:28px">
    <h1 class="section-title" style="font-size:clamp(2rem,4vw,2.8rem)">
      <span class="line"></span>
      <?= $activeGenre ? $activeGenre['icon'].' '.htmlspecialchars($activeGenre['name']) : '🎬 All Movies' ?>
    </h1>
    <p style="color:var(--text3);margin-top:8px"><?= $total ?> titles available</p>
  </div>

  <!-- Filters row -->
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <!-- Genre pills -->
    <div class="genre-strip" style="flex:1;min-width:0">
      <a href="movies.php" class="genre-pill <?= !$genre?'active':'' ?>">All</a>
      <?php foreach($genres as $g): ?>
      <a href="movies.php?genre=<?= $g['slug'] ?>&sort=<?= urlencode($sort) ?>"
         class="genre-pill <?= $genre===$g['slug']?'active':'' ?>">
        <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Sort -->
    <select class="form-control" style="width:160px;flex:0 0 auto" onchange="location='movies.php?<?= $genre?'genre='.$genre.'&':'' ?>sort='+this.value">
      <?php foreach($validSorts as $val=>$lbl): ?>
      <option value="<?= htmlspecialchars($val) ?>" <?= $sort===$val?'selected':'' ?>><?= $lbl ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- Movie grid -->
  <?php if(!empty($movies)): ?>
  <div class="movie-grid">
    <?php foreach($movies as $m):
      $inList = isLoggedIn() ? inWatchlist($_SESSION['user_id'], $m['id']) : false;
    ?>
    <div class="card">
      <img class="card-poster"
           data-src="<?= htmlspecialchars(posterUrl($m['poster'])) ?>"
           src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 270'%3E%3Crect width='180' height='270' fill='%230f0f1a'/%3E%3C/svg%3E"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
      <button class="card-watchlist <?= $inList?'in-list':'' ?>"
              data-wl="<?= $m['id'] ?>"
              onclick="event.preventDefault();event.stopPropagation()">
        <i class="fa fa-bookmark"></i>
      </button>
      <div class="card-overlay">
        <a href="watch.php?id=<?= $m['id'] ?>" class="card-play" onclick="event.stopPropagation()">
          <i class="fa fa-play"></i>
        </a>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year">
          <?= $m['release_year']??'' ?>
          <?php if($m['duration']): ?> · <?= durationFmt($m['duration']) ?><?php endif; ?>
        </div>
      </div>
      <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>"
         style="position:absolute;inset:0;z-index:1" aria-label="<?= htmlspecialchars($m['title']) ?>"></a>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if($pages > 1): ?>
  <div class="pagination">
    <?php if($page>1): ?>
    <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>" class="page-btn">
      <i class="fa fa-chevron-left"></i>
    </a>
    <?php endif; ?>
    <?php for($p=max(1,$page-2); $p<=min($pages,$page+2); $p++): ?>
    <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"
       class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if($page<$pages): ?>
    <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>" class="page-btn">
      <i class="fa fa-chevron-right"></i>
    </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php else: ?>
  <div class="empty-state">
    <div class="icon">🎬</div>
    <h3>No movies found</h3>
    <p>Try a different genre or add movies via the admin panel.</p>
    <?php if(isAdmin()): ?>
    <a href="admin/add-movie.php" class="btn btn-primary" style="margin-top:20px">Add Movie</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
