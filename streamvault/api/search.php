<?php
// api/search.php
require_once '../includes/functions.php';
header('Content-Type: application/json');

$q     = trim($_GET['q']    ?? '');
$genre = trim($_GET['genre'] ?? '');
$type  = trim($_GET['type']  ?? 'movie');

$opts = ['type'=>$type,'limit'=>20,'order'=>'views DESC'];
if($q)     $opts['search'] = $q;
if($genre) $opts['genre']  = $genre;

$movies = getMovies($opts);
$userId = $_SESSION['user_id'] ?? 0;

$out = [];
foreach($movies as $m) {
  $out[] = [
    'id'          => $m['id'],
    'title'       => $m['title'],
    'slug'        => $m['slug'],
    'poster'      => posterUrl($m['poster']??''),
    'release_year'=> $m['release_year'],
    'rating'      => $m['rating'],
    'type'        => $m['type'],
    'in_list'     => $userId ? inWatchlist($userId,$m['id']) : false,
  ];
}

echo json_encode($out);
