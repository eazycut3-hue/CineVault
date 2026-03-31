<?php
// api/rating.php
require_once '../includes/functions.php';
header('Content-Type: application/json');

if(!isLoggedIn()) {
  echo json_encode(['success'=>false,'message'=>'Please sign in to rate.']);
  exit;
}

$movieId = (int)($_POST['movie_id'] ?? 0);
$score   = (int)($_POST['score']    ?? 0);

if(!$movieId || $score < 1 || $score > 10) {
  echo json_encode(['success'=>false,'message'=>'Invalid rating data.']);
  exit;
}

rateMovie((int)$_SESSION['user_id'], $movieId, $score);
echo json_encode(['success'=>true]);
