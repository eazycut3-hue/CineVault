<?php
// ============================================================
// search.php
// ============================================================
require_once 'includes/functions.php';

$q    = trim($_GET['q']??'');
$type = $_GET['type']??'';
$pageTitle = $q ? 'Search: '.$q : 'Search';

$results = [];
if($q) {
  $opts = ['search'=>$q,'limit'=>60,'order'=>'views DESC'];
  if($type) $opts['type'] = $type;
  $results = getMovies($opts);
}

// Also search TMDB if enabled and local results are few
if(count($results)<6 && $q && TMDB_API_KEY!=='YOUR_TMDB_API_KEY_HERE') {
  $tmdbRes = tmdbGet('/search/multi',['query'=>$q,'language'=>'en-US']);
  if(!empty($tmdbRes['results'])) {
    foreach(array_slice($tmdbRes['results'],0,12) as $r) {
      if(!in_array($r['media_type'],['movie','tv'])) continue;
      $results[] = [
        'id'          => 0,
        'title'       => $r['title'] ?? $r['name'],
        'slug'        => makeSlug($r['title']??$r['name']??''),
        'poster'      => $r['poster_path'] ? TMDB_IMG.'w300'.$r['poster_path'] : '',
        'release_year'=> substr($r['release_date']??$r['first_air_date']??'',0,4),
        'rating'      => round($r['vote_average']??0,1),
        'type'        => $r['media_type']==='tv'?'tvshow':'movie',
      ];
    }
  }
}

require_once 'includes/header.php';
?>

<div class="search-hero">
  <h1>Search CineVault</h1>
  <div class="search-big">
    <form method="GET">
      <input type="text" name="q" placeholder="Movies, TV shows, actors…"
             value="<?= htmlspecialchars($q) ?>" autofocus>
      <button type="submit"><i class="fa fa-search"></i></button>
    </form>
  </div>
  <?php if($q): ?>
  <p style="margin-top:14px;color:var(--text3);font-size:.9rem">
    <?= count($results) ?> result<?= count($results)!=1?'s':'' ?> for
    "<strong style="color:var(--text)"><?= htmlspecialchars($q) ?></strong>"
  </p>
  <?php endif; ?>
</div>

<section class="section" style="padding-top:0">
  <?php if($q && !empty($results)): ?>
  <!-- Type filter -->
  <div style="display:flex;gap:8px;margin-bottom:24px">
    <a href="?q=<?= urlencode($q) ?>" class="genre-pill <?= !$type?'active':'' ?>">All</a>
    <a href="?q=<?= urlencode($q) ?>&type=movie"  class="genre-pill <?= $type==='movie'?'active':'' ?>">🎬 Movies</a>
    <a href="?q=<?= urlencode($q) ?>&type=tvshow" class="genre-pill <?= $type==='tvshow'?'active':'' ?>">📺 TV Shows</a>
  </div>

  <div class="movie-grid">
    <?php foreach($results as $m): ?>
    <div class="card">
      <img class="card-poster"
           data-src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
           src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 180 270'%3E%3Crect width='180' height='270' fill='%230f0f1a'/%3E%3C/svg%3E"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <?php if($m['rating']??0): ?>
      <div class="card-rating">⭐ <?= number_format((float)$m['rating'],1) ?></div>
      <?php endif; ?>
      <div class="card-overlay">
        <?php if($m['id']>0): ?>
        <a href="watch.php?id=<?= $m['id'] ?>" class="card-play" onclick="event.stopPropagation()">
          <i class="fa fa-play"></i>
        </a>
        <?php endif; ?>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year"><?= $m['release_year']??'' ?> · <?= $m['type']==='tvshow'?'TV':'Movie' ?></div>
      </div>
      <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>"
         style="position:absolute;inset:0;z-index:1"></a>
    </div>
    <?php endforeach; ?>
  </div>

  <?php elseif($q): ?>
  <div class="empty-state">
    <div class="icon">🔍</div>
    <h3>No results found</h3>
    <p>Try different keywords or browse our categories below.</p>
  </div>
  <?php else: ?>
  <!-- Popular genres -->
  <h2 class="section-title" style="margin-bottom:20px"><span class="line"></span>Popular Categories</h2>
  <div class="categories-grid">
    <?php
    $genres = getGenres();
    $colors = ['#e50914','#ff6b35','#f5c518','#22c55e','#3b82f6','#8b5cf6','#ec4899','#06b6d4','#f97316','#14b8a6','#ef4444','#84cc16'];
    foreach($genres as $idx=>$g):
      $c = $colors[$idx % count($colors)];
    ?>
    <a href="movies.php?genre=<?= $g['slug'] ?>" class="cat-card"
       data-emoji="<?= $g['icon'] ?>"
       style="background:linear-gradient(135deg,<?=$c?>22,<?=$c?>44);border:1px solid <?=$c?>44">
      <span class="name" style="color:<?=$c?>"><?= htmlspecialchars($g['name']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
