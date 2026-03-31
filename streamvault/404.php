<?php
// 404.php
require_once 'includes/config.php';
header('HTTP/1.0 404 Not Found');
$pageTitle = '404 – Page Not Found';
require_once 'includes/header.php';
?>
<div style="min-height:70vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:40px 20px;padding-top:calc(var(--nav-h)+40px)">
  <div style="font-size:8rem;line-height:1;margin-bottom:16px;filter:grayscale(.4)">🎬</div>
  <h1 style="font-family:var(--font-head);font-size:clamp(4rem,12vw,8rem);letter-spacing:2px;color:var(--accent);line-height:.9">404</h1>
  <h2 style="font-size:1.4rem;font-weight:600;margin:12px 0 10px">Scene not found</h2>
  <p style="color:var(--text3);max-width:400px;line-height:1.7;margin-bottom:28px">
    The page you're looking for has been cut from the script. Maybe it was moved, deleted, or never existed.
  </p>
  <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center">
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary"><i class="fa fa-home"></i> Go Home</a>
    <a href="<?= BASE_URL ?>/movies.php" class="btn btn-ghost"><i class="fa fa-film"></i> Browse Movies</a>
    <button onclick="history.back()" class="btn btn-ghost"><i class="fa fa-arrow-left"></i> Go Back</button>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
