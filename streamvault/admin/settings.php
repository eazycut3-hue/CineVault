<?php
// ============================================================
// admin/settings.php
// ============================================================
require_once '../includes/functions.php';
requireAdmin();

global $pdo;

if($_SERVER['REQUEST_METHOD']==='POST') {
  $keys = ['site_name','tmdb_api_key','per_page','allow_register','maintenance'];
  foreach($keys as $k) {
    $v = trim($_POST[$k]??'');
    $pdo->prepare("INSERT INTO settings (`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")
        ->execute([$k,$v]);
  }
  flash('success','Settings saved!');
  header('Location: settings.php'); exit;
}

$settings = [];
$rows = $pdo->query("SELECT * FROM settings")->fetchAll();
foreach($rows as $r) $settings[$r['key']] = $r['value'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin – Settings</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar"><h1>Site Settings</h1></div>

    <?php $fl=flash('success'); if($fl): ?>
    <div class="alert alert-success" style="margin-bottom:20px"><i class="fa fa-check-circle"></i> <?=$fl?></div>
    <?php endif; ?>

    <div class="admin-form-card" style="max-width:640px">
      <h2>General Settings</h2>
      <form method="POST">
        <div class="form-group">
          <label>Site Name</label>
          <input type="text" name="site_name" class="form-control"
                 value="<?= htmlspecialchars($settings['site_name']??'CineVault') ?>" required>
        </div>

        <div class="form-group">
          <label>TMDB API Key
            <a href="https://www.themoviedb.org/settings/api" target="_blank"
               style="color:var(--accent);font-size:.78rem;margin-left:8px">(Get free key ↗)</a>
          </label>
          <input type="text" name="tmdb_api_key" class="form-control"
                 value="<?= htmlspecialchars($settings['tmdb_api_key']??'') ?>"
                 placeholder="YOUR_TMDB_API_KEY_HERE">
          <small style="color:var(--text3)">Required for TMDB import and live search from TMDB.</small>
        </div>

        <div class="form-group">
          <label>Movies Per Page</label>
          <input type="number" name="per_page" class="form-control"
                 value="<?= (int)($settings['per_page']??24) ?>" min="6" max="100">
        </div>

        <div style="display:flex;gap:20px;flex-wrap:wrap;margin-bottom:18px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
            <input type="checkbox" name="allow_register" value="1" style="accent-color:var(--accent)"
                   <?= ($settings['allow_register']??'1')==='1'?'checked':'' ?>>
            Allow new registrations
          </label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
            <input type="checkbox" name="maintenance" value="1" style="accent-color:var(--accent)"
                   <?= ($settings['maintenance']??'0')==='1'?'checked':'' ?>>
            Maintenance mode (blocks visitors)
          </label>
        </div>

        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Settings</button>
      </form>
    </div>

    <!-- Server info -->
    <div class="admin-form-card" style="max-width:640px;margin-top:20px">
      <h2>System Info</h2>
      <table class="data-table">
        <tbody>
          <tr><td style="color:var(--text3)">PHP Version</td><td><?= PHP_VERSION ?></td></tr>
          <tr><td style="color:var(--text3)">Server</td><td><?= $_SERVER['SERVER_SOFTWARE']??'Unknown' ?></td></tr>
          <tr><td style="color:var(--text3)">Upload Dir</td><td><?= UPLOAD_PATH ?></td></tr>
          <tr><td style="color:var(--text3)">Max Upload</td><td><?= ini_get('upload_max_filesize') ?></td></tr>
          <tr><td style="color:var(--text3)">TMDB Status</td>
            <td>
              <?php if(TMDB_API_KEY !== 'YOUR_TMDB_API_KEY_HERE'): ?>
              <span class="badge badge-green">✅ Configured</span>
              <?php else: ?>
              <span class="badge badge-red">❌ Not configured</span>
              <?php endif; ?>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
