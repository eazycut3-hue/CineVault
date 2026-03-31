<?php
// ============================================================
// includes/header.php
// ============================================================
require_once __DIR__.'/functions.php';
$user    = currentUser();
$genres  = getGenres();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle).' – '.SITE_NAME : SITE_NAME ?></title>
  <meta name="description" content="<?= isset($pageDesc) ? htmlspecialchars($pageDesc) : 'Watch movies and TV shows online – CineVault' ?>">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">

  <!-- Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <!-- CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">

  <?php if(isset($extraCss)) echo $extraCss; ?>
</head>
<body class="<?= isset($_COOKIE['theme']) && $_COOKIE['theme']==='light' ? 'light-mode' : '' ?>">

<!-- ── NAVBAR ─────────────────────────────────────────────── -->
<nav class="navbar" id="mainNav">
  <a href="<?= BASE_URL ?>/index.php" class="nav-logo">
    Cine<span>Vault</span>
  </a>

  <ul class="nav-links">
    <li><a href="<?= BASE_URL ?>/index.php"   class="<?= $currentPage==='index'?'active':'' ?>">Home</a></li>
    <li><a href="<?= BASE_URL ?>/movies.php"  class="<?= $currentPage==='movies'?'active':'' ?>">Movies</a></li>
    <li><a href="<?= BASE_URL ?>/tvshows.php" class="<?= $currentPage==='tvshows'?'active':'' ?>">TV Shows</a></li>
    <li class="genre-nav-wrap" style="position:relative">
      <a href="#" onclick="return false" style="display:flex;align-items:center;gap:4px">
        Genres <i class="fa fa-chevron-down" style="font-size:.65rem"></i>
      </a>
      <div class="user-dropdown" style="min-width:220px;display:none" id="genreDropdown">
        <?php foreach(array_chunk($genres,6) as $chunk): ?>
        <?php foreach($chunk as $g): ?>
        <a href="<?= BASE_URL ?>/movies.php?genre=<?= $g['slug'] ?>">
          <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
        </a>
        <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
    </li>
  </ul>

  <div class="nav-right">
    <!-- Search -->
    <div class="nav-search-wrap">
      <div class="nav-search-icon" id="searchToggle">
        <i class="fa fa-search"></i>
      </div>
      <input type="text" class="nav-search" id="navSearch" placeholder="Search movies, shows…">
      <div class="search-dropdown" id="searchDropdown"></div>
    </div>

    <!-- Theme toggle -->
    <button class="theme-toggle" id="themeToggle" title="Toggle theme">
      <i class="fa fa-moon"></i>
    </button>

    <?php if($user): ?>
    <!-- User menu -->
    <div class="user-menu-wrap">
      <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($user['avatar']) ?>"
           onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=e50914&color=fff'"
           class="nav-avatar" alt="<?= htmlspecialchars($user['username']) ?>">
      <div class="user-dropdown">
        <a href="<?= BASE_URL ?>/profile.php"><i class="fa fa-user fa-fw"></i> Profile</a>
        <a href="<?= BASE_URL ?>/profile.php?tab=watchlist"><i class="fa fa-bookmark fa-fw"></i> Watchlist</a>
        <a href="<?= BASE_URL ?>/profile.php?tab=history"><i class="fa fa-history fa-fw"></i> History</a>
        <?php if(isAdmin()): ?>
        <hr>
        <a href="<?= BASE_URL ?>/admin/index.php"><i class="fa fa-shield fa-fw"></i> Admin Panel</a>
        <?php endif; ?>
        <hr>
        <a href="<?= BASE_URL ?>/api/auth.php?action=logout"><i class="fa fa-sign-out-alt fa-fw"></i> Logout</a>
      </div>
    </div>
    <?php else: ?>
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-ghost btn-sm">Sign In</a>
    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-sm">Join Free</a>
    <?php endif; ?>

    <!-- Hamburger -->
    <button class="hamburger" id="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Mobile menu overlay -->
<div id="mobileMenu" style="
  display:none; position:fixed; inset:0; background:rgba(8,8,16,.97);
  z-index:999; padding: 80px 24px 24px; flex-direction:column; gap:6px">
  <a href="<?= BASE_URL ?>/index.php"   style="padding:14px;font-size:1.2rem;border-bottom:1px solid var(--border)">Home</a>
  <a href="<?= BASE_URL ?>/movies.php"  style="padding:14px;font-size:1.2rem;border-bottom:1px solid var(--border)">Movies</a>
  <a href="<?= BASE_URL ?>/tvshows.php" style="padding:14px;font-size:1.2rem;border-bottom:1px solid var(--border)">TV Shows</a>
  <?php foreach($genres as $g): ?>
  <a href="<?= BASE_URL ?>/movies.php?genre=<?= $g['slug'] ?>"
     style="padding:10px 14px;font-size:.95rem;color:var(--text3)">
    <?= $g['icon'] ?> <?= htmlspecialchars($g['name']) ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>

<!-- JS BASE_URL for JS files -->
<script>const BASE_URL = '<?= BASE_URL ?>';</script>
