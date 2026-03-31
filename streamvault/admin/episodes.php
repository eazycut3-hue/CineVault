<?php
// ============================================================
// admin/episodes.php  –  Manage Seasons & Episodes for a TV Show
// ============================================================
require_once '../includes/functions.php';
requireAdmin();
global $pdo;

$showId   = (int)($_GET['show_id']   ?? 0);
$seasonId = (int)($_GET['season_id'] ?? 0);

$show = $showId ? getMovie($showId) : null;
if (!$show || $show['type'] !== 'tvshow') {
  header('Location: tvshows.php'); exit;
}

$flash = '';

// ── Add Season ───────────────────────────────────────────────
if (isset($_POST['add_season'])) {
  $num   = (int)($_POST['season_num'] ?? 1);
  $title = trim($_POST['season_title'] ?? '');
  $pdo->prepare("INSERT INTO seasons (movie_id,number,title) VALUES(?,?,?)")->execute([$showId,$num,$title]);
  flash('success','Season added.'); header("Location: episodes.php?show_id=$showId"); exit;
}

// ── Delete Season ────────────────────────────────────────────
if (isset($_GET['del_season'])) {
  $pdo->prepare("DELETE FROM seasons WHERE id=? AND movie_id=?")->execute([(int)$_GET['del_season'],$showId]);
  flash('success','Season deleted.'); header("Location: episodes.php?show_id=$showId"); exit;
}

// ── Add Episode ──────────────────────────────────────────────
if (isset($_POST['add_episode'])) {
  $sId  = (int)$_POST['season_id'];
  $num  = (int)$_POST['ep_num'];
  $ttl  = trim($_POST['ep_title']  ?? '');
  $desc = trim($_POST['ep_desc']   ?? '');
  $dur  = (int)($_POST['ep_dur']   ?? 0) ?: null;
  $vUrl = trim($_POST['ep_video']  ?? '');
  $thumb = '';

  // Thumbnail upload
  if (!empty($_FILES['ep_thumb']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['ep_thumb']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
      if (!is_dir(UPLOAD_PATH.'thumbnails')) mkdir(UPLOAD_PATH.'thumbnails', 0755, true);
      $fname = 'thumbnails/'.time().'_'.uniqid().'.'.$ext;
      if (move_uploaded_file($_FILES['ep_thumb']['tmp_name'], UPLOAD_PATH.$fname)) $thumb = $fname;
    }
  }

  $pdo->prepare("INSERT INTO episodes (season_id,number,title,description,duration,video_url,thumbnail)
                 VALUES(?,?,?,?,?,?,?)")->execute([$sId,$num,$ttl,$desc,$dur,$vUrl,$thumb]);
  flash('success','Episode added.'); header("Location: episodes.php?show_id=$showId&season_id=$sId"); exit;
}

// ── Delete Episode ───────────────────────────────────────────
if (isset($_GET['del_ep'])) {
  $ep  = $pdo->prepare("SELECT season_id FROM episodes WHERE id=?"); $ep->execute([(int)$_GET['del_ep']]);
  $row = $ep->fetch();
  $pdo->prepare("DELETE FROM episodes WHERE id=?")->execute([(int)$_GET['del_ep']]);
  flash('success','Episode deleted.'); header("Location: episodes.php?show_id=$showId&season_id=".($row['season_id']??0)); exit;
}

// ── Load data ────────────────────────────────────────────────
$seasons = $pdo->prepare("SELECT * FROM seasons WHERE movie_id=? ORDER BY number");
$seasons->execute([$showId]);
$seasonList = $seasons->fetchAll();

$episodes = [];
if ($seasonId) {
  $epSt = $pdo->prepare("SELECT * FROM episodes WHERE season_id=? ORDER BY number");
  $epSt->execute([$seasonId]);
  $episodes = $epSt->fetchAll();
}

$fl = flash('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Episodes – <?= htmlspecialchars($show['title']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <h1>📺 <?= htmlspecialchars($show['title']) ?></h1>
      <a href="edit-movie.php?id=<?= $showId ?>" class="btn btn-ghost btn-sm">
        <i class="fa fa-arrow-left"></i> Back to Show
      </a>
    </div>

    <?php if ($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?= $fl ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:260px 1fr;gap:20px;align-items:start">

      <!-- Sidebar: Seasons -->
      <div>
        <div class="admin-form-card">
          <h2>Seasons</h2>
          <?php foreach ($seasonList as $s): ?>
          <a href="episodes.php?show_id=<?= $showId ?>&season_id=<?= $s['id'] ?>"
             style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-radius:8px;margin-bottom:6px;background:<?= $seasonId===$s['id']?'var(--accent)':'var(--bg3)' ?>;transition:background .2s;text-decoration:none;color:var(--text)">
            <span style="font-weight:600">Season <?= $s['number'] ?></span>
            <div style="display:flex;align-items:center;gap:8px">
              <small style="opacity:.7">
                <?php
                $ec = $pdo->prepare("SELECT COUNT(*) FROM episodes WHERE season_id=?");
                $ec->execute([$s['id']]);
                echo $ec->fetchColumn().' eps';
                ?>
              </small>
              <a href="episodes.php?show_id=<?= $showId ?>&del_season=<?= $s['id'] ?>"
                 onclick="return confirm('Delete season <?= $s['number'] ?> and all its episodes?')"
                 style="color:<?= $seasonId===$s['id']?'rgba(255,255,255,.7)':'#f87171' ?>;font-size:.75rem;text-decoration:none">
                <i class="fa fa-trash"></i>
              </a>
            </div>
          </a>
          <?php endforeach; ?>

          <!-- Add season form -->
          <form method="POST" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border)">
            <p style="font-size:.8rem;color:var(--text3);margin-bottom:8px">Add New Season</p>
            <div class="form-group">
              <label>Season Number</label>
              <input type="number" name="season_num" class="form-control"
                     value="<?= count($seasonList)+1 ?>" min="1" required>
            </div>
            <div class="form-group">
              <label>Title (optional)</label>
              <input type="text" name="season_title" class="form-control" placeholder="e.g. The Beginning">
            </div>
            <button type="submit" name="add_season" class="btn btn-primary btn-sm" style="width:100%;justify-content:center">
              <i class="fa fa-plus"></i> Add Season
            </button>
          </form>
        </div>
      </div>

      <!-- Main: Episodes -->
      <div>
        <?php if ($seasonId): ?>
        <?php $curSeason = array_values(array_filter($seasonList, fn($s)=>$s['id']===$seasonId))[0] ?? null; ?>
        <div class="admin-form-card">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
            <h2 style="margin:0">
              Season <?= $curSeason['number'] ?? '?' ?>
              <?php if ($curSeason['title'] ?? ''): ?> – <?= htmlspecialchars($curSeason['title']) ?><?php endif; ?>
            </h2>
            <span style="color:var(--text3);font-size:.85rem"><?= count($episodes) ?> episodes</span>
          </div>

          <!-- Episodes list -->
          <?php if (!empty($episodes)): ?>
          <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px">
            <?php foreach ($episodes as $ep): ?>
            <div style="display:flex;gap:14px;align-items:center;padding:12px 14px;background:var(--bg3);border-radius:10px">
              <?php if ($ep['thumbnail']): ?>
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($ep['thumbnail']) ?>"
                   style="width:80px;height:45px;border-radius:6px;object-fit:cover;flex:0 0 auto"
                   onerror="this.style.display='none'">
              <?php else: ?>
              <div style="width:80px;height:45px;border-radius:6px;background:var(--surface);display:flex;align-items:center;justify-content:center;flex:0 0 auto;color:var(--text3)">
                <i class="fa fa-film"></i>
              </div>
              <?php endif; ?>
              <div style="flex:1;min-width:0">
                <div style="font-weight:600">E<?= $ep['number'] ?> – <?= htmlspecialchars($ep['title'] ?: 'Episode '.$ep['number']) ?></div>
                <?php if ($ep['description']): ?>
                <div style="font-size:.78rem;color:var(--text3);margin-top:2px"><?= htmlspecialchars(truncate($ep['description'],80)) ?></div>
                <?php endif; ?>
                <div style="font-size:.75rem;color:var(--text3);margin-top:3px;display:flex;gap:12px">
                  <?php if ($ep['duration']): ?><span>⏱ <?= durationFmt($ep['duration']) ?></span><?php endif; ?>
                  <?php if ($ep['video_url']): ?><span style="color:#4ade80">✅ Video set</span><?php endif; ?>
                </div>
              </div>
              <a href="episodes.php?show_id=<?= $showId ?>&season_id=<?= $seasonId ?>&del_ep=<?= $ep['id'] ?>"
                 onclick="return confirm('Delete this episode?')"
                 style="color:#f87171;font-size:.85rem;flex:0 0 auto;padding:6px">
                <i class="fa fa-trash"></i>
              </a>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p style="color:var(--text3);margin-bottom:20px">No episodes yet. Add the first one below.</p>
          <?php endif; ?>

          <!-- Add episode form -->
          <div style="border-top:1px solid var(--border);padding-top:20px">
            <h3 style="font-size:1rem;font-weight:600;margin-bottom:16px">Add Episode</h3>
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="season_id" value="<?= $seasonId ?>">
              <div class="form-row">
                <div class="form-group">
                  <label>Episode Number</label>
                  <input type="number" name="ep_num" class="form-control"
                         value="<?= count($episodes)+1 ?>" min="1" required>
                </div>
                <div class="form-group">
                  <label>Duration (minutes)</label>
                  <input type="number" name="ep_dur" class="form-control" placeholder="45" min="1">
                </div>
              </div>
              <div class="form-group">
                <label>Episode Title</label>
                <input type="text" name="ep_title" class="form-control" placeholder="Episode title">
              </div>
              <div class="form-group">
                <label>Description</label>
                <textarea name="ep_desc" class="form-control" rows="3" placeholder="Episode synopsis…"></textarea>
              </div>
              <div class="form-group">
                <label>Video URL (embed or direct link)</label>
                <input type="url" name="ep_video" class="form-control" placeholder="https://…">
              </div>
              <div class="form-group" style="margin-bottom:16px">
                <label>Thumbnail Image</label>
                <input type="file" name="ep_thumb" class="form-control" accept="image/*">
              </div>
              <button type="submit" name="add_episode" class="btn btn-primary">
                <i class="fa fa-plus"></i> Add Episode
              </button>
            </form>
          </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
          <div class="icon">📺</div>
          <h3>Select a Season</h3>
          <p>Choose a season from the left panel to manage its episodes.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
