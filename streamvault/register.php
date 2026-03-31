<?php
// ============================================================
// register.php
// ============================================================
require_once 'includes/config.php';
if(isLoggedIn()) { header('Location: '.BASE_URL.'/index.php'); exit; }

$errors = [];

if($_SERVER['REQUEST_METHOD']==='POST') {
  if(!verifyCsrf($_POST['csrf']??'')) { $errors[] = 'Invalid CSRF token.'; }
  else {
    global $pdo;
    $username = trim($_POST['username']??'');
    $email    = trim($_POST['email']??'');
    $pass     = $_POST['password']??'';
    $confirm  = $_POST['confirm']??'';

    if(strlen($username)<3||strlen($username)>30) $errors[]='Username must be 3–30 characters.';
    if(!preg_match('/^[a-zA-Z0-9_]+$/',$username))  $errors[]='Username may only contain letters, numbers, underscores.';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))    $errors[]='Invalid email address.';
    if(strlen($pass)<8)                              $errors[]='Password must be at least 8 characters.';
    if($pass !== $confirm)                           $errors[]='Passwords do not match.';

    if(empty($errors)) {
      // Check duplicates
      $st = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=?");
      $st->execute([$email,$username]);
      if($st->fetch()) { $errors[]='Email or username already taken.'; }
      else {
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12]);
        $pdo->prepare("INSERT INTO users (username,email,password) VALUES(?,?,?)")
            ->execute([$username,$email,$hash]);
        $newId = (int)$pdo->lastInsertId();
        $_SESSION['user_id'] = $newId;
        $_SESSION['role']    = 'user';
        flash('success','Welcome to CineVault, '.$username.'!');
        header('Location: '.BASE_URL.'/index.php'); exit;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= SITE_NAME ?> – Register</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/main.css">
<style>
.auth-bg-canvas {
  position:fixed;inset:0;z-index:0;
  background:radial-gradient(ellipse at 80% 50%,rgba(229,9,20,.12) 0%,transparent 60%),
             radial-gradient(ellipse at 20% 20%,rgba(255,107,53,.08) 0%,transparent 50%),var(--bg);
}
.strength-bar { height:4px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden;transition:all .3s; }
.strength-fill { height:100%;border-radius:2px;transition:width .4s,background .4s; }
</style>
</head>
<body>

<div class="auth-bg-canvas"></div>

<div class="auth-page">
  <div class="auth-card" style="max-width:480px">
    <div class="logo">CineVault</div>
    <h2>Create Account</h2>
    <p class="sub">Join millions watching great content</p>

    <?php if(!empty($errors)): ?>
    <div class="alert alert-danger">
      <i class="fa fa-exclamation-circle"></i>
      <div><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    </div>
    <?php endif; ?>

    <form method="POST" id="regForm">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

      <div class="form-row">
        <div class="form-group">
          <label>Username</label>
          <div class="input-icon-wrap">
            <i class="ico fa fa-at"></i>
            <input type="text" name="username" class="form-control" placeholder="johndoe"
                   value="<?= htmlspecialchars($_POST['username']??'') ?>"
                   required minlength="3" maxlength="30" autocomplete="username">
          </div>
        </div>
        <div class="form-group">
          <label>Email</label>
          <div class="input-icon-wrap">
            <i class="ico fa fa-envelope"></i>
            <input type="email" name="email" class="form-control" placeholder="you@email.com"
                   value="<?= htmlspecialchars($_POST['email']??'') ?>"
                   required autocomplete="email">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-lock"></i>
          <input type="password" name="password" id="passInput" class="form-control"
                 placeholder="Min 8 characters" required minlength="8"
                 autocomplete="new-password" oninput="updateStrength(this.value)">
          <button type="button" class="toggle-pass" onclick="togglePass()">
            <i class="fa fa-eye" id="eyeIcon"></i>
          </button>
        </div>
        <div class="strength-bar"><div class="strength-fill" id="strengthFill" style="width:0"></div></div>
        <span style="font-size:.75rem;color:var(--text3)" id="strengthLabel"></span>
      </div>

      <div class="form-group">
        <label>Confirm Password</label>
        <div class="input-icon-wrap">
          <i class="ico fa fa-lock"></i>
          <input type="password" name="confirm" class="form-control"
                 placeholder="Repeat password" required autocomplete="new-password">
        </div>
      </div>

      <label style="display:flex;align-items:flex-start;gap:10px;font-size:.84rem;color:var(--text3);margin-bottom:20px;cursor:pointer;line-height:1.5">
        <input type="checkbox" required style="accent-color:var(--accent);margin-top:2px">
        I agree to the <a href="#" style="color:var(--accent)">Terms of Service</a> and
        <a href="#" style="color:var(--accent)">Privacy Policy</a>
      </label>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px">
        <i class="fa fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="auth-divider">or</div>

    <div class="auth-alt">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const i=document.getElementById('passInput'),e=document.getElementById('eyeIcon');
  if(i.type==='password'){i.type='text';e.className='fa fa-eye-slash';}
  else{i.type='password';e.className='fa fa-eye';}
}
function updateStrength(val) {
  const fill=document.getElementById('strengthFill'),lbl=document.getElementById('strengthLabel');
  let score=0;
  if(val.length>=8) score++;
  if(/[A-Z]/.test(val)) score++;
  if(/[0-9]/.test(val)) score++;
  if(/[^a-zA-Z0-9]/.test(val)) score++;
  const c=['','#ef4444','#f97316','#eab308','#22c55e'];
  const l=['','Weak','Fair','Good','Strong'];
  fill.style.width=(score*25)+'%';
  fill.style.background=c[score]||'';
  lbl.textContent=l[score]||'';
  lbl.style.color=c[score]||'';
}
</script>
</body>
</html>
