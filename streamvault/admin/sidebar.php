<?php // admin/sidebar.php ?>
<aside class="admin-sidebar" id="adminSidebar">
  <div class="admin-logo">CineVault</div>

  <div class="admin-menu-label">Main</div>
  <nav class="admin-nav">
    <a href="index.php"   class="<?= basename($_SERVER['PHP_SELF'])==='index.php'?'active':'' ?>">
      <span class="ico">📊</span> Dashboard
    </a>
    <a href="movies.php"  class="<?= basename($_SERVER['PHP_SELF'])==='movies.php'?'active':'' ?>">
      <span class="ico">🎬</span> Movies
    </a>
    <a href="tvshows.php" class="<?= basename($_SERVER['PHP_SELF'])==='tvshows.php'?'active':'' ?>">
      <span class="ico">📺</span> TV Shows
    </a>
    <a href="add-movie.php" class="<?= basename($_SERVER['PHP_SELF'])==='add-movie.php'?'active':'' ?>">
      <span class="ico">➕</span> Add Content
    </a>
    <a href="tmdb-search.php" class="<?= basename($_SERVER['PHP_SELF'])==='tmdb-search.php'?'active':'' ?>">
      <span class="ico">🔍</span> TMDB Import
    </a>
    <a href="episodes.php" class="<?= basename($_SERVER['PHP_SELF'])==='episodes.php'?'active':'' ?>">
      <span class="ico">📋</span> Episodes
    </a>
  </nav>

  <div class="admin-menu-label">Users</div>
  <nav class="admin-nav">
    <a href="users.php"    class="<?= basename($_SERVER['PHP_SELF'])==='users.php'?'active':'' ?>">
      <span class="ico">👥</span> Users
    </a>
    <a href="comments.php" class="<?= basename($_SERVER['PHP_SELF'])==='comments.php'?'active':'' ?>">
      <span class="ico">💬</span> Reviews
    </a>
  </nav>

  <div class="admin-menu-label">System</div>
  <nav class="admin-nav">
    <a href="genres.php"   class="<?= basename($_SERVER['PHP_SELF'])==='genres.php'?'active':'' ?>">
      <span class="ico">🏷️</span> Genres
    </a>
    <a href="settings.php" class="<?= basename($_SERVER['PHP_SELF'])==='settings.php'?'active':'' ?>">
      <span class="ico">⚙️</span> Settings
    </a>
    <a href="../index.php" target="_blank">
      <span class="ico">🌐</span> View Site
    </a>
    <a href="../api/auth.php?action=logout">
      <span class="ico">🚪</span> Logout
    </a>
  </nav>

  <div style="position:absolute;bottom:20px;left:0;right:0;padding:0 20px">
    <div style="background:var(--surface2);border-radius:12px;padding:12px;font-size:.8rem">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
        <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($_SESSION['role']??'user') ?>"
             onerror="this.style.display='none'"
             style="width:28px;height:28px;border-radius:50%">
        <div>
          <div style="font-weight:600;font-size:.82rem">Admin Panel</div>
          <div style="color:var(--text3);font-size:.73rem">v2.0 · CineVault</div>
        </div>
      </div>
    </div>
  </div>
</aside>
