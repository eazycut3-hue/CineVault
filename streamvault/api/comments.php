<?php
// api/comments.php
require_once '../includes/functions.php';
header('Content-Type: application/json');

if(!isLoggedIn()) {
  echo json_encode(['success'=>false,'message'=>'Please sign in to comment.']);
  exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST') {
  echo json_encode(['success'=>false,'message'=>'Method not allowed.']); exit;
}

$movieId = (int)($_POST['movie_id'] ?? 0);
$body    = trim($_POST['body'] ?? '');
$userId  = (int)$_SESSION['user_id'];

if(!$movieId || strlen($body) < 2) {
  echo json_encode(['success'=>false,'message'=>'Comment is too short.']); exit;
}
if(strlen($body) > 1000) {
  echo json_encode(['success'=>false,'message'=>'Comment is too long (max 1000 chars).']); exit;
}

global $pdo;
$pdo->prepare("INSERT INTO comments (user_id,movie_id,body) VALUES(?,?,?)")
    ->execute([$userId,$movieId,$body]);

$user = currentUser();
echo json_encode([
  'success'  => true,
  'username' => $user['username'],
  'avatar'   => BASE_URL.'/uploads/'.($user['avatar']??'default.png'),
]);
