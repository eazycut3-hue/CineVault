<?php
// ============================================================
// profile.php  –  User Dashboard
// ============================================================
require_once 'includes/functions.php';
requireLogin();

$user     = currentUser();
$activeTab = $_GET['tab'] ?? 'overview';
$pageTitle = 'My Profile';

global $pdo;

// ── Handle profile update ────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
  if(!verifyCsrf($_POST['csrf']??'')) { flash('error','CSRF mismatch'); }
  elseif($_POST['action']==='update_profile') {
    $bio   = trim($_POST['bio']??'');
    $uname = trim($_POST['username']??$user['username']);
    $email = trim($_POST['email']??$user['email']);

    // Avatar upload
    $avatar = $user['avatar'];
    if(!empty($_FILES['avatar']['tmp_name'])) {
      $ext = strtolower(pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION));
      if(in_array($ext,['jpg','jpeg','png','gif','webp'])) {
        $newName = 'avatars/'.$user['id'].'_'.time().'.'.$ext;
        if(!is_dir(UPLOAD_PATH.'avatars')) mkdir(UPLOAD_PATH.'avatars',0755,true);
        if(move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_PATH.$newName))
          $avatar = $newName;
      }
    }

    $pdo->prepare("UPDATE users SET username=?,email=?,bio=?,avatar=? WHERE id=?")
        ->execute([$uname,$email,$bio,$avatar,$user['id']]);
    flash('success','Profile updated!');
    header('Location: profile.php?tab=settings'); exit;
  } elseif($_POST['action']==='change_password') {
    $old = $_POST['old_pass']??'';
    $new = $_POST['new_pass']??'';
    $cnf = $_POST['confirm_pass']??'';
    if(!password_verify($old,$user['password'])) flash('error','Current password is incorrect.');
    elseif(strlen($new)<8)                       flash('error','New password must be 8+ characters.');
    elseif($new!==$cnf)                          flash('error','Passwords do not match.');
    else {
      $pdo->prepare("UPDATE users SET password=? WHERE id=?")
          ->execute([password_hash($new,PASSWORD_BCRYPT,['cost'=>12]),$user['id']]);
      flash('success','Password changed!');
    }
    header('Location: profile.php?tab=settings'); exit;
  }
}

// Stats
$wlCount  = (int)$pdo->prepare("SELECT COUNT(*) FROM watchlist WHERE user_id=?")->execute([$user['id']]) ? (int)$pdo->query("SELECT COUNT(*) FROM watchlist WHERE user_id={$user['id']}")->fetchColumn() : 0;
$ratCount = (int)$pdo->query("SELECT COUNT(*) FROM ratings WHERE user_id={$user['id']}")->fetchColumn();
$comCount = (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE user_id={$user['id']}")->fetchColumn();
$watchlist = getWatchlist($user['id']);
$history   = getHistory($user['id'],20);

require_once 'includes/header.php';
?>

<!-- Profile header -->
<div class="profile-header">
  <div class="profile-avatar-wrap">
    <img class="profile-avatar"
         src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($user['avatar']) ?>"
         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=e50914&color=fff&size=200'"
         alt="<?= htmlspecialchars($user['username']) ?>">
    <label for="quickAvatar" class="profile-edit-avatar" title="Change avatar">
      <i class="fa fa-camera"></i>
    </label>
  </div>

  <div class="profile-meta">
    <h1><?= htmlspecialchars($user['username']) ?></h1>
    <p><?= htmlspecialchars($user['email']) ?></p>
    <?php if($user['bio']): ?>
    <p style="margin-top:6px;color:var(--text2);font-size:.88rem;max-width:400px"><?= htmlspecialchars($user['bio']) ?></p>
    <?php endif; ?>
    <div class="profile-stats">
      <div class="stat"><strong><?= $wlCount ?></strong><span>Watchlist</span></div>
      <div class="stat"><strong><?= $ratCount ?></strong><span>Rated</span></div>
      <div class="stat"><strong><?= $comCount ?></strong><span>Reviews</span></div>
      <div class="stat"><strong><?= date('Y',strtotime($user['created_at'])) ?></strong><span>Joined</span></div>
    </div>
  </div>

  <div class="profile-plan" style="margin-left:auto;align-self:flex-start;margin-top:var(--nav-h)">
    <?= strtoupper($user['plan']) ?> Plan
  </div>
</div>

<!-- Quick avatar upload (hidden) -->
<form method="POST" enctype="multipart/form-data" id="quickAvatarForm">
  <input type="hidden" name="action" value="update_profile">
  <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
  <input type="hidden" name="username" value="<?= htmlspecialchars($user['username']) ?>">
  <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
  <input type="file" name="avatar" id="quickAvatar" accept="image/*" style="display:none"
         onchange="this.form.submit()">
</form>

<!-- Tabs -->
<div class="detail-tabs">
  <?php
  $tabs = ['overview'=>'📊 Overview','watchlist'=>'🔖 Watchlist','history'=>'🕐 History','settings'=>'⚙️ Settings'];
  foreach($tabs as $t=>$l):
  ?>
  <a href="profile.php?tab=<?=$t?>" class="tab-btn <?= $activeTab===$t?'active':'' ?>"
     style="text-decoration:none"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<div style="padding:clamp(16px,4vw,48px) clamp(16px,5vw,60px)">

<!-- ── Overview ── -->
<?php if($activeTab==='overview'): ?>
<div style="max-width:900px">
  <?php $e=flash('success'); if($e): ?>
  <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$e?></div>
  <?php endif; ?>
  <?php $e=flash('error'); if($e): ?>
  <div class="alert alert-danger" style="margin-bottom:20px"><i class="fa fa-exclamation-circle"></i> <?=$e?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:36px">
    <?php $statItems=[['🎬',$wlCount,'In Watchlist'],['⭐',$ratCount,'Titles Rated'],['💬',$comCount,'Reviews Posted'],['🕐',count($history),'Recently Watched']];
    foreach($statItems as [$ic,$v,$l]): ?>
    <div class="stat-card">
      <div class="ico"><?=$ic?></div>
      <div class="val"><?=$v?></div>
      <div class="lbl"><?=$l?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if(!empty($history)): ?>
  <h2 style="font-family:var(--font-head);font-size:1.5rem;letter-spacing:1px;margin-bottom:16px">
    <span class="line"></span>Continue Watching
  </h2>
  <div class="movie-row" style="margin-bottom:32px">
    <?php foreach(array_slice($history,0,10) as $m):
      $prog = isset($m['progress'],$m['duration']) && $m['duration'] ? min(100,round($m['progress']/($m['duration']*60)*100)) : 0;
    ?>
    <div class="card card-wide">
      <img class="card-poster" src="<?= htmlspecialchars($m['backdrop']??posterUrl($m['poster']??'')) ?>"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <div class="card-overlay" style="opacity:1">
        <?php if($prog>0): ?>
        <div style="width:100%;height:3px;background:rgba(255,255,255,.2);border-radius:2px;margin-bottom:5px">
          <div style="width:<?=$prog?>%;height:100%;background:var(--accent);border-radius:2px"></div>
        </div>
        <?php endif; ?>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year"><?= $prog ?>% watched</div>
      </div>
      <a href="watch.php?id=<?=$m['id']?>" style="position:absolute;inset:0;z-index:1"></a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if(!empty($watchlist)): ?>
  <h2 style="font-family:var(--font-head);font-size:1.5rem;letter-spacing:1px;margin-bottom:16px">
    <span class="line"></span>My Watchlist
  </h2>
  <div class="movie-row">
    <?php foreach(array_slice($watchlist,0,10) as $m): ?>
    <div class="card">
      <img class="card-poster" src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
           alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
      <div class="card-overlay">
        <a href="watch.php?id=<?=$m['id']?>" class="card-play" onclick="event.stopPropagation()">
          <i class="fa fa-play"></i>
        </a>
        <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
        <div class="card-year"><?= $m['release_year']??'' ?></div>
      </div>
      <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>" style="position:absolute;inset:0;z-index:1"></a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ── Watchlist ── -->
<?php elseif($activeTab==='watchlist'): ?>
<h2 style="font-family:var(--font-head);font-size:1.8rem;letter-spacing:1px;margin-bottom:24px">My Watchlist</h2>
<?php if(!empty($watchlist)): ?>
<div class="movie-grid">
  <?php foreach($watchlist as $m): ?>
  <div class="card">
    <img class="card-poster" src="<?= htmlspecialchars(posterUrl($m['poster']??'')) ?>"
         alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
    <div class="card-rating">⭐ <?= number_format((float)($m['rating']??0),1) ?></div>
    <button class="card-watchlist in-list" data-wl="<?=$m['id']?>"
            onclick="event.preventDefault();event.stopPropagation();this.closest('.card').remove()">
      <i class="fa fa-times"></i>
    </button>
    <div class="card-overlay">
      <a href="watch.php?id=<?=$m['id']?>" class="card-play" onclick="event.stopPropagation()">
        <i class="fa fa-play"></i>
      </a>
      <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
      <div class="card-year"><?= $m['release_year']??'' ?></div>
    </div>
    <a href="movie-detail.php?slug=<?= htmlspecialchars($m['slug']) ?>" style="position:absolute;inset:0;z-index:1"></a>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state"><div class="icon">🔖</div><h3>Your watchlist is empty</h3>
<p>Browse movies and click the bookmark icon to add them here.</p>
<a href="movies.php" class="btn btn-primary" style="margin-top:20px">Browse Movies</a></div>
<?php endif; ?>

<!-- ── History ── -->
<?php elseif($activeTab==='history'): ?>
<h2 style="font-family:var(--font-head);font-size:1.8rem;letter-spacing:1px;margin-bottom:24px">Watch History</h2>
<?php if(!empty($history)): ?>
<div class="movie-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
  <?php foreach($history as $m):
    $prog = isset($m['progress'],$m['duration']) && $m['duration'] ? min(100,round($m['progress']/($m['duration']*60)*100)) : 0;
  ?>
  <div class="card card-wide">
    <img class="card-poster" src="<?= htmlspecialchars($m['backdrop']??posterUrl($m['poster']??'')) ?>"
         alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
    <div class="card-overlay" style="opacity:1">
      <?php if($prog>0): ?>
      <div style="width:100%;height:3px;background:rgba(255,255,255,.2);border-radius:2px;margin-bottom:5px">
        <div style="width:<?=$prog?>%;height:100%;background:var(--accent);border-radius:2px"></div>
      </div>
      <?php endif; ?>
      <div class="card-title"><?= htmlspecialchars($m['title']) ?></div>
      <div class="card-year"><?= $prog ?>% watched</div>
    </div>
    <a href="watch.php?id=<?=$m['id']?>" style="position:absolute;inset:0;z-index:1"></a>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state"><div class="icon">🕐</div><h3>No watch history yet</h3>
<p>Start watching movies to see your history here.</p>
<a href="movies.php" class="btn btn-primary" style="margin-top:20px">Start Watching</a></div>
<?php endif; ?>

<!-- ── Settings ── -->
<?php elseif($activeTab==='settings'): ?>
<div class="settings-form">
  <?php $e=flash('success'); if($e): ?>
  <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$e?></div>
  <?php endif; ?>
  <?php $e=flash('error'); if($e): ?>
  <div class="alert alert-danger" style="margin-bottom:20px"><i class="fa fa-exclamation-circle"></i> <?=$e?></div>
  <?php endif; ?>

  <!-- Profile info -->
  <div class="settings-section">
    <h3>Profile Information</h3>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update_profile">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <div class="form-row">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label>Bio</label>
        <textarea name="bio" class="form-control" rows="3" placeholder="Tell us about yourself…"><?= htmlspecialchars($user['bio']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>Profile Photo</label>
        <input type="file" name="avatar" class="form-control" accept="image/*" data-preview="avatarPreview">
        <img id="avatarPreview" class="img-preview" src="" alt="Preview" style="aspect-ratio:1;width:100px;border-radius:50%">
      </div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
  </div>

  <!-- Change password -->
  <div class="settings-section">
    <h3>Change Password</h3>
    <form method="POST">
      <input type="hidden" name="action" value="change_password">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label>Current Password</label>
        <input type="password" name="old_pass" class="form-control" required>
      </div>
      <div class="form-group">
        <label>New Password</label>
        <input type="password" name="new_pass" class="form-control" required minlength="8">
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_pass" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary">Update Password</button>
    </form>
  </div>

  <!-- Danger zone -->
  <div class="settings-section">
    <h3 style="color:#f87171">Danger Zone</h3>
    <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.25);border-radius:12px;padding:20px">
      <p style="color:var(--text2);font-size:.9rem;margin-bottom:14px">
        Once you delete your account, all of your data will be permanently removed.
      </p>
      <button class="btn btn-sm" style="background:rgba(239,68,68,.2);color:#f87171;border:1px solid rgba(239,68,68,.3)"
              onclick="confirm('Are you sure? This cannot be undone.') && (location='api/auth.php?action=delete_account')">
        <i class="fa fa-trash"></i> Delete My Account
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

</div><!-- /content -->

<?php require_once 'includes/footer.php'; ?>
