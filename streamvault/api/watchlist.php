<?php
// api/watchlist.php
require_once '../includes/functions.php';
header('Content-Type: application/json');

if(!isLoggedIn()) {
  echo json_encode(['status'=>'login']);
  exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$action   = $body['action']  ?? 'toggle';
$movieId  = (int)($body['movie_id'] ?? 0);
$userId   = (int)$_SESSION['user_id'];

if(!$movieId) { echo json_encode(['error'=>'Invalid movie']); exit; }

if($action === 'history') {
  $progress = (int)($body['progress'] ?? 0);
  updateHistory($userId, $movieId, $progress);
  echo json_encode(['status'=>'saved']);
  exit;
}

// Default: toggle watchlist
$result = toggleWatchlist($userId, $movieId);
echo json_encode(['status'=>$result]);
