<?php
// api/tmdb-import.php  –  Import a movie/show from TMDB into the local DB
require_once '../includes/functions.php';
header('Content-Type: application/json');

requireAdmin();

if(TMDB_API_KEY === 'YOUR_TMDB_API_KEY_HERE') {
  echo json_encode(['success'=>false,'message'=>'TMDB API key not configured.']); exit;
}

$tmdbId = (int)($_POST['tmdb_id'] ?? 0);
$type   = $_POST['type'] ?? 'movie';

if(!$tmdbId) { echo json_encode(['success'=>false,'message'=>'TMDB ID required.']); exit; }

// Check if already imported
global $pdo;
$exists = $pdo->prepare("SELECT id FROM movies WHERE tmdb_id=?");
$exists->execute([$tmdbId]);
if($exists->fetch()) {
  echo json_encode(['success'=>false,'message'=>'Movie already in database.']); exit;
}

$endpoint = $type === 'tvshow' ? "/tv/$tmdbId" : "/movie/$tmdbId";
$data = tmdbGet($endpoint, ['append_to_response'=>'videos,genres']);

if(!$data || isset($data['status_code'])) {
  echo json_encode(['success'=>false,'message'=>'Could not fetch from TMDB.']); exit;
}

// Extract trailer
$trailerUrl = '';
if(!empty($data['videos']['results'])) {
  foreach($data['videos']['results'] as $v) {
    if($v['type']==='Trailer' && $v['site']==='YouTube') {
      $trailerUrl = 'https://www.youtube.com/embed/'.$v['key'];
      break;
    }
  }
}

$title  = $data['title'] ?? $data['name'] ?? 'Unknown';
$slug   = makeSlug($title).'-'.($data['release_date']??$data['first_air_date']??date('Y'));
$year   = substr($data['release_date']??$data['first_air_date']??'', 0, 4);
$dur    = $data['runtime'] ?? ($data['episode_run_time'][0] ?? 0);

$pdo->prepare("INSERT INTO movies (tmdb_id,title,slug,description,release_year,duration,rating,vote_count,poster,backdrop,trailer_url,type,status,is_trending)
               VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'published',1)")
    ->execute([
        $tmdbId, $title, $slug,
        $data['overview']??'',
        $year ?: null,
        $dur ?: null,
        round($data['vote_average']??0, 1),
        $data['vote_count']??0,
        $data['poster_path']   ? TMDB_IMG.'w500'.$data['poster_path']    : null,
        $data['backdrop_path'] ? TMDB_IMG.'original'.$data['backdrop_path'] : null,
        $trailerUrl,
        $type==='tvshow'?'tvshow':'movie',
    ]);

$movieId = (int)$pdo->lastInsertId();

// Link genres
foreach(($data['genres']??[]) as $g) {
  $st = $pdo->prepare("SELECT id FROM genres WHERE name LIKE ?");
  $st->execute(['%'.$g['name'].'%']);
  $localGenre = $st->fetch();
  if($localGenre) {
    $pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id,genre_id) VALUES(?,?)")
        ->execute([$movieId,$localGenre['id']]);
  }
}

echo json_encode(['success'=>true,'movie_id'=>$movieId,'title'=>$title]);
