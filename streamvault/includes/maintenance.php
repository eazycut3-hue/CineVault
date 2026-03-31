<?php
// ============================================================
// includes/maintenance.php
// Include AFTER config.php on every public page if desired.
// Automatically bypassed for admin and the maintenance page itself.
// ============================================================

// Only run maintenance check if DB is available
if (isset($pdo)) {
  try {
    $st = $pdo->query("SELECT `value` FROM settings WHERE `key`='maintenance' LIMIT 1");
    $maintenanceMode = (bool)($st->fetchColumn());
  } catch (Exception $e) {
    $maintenanceMode = false;
  }

  $isAdminPage  = str_contains($_SERVER['PHP_SELF'], '/admin/');
  $isLoginPage  = basename($_SERVER['PHP_SELF']) === 'login.php';
  $isAdminUser  = ($_SESSION['role'] ?? '') === 'admin';

  if ($maintenanceMode && !$isAdminPage && !$isAdminUser && !$isLoginPage) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title>Maintenance – CineVault</title>
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;600&display=swap" rel="stylesheet">
      <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{background:#080810;color:#f0f0f8;font-family:'DM Sans',sans-serif;
             min-height:100vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:20px}
        h1{font-family:'Bebas Neue',sans-serif;font-size:5rem;letter-spacing:2px;color:#e50914;line-height:1}
        p{color:#6b6b8b;margin:16px auto;max-width:400px;line-height:1.7}
        .icon{font-size:4rem;margin-bottom:16px}
        a{color:#e50914;text-decoration:none}
      </style>
    </head>
    <body>
      <div>
        <div class="icon">🔧</div>
        <h1>Down for<br>Maintenance</h1>
        <p>CineVault is currently undergoing scheduled maintenance.<br>We'll be back shortly!</p>
        <p style="margin-top:24px"><a href="login.php">Admin? Sign in →</a></p>
      </div>
    </body>
    </html>
    <?php
    exit;
  }
}
