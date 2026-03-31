<?php
// ============================================================
// includes/config.php  –  CineVault configuration
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cinevault');

define('BASE_URL',  'http://localhost/streamvault');
define('SITE_NAME', 'CineVault');

// Get your free API key at https://www.themoviedb.org/settings/api
define('TMDB_API_KEY', 'YOUR_TMDB_API_KEY_HERE');
define('TMDB_BASE',    'https://api.themoviedb.org/3');
define('TMDB_IMG',     'https://image.tmdb.org/t/p/');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// ── DB connection (PDO) ──────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('<div style="font-family:monospace;padding:20px;background:#1a1a1a;color:#e50914">
         <h2>Database Connection Failed</h2><p>'.$e->getMessage().'</p>
         <p>Please check your DB credentials in <code>includes/config.php</code></p></div>');
}

// ── Helper: currently logged-in user ────────────────────────
function currentUser(): ?array {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    $st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

function isLoggedIn(): bool  { return !empty($_SESSION['user_id']); }
function isAdmin(): bool     { return ($_SESSION['role'] ?? '') === 'admin'; }

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: '.BASE_URL.'/login.php?redirect='.urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) { header('Location: '.BASE_URL.'/index.php'); exit; }
}

// ── CSRF ────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verifyCsrf(string $token): bool { return hash_equals($_SESSION['csrf'] ?? '', $token); }

// ── Flash messages ───────────────────────────────────────────
function flash(string $key, string $msg = ''): string {
    if ($msg) { $_SESSION['flash'][$key] = $msg; return ''; }
    $m = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return htmlspecialchars($m);
}

// ── Slug generator ───────────────────────────────────────────
function makeSlug(string $text): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
}

// ── TMDB fetch helper ────────────────────────────────────────
function tmdbGet(string $endpoint, array $params = []): ?array {
    $params['api_key'] = TMDB_API_KEY;
    $url = TMDB_BASE.$endpoint.'?'.http_build_query($params);
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res ? json_decode($res, true) : null;
}
