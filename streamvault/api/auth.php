<?php
// api/auth.php
require_once '../includes/config.php';

$action = $_GET['action'] ?? '';

switch($action) {
  case 'logout':
    session_destroy();
    header('Location: '.BASE_URL.'/index.php');
    exit;

  case 'delete_account':
    if(!isLoggedIn()) { header('Location: '.BASE_URL.'/login.php'); exit; }
    global $pdo;
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$_SESSION['user_id']]);
    session_destroy();
    header('Location: '.BASE_URL.'/index.php');
    exit;

  default:
    header('Location: '.BASE_URL.'/index.php');
}
