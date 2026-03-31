<?php
// forgot-password.php  –  Password reset request + reset handler
require_once 'includes/config.php';

if (isLoggedIn()) { header('Location: '.BASE_URL.'/index.php'); exit; }

global $pdo;
$step    = isset($_GET['token']) ? 'reset' : 'request';
$token   = trim($_GET['token'] ?? '');
$message = '';
$msgType = 'info';

// ── Step 1: request reset ────────────────────────────────────
if ($step === 'request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $message = 'Please enter a valid email address.'; $msgType = 'danger';
  } else {
    $st = $pdo->prepare("SELECT id FROM users WHERE email=?"); $st->execute([$email]);
    if ($st->fetch()) {
      $tok = bin2hex(random_bytes(32));
      $exp = date('Y-m-d H:i:s', strtotime('+1 hour'));
      // Store token in session (in production: store in DB with expiry)
      $_SESSION['reset_token']   = $tok;
      $_SESSION['reset_email']   = $email;
      $_SESSION['reset_expires'] = $exp;

      $resetLink = BASE_URL.'/forgot-password.php?token='.$tok;
      // In production, send email: mail($email,'Reset Password',"Click: $resetLink");
      $message = "A reset link has been generated. In production this would be emailed.
                  <br><strong>Dev link:</strong> <a href='$resetLink' style='color:var(--accent)'>$resetLink</a>";
      $msgType = 'success';
    } else {
      // Don't reveal whether email exists
      $message = 'If that email is registered, a reset link will be sent.'; $msgType = 'success';
    }
  }
}

// ── Step 2: handle reset ─────────────────────────────────────
if ($step === 'reset' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $newPass = $_POST['password']  ?? '';
  $confirm = $_POST['confirm']   ?? '';

  $validToken   = ($token === ($_SESSION['reset_token'] ?? ''));
  $notExpired   = strtotime($_SESSION['reset_expires'] ?? '0') > time();
  $resetEmail   = $_SESSION['reset_email'] ?? '';

  if (!$validToken || !$notExpired) {
    $message = 'This reset link is invalid or has expired.'; $msgType = 'danger';
  } elseif (strlen($newPass) < 8) {
    $message = 'Password must be at least 8 characters.'; $msgType = 'danger';
  } elseif ($newPass !== $confirm) {
    $message = 'Passwords do not match.'; $msgType = 'danger';
  } else {
    $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost'=>12]);
    $pdo->prepare("UPDATE users SET password=? WHERE email=?")->execute([$hash, $resetEmail]);
    unset($_SESSION['reset_token'], $_SESSION['reset_email'], $_SESSION['reset_expires']);
    flash('success', 'Password reset successfully! Please sign in.');
    header('Location: '.BASE_URL.'/login.php'); exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= SITE_NAME ?> – Reset Password</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/main.css">
<style>
.auth-bg-canvas {
  position:fixed;inset:0;z-index:0;
  background:radial-gradient(ellipse at 50% 30%,rgba(229,9,20,.1) 0%,transparent 60%),var(--bg);
}
</style>
</head>
<body>
<div class="auth-bg-canvas"></div>
<div class="auth-page">
  <div class="auth-card">
    <div class="logo">CineVault</div>
    <h2><?= $step === 'reset' ? 'Set New Password' : 'Forgot Password' ?></h2>
    <p class="sub">
      <?= $step === 'reset' ? 'Enter your new password below' : "Enter your email and we'll send a reset link" ?>
    </p>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>"><?= $message ?></div>
    <?php endif; ?>

    <?php if ($step === 'request'): ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-envelope"></i>
          <input type="email" name="email" class="form-control"
                 placeholder="your@email.com" required autofocus>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px">
        <i class="fa fa-paper-plane"></i> Send Reset Link
      </button>
    </form>

    <?php else: ?>
    <form method="POST">
      <div class="form-group">
        <label>New Password</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-lock"></i>
          <input type="password" name="password" id="passInput" class="form-control"
                 placeholder="Min 8 characters" required minlength="8" autofocus>
          <button type="button" class="toggle-pass"
                  onclick="const i=document.getElementById('passInput');i.type=i.type==='password'?'text':'password'">
            <i class="fa fa-eye"></i>
          </button>
        </div>
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-lock"></i>
          <input type="password" name="confirm" class="form-control"
                 placeholder="Repeat password" required minlength="8">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px">
        <i class="fa fa-key"></i> Reset Password
      </button>
    </form>
    <?php endif; ?>

    <div class="auth-alt" style="margin-top:20px">
      <a href="login.php"><i class="fa fa-arrow-left"></i> Back to Sign In</a>
    </div>
  </div>
</div>
</body>
</html>
