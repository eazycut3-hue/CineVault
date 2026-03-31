<?php
// ============================================================
// includes/functions.php  –  Reusable query helpers
// ============================================================
require_once __DIR__.'/config.php';

// ── Movies ──────────────────────────────────────────────────

function getMovies(array $opts = []): array {
    global $pdo;
    $type      = $opts['type']      ?? 'movie';
    $limit     = (int)($opts['limit']     ?? 20);
    $offset    = (int)($opts['offset']    ?? 0);
    $genre     = $opts['genre']     ?? null;
    $featured  = $opts['featured']  ?? null;
    $trending  = $opts['trending']  ?? null;
    $search    = $opts['search']    ?? null;
    $orderBy   = $opts['order']     ?? 'views DESC';

    $sql    = "SELECT m.* FROM movies m";
    $where  = ["m.status='published'", "m.type=?"];
    $params = [$type];

    if ($genre) {
        $sql   .= " JOIN movie_genres mg ON mg.movie_id=m.id
                    JOIN genres g ON g.id=mg.genre_id";
        $where[] = "g.slug=?";
        $params[] = $genre;
    }
    if ($featured !== null) { $where[] = "m.is_featured=?"; $params[] = (int)$featured; }
    if ($trending !== null) { $where[] = "m.is_trending=?"; $params[] = (int)$trending; }
    if ($search) {
        $where[] = "m.title LIKE ?";
        $params[] = "%$search%";
    }

    $sql .= " WHERE ".implode(' AND ',$where)." ORDER BY m.$orderBy LIMIT $limit OFFSET $offset";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function getMovie(int|string $idOrSlug): ?array {
    global $pdo;
    $field = is_int($idOrSlug) ? 'id' : 'slug';
    $st = $pdo->prepare("SELECT * FROM movies WHERE $field = ? LIMIT 1");
    $st->execute([$idOrSlug]);
    $movie = $st->fetch();
    if (!$movie) return null;

    // Genres
    $st2 = $pdo->prepare("SELECT g.* FROM genres g
                           JOIN movie_genres mg ON mg.genre_id=g.id
                           WHERE mg.movie_id=?");
    $st2->execute([$movie['id']]);
    $movie['genres'] = $st2->fetchAll();
    return $movie;
}

function getGenres(): array {
    global $pdo;
    return $pdo->query("SELECT * FROM genres ORDER BY name")->fetchAll();
}

function countMovies(string $type='movie'): int {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE type='$type' AND status='published'")->fetchColumn();
}

// ── Watchlist ────────────────────────────────────────────────

function inWatchlist(int $userId, int $movieId): bool {
    global $pdo;
    $st = $pdo->prepare("SELECT 1 FROM watchlist WHERE user_id=? AND movie_id=?");
    $st->execute([$userId,$movieId]);
    return (bool)$st->fetchColumn();
}

function getWatchlist(int $userId): array {
    global $pdo;
    $st = $pdo->prepare("SELECT m.* FROM movies m
                          JOIN watchlist w ON w.movie_id=m.id
                          WHERE w.user_id=? ORDER BY w.added_at DESC");
    $st->execute([$userId]);
    return $st->fetchAll();
}

function toggleWatchlist(int $userId, int $movieId): string {
    global $pdo;
    if (inWatchlist($userId, $movieId)) {
        $pdo->prepare("DELETE FROM watchlist WHERE user_id=? AND movie_id=?")->execute([$userId,$movieId]);
        return 'removed';
    }
    $pdo->prepare("INSERT INTO watchlist (user_id,movie_id) VALUES(?,?)")->execute([$userId,$movieId]);
    return 'added';
}

// ── Ratings ──────────────────────────────────────────────────

function getUserRating(int $userId, int $movieId): int {
    global $pdo;
    $st = $pdo->prepare("SELECT score FROM ratings WHERE user_id=? AND movie_id=?");
    $st->execute([$userId,$movieId]);
    return (int)$st->fetchColumn();
}

function rateMovie(int $userId, int $movieId, int $score): void {
    global $pdo;
    $pdo->prepare("INSERT INTO ratings (user_id,movie_id,score) VALUES(?,?,?)
                   ON DUPLICATE KEY UPDATE score=VALUES(score)")->execute([$userId,$movieId,$score]);
    // Recalculate avg
    $pdo->prepare("UPDATE movies m SET
        rating=(SELECT AVG(score) FROM ratings WHERE movie_id=m.id),
        vote_count=(SELECT COUNT(*) FROM ratings WHERE movie_id=m.id)
        WHERE m.id=?")->execute([$movieId]);
}

// ── Comments ─────────────────────────────────────────────────

function getComments(int $movieId): array {
    global $pdo;
    $st = $pdo->prepare("SELECT c.*,u.username,u.avatar FROM comments c
                          JOIN users u ON u.id=c.user_id
                          WHERE c.movie_id=? ORDER BY c.created_at DESC");
    $st->execute([$movieId]);
    return $st->fetchAll();
}

// ── Watch history ────────────────────────────────────────────

function updateHistory(int $userId, int $movieId, int $progress): void {
    global $pdo;
    $pdo->prepare("INSERT INTO watch_history (user_id,movie_id,progress)
                   VALUES(?,?,?) ON DUPLICATE KEY UPDATE progress=VALUES(progress), watched_at=NOW()")
        ->execute([$userId,$movieId,$progress]);
}

function getHistory(int $userId, int $limit=10): array {
    global $pdo;
    $st = $pdo->prepare("SELECT m.*,wh.progress FROM movies m
                          JOIN watch_history wh ON wh.movie_id=m.id
                          WHERE wh.user_id=? ORDER BY wh.watched_at DESC LIMIT ?");
    $st->execute([$userId,$limit]);
    return $st->fetchAll();
}

// ── Utilities ────────────────────────────────────────────────

function posterUrl(string $path, string $size='w500'): string {
    if (str_starts_with($path,'http')) return $path;
    if (str_starts_with($path,'/')) return TMDB_IMG.$size.$path;
    return BASE_URL.'/uploads/posters/'.$path;
}

function durationFmt(int $mins): string {
    return ($mins >= 60) ? floor($mins/60).'h '.($mins%60).'m' : $mins.'m';
}

function truncate(string $text, int $len=150): string {
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len).'…' : $text;
}

function starRating(float $r): string {
    $stars = round($r / 2);
    $html  = '';
    for ($i=1; $i<=5; $i++)
        $html .= '<span class="star '.($i<=$stars?'filled':'').'">'
                 .($i<=$stars?'★':'☆').'</span>';
    return $html;
}

// ── Admin stats ──────────────────────────────────────────────
function adminStats(): array {
    global $pdo;
    return [
        'movies'   => (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE type='movie'")->fetchColumn(),
        'shows'    => (int)$pdo->query("SELECT COUNT(*) FROM movies WHERE type='tvshow'")->fetchColumn(),
        'users'    => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'comments' => (int)$pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn(),
        'views'    => (int)$pdo->query("SELECT SUM(views) FROM movies")->fetchColumn(),
    ];
}
