<?php
// ============================================================
// login.php
// ============================================================
require_once 'includes/config.php';

if(isLoggedIn()) { header('Location: '.BASE_URL.'/index.php'); exit; }

$error    = '';
$redirect = $_GET['redirect'] ?? BASE_URL.'/index.php';

if($_SERVER['REQUEST_METHOD']==='POST') {
  if(!verifyCsrf($_POST['csrf']??'')) { $error = 'Invalid CSRF token.'; }
  else {
    $login = trim($_POST['login']??'');
    $pass  = $_POST['password']??'';

    if(!$login || !$pass) { $error = 'Please fill in all fields.'; }
    else {
      global $pdo;
      $st = $pdo->prepare("SELECT * FROM users WHERE email=? OR username=? LIMIT 1");
      $st->execute([$login,$login]);
      $u = $st->fetch();

      if($u && password_verify($pass, $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['role']    = $u['role'];
        flash('success','Welcome back, '.$u['username'].'!');
        header('Location: '.($redirect ?: BASE_URL.'/index.php'));
        exit;
      }
      $error = 'Invalid email/username or password.';
    }
  }
}

$pageTitle = 'Sign In';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= SITE_NAME ?> – Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/main.css">
<style>
  .auth-bg-canvas {
    position:fixed;inset:0;z-index:0;
    background: radial-gradient(ellipse at 20% 50%, rgba(229,9,20,.15) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(255,107,53,.1) 0%, transparent 50%),
                var(--bg);
  }
</style>
</head>
<body>

<div class="auth-bg-canvas"></div>

<div class="auth-page">
  <div class="auth-card">
    <div class="logo">CineVault</div>
    <h2>Welcome Back</h2>
    <p class="sub">Sign in to your account to continue watching</p>

    <?php if($error): ?>
    <div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php $flash = flash('success'); if($flash): ?>
    <div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $flash ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

      <div class="form-group">
        <label>Email or Username</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-user"></i>
          <input type="text" name="login" class="form-control"
                 placeholder="your@email.com or username"
                 value="<?= htmlspecialchars($_POST['login']??'') ?>"
                 required autocomplete="username">
        </div>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-lock"></i>
          <input type="password" name="password" id="passInput" class="form-control"
                 placeholder="Enter your password"
                 required autocomplete="current-password">
          <button type="button" class="toggle-pass" onclick="togglePass()">
            <i class="fa fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.85rem;color:var(--text3)">
          <input type="checkbox" name="remember" style="accent-color:var(--accent)"> Remember me
        </label>
        <a href="forgot-password.php" style="color:var(--accent);font-size:.85rem">Forgot password?</a>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px">
        <i class="fa fa-sign-in-alt"></i> Sign In
      </button>
    </form>

    <div class="auth-divider">or</div>

    <div class="auth-alt">
      Don't have an account? <a href="register.php">Create one free</a>
    </div>

    <div style="text-align:center;margin-top:12px">
      <a href="index.php" style="color:var(--text3);font-size:.82rem">
        <i class="fa fa-arrow-left"></i> Back to Home
      </a>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const input = document.getElementById('passInput');
  const icon  = document.getElementById('eyeIcon');
  if(input.type==='password') { input.type='text'; icon.className='fa fa-eye-slash'; }
  else { input.type='password'; icon.className='fa fa-eye'; }
}
</script>
</body>
</html>
