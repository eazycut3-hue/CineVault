-- ============================================================
-- CineVault Database Schema
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS cinevault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinevault;

-- ─────────────────────────────────────────
-- USERS
-- ─────────────────────────────────────────
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    avatar      VARCHAR(255) DEFAULT 'default.png',
    role        ENUM('admin','user') DEFAULT 'user',
    plan        ENUM('free','basic','premium') DEFAULT 'free',
    bio         TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- GENRES
-- ─────────────────────────────────────────
CREATE TABLE genres (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(60) NOT NULL UNIQUE,
    slug  VARCHAR(60) NOT NULL UNIQUE,
    icon  VARCHAR(10) DEFAULT '🎬'
);

INSERT INTO genres (name, slug, icon) VALUES
('Action',      'action',      '💥'),
('Comedy',      'comedy',      '😂'),
('Drama',       'drama',       '🎭'),
('Sci-Fi',      'sci-fi',      '🚀'),
('Horror',      'horror',      '👻'),
('Thriller',    'thriller',    '🔪'),
('Romance',     'romance',     '❤️'),
('Animation',   'animation',   '🎨'),
('Documentary', 'documentary', '📽️'),
('Fantasy',     'fantasy',     '🧙'),
('Crime',       'crime',       '🕵️'),
('Adventure',   'adventure',   '🗺️');

-- ─────────────────────────────────────────
-- MOVIES
-- ─────────────────────────────────────────
CREATE TABLE movies (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    tmdb_id       INT DEFAULT NULL,
    title         VARCHAR(255) NOT NULL,
    slug          VARCHAR(255) NOT NULL UNIQUE,
    description   TEXT,
    release_year  YEAR,
    duration      INT COMMENT 'minutes',
    rating        DECIMAL(3,1) DEFAULT 0.0,
    vote_count    INT DEFAULT 0,
    poster        VARCHAR(500),
    backdrop      VARCHAR(500),
    trailer_url   VARCHAR(500),
    video_url     VARCHAR(500),
    video_file    VARCHAR(500),
    type          ENUM('movie','tvshow') DEFAULT 'movie',
    status        ENUM('published','draft') DEFAULT 'published',
    is_featured   TINYINT(1) DEFAULT 0,
    is_trending   TINYINT(1) DEFAULT 0,
    views         INT DEFAULT 0,
    language      VARCHAR(10) DEFAULT 'en',
    country       VARCHAR(60),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─────────────────────────────────────────
-- TV SHOWS SEASONS / EPISODES
-- ─────────────────────────────────────────
CREATE TABLE seasons (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    movie_id  INT NOT NULL,
    number    INT NOT NULL,
    title     VARCHAR(255),
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

CREATE TABLE episodes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    season_id   INT NOT NULL,
    number      INT NOT NULL,
    title       VARCHAR(255),
    description TEXT,
    duration    INT,
    video_url   VARCHAR(500),
    video_file  VARCHAR(500),
    thumbnail   VARCHAR(500),
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- MOVIE ↔ GENRE (pivot)
-- ─────────────────────────────────────────
CREATE TABLE movie_genres (
    movie_id  INT NOT NULL,
    genre_id  INT NOT NULL,
    PRIMARY KEY (movie_id, genre_id),
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- WATCHLIST
-- ─────────────────────────────────────────
CREATE TABLE watchlist (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    movie_id   INT NOT NULL,
    added_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_watchlist (user_id, movie_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- WATCH HISTORY
-- ─────────────────────────────────────────
CREATE TABLE watch_history (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    movie_id     INT NOT NULL,
    progress     INT DEFAULT 0 COMMENT 'seconds watched',
    watched_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_history (user_id, movie_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- RATINGS
-- ─────────────────────────────────────────
CREATE TABLE ratings (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    movie_id   INT NOT NULL,
    score      TINYINT NOT NULL CHECK (score BETWEEN 1 AND 10),
    rated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rating (user_id, movie_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- COMMENTS / REVIEWS
-- ─────────────────────────────────────────
CREATE TABLE comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    movie_id    INT NOT NULL,
    body        TEXT NOT NULL,
    likes       INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- ─────────────────────────────────────────
-- SITE SETTINGS
-- ─────────────────────────────────────────
CREATE TABLE settings (
    `key`    VARCHAR(100) PRIMARY KEY,
    `value`  TEXT
);

INSERT INTO settings VALUES
('site_name',       'CineVault'),
('tmdb_api_key',    'YOUR_TMDB_API_KEY_HERE'),
('per_page',        '24'),
('allow_register',  '1'),
('maintenance',     '0');

-- ─────────────────────────────────────────
-- DEFAULT ADMIN USER  (password: Admin@123)
-- ─────────────────────────────────────────
INSERT INTO users (username, email, password, role, plan) VALUES
('admin', 'admin@cinevault.com',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Admin@123
 'admin', 'premium');

-- ─────────────────────────────────────────
-- SAMPLE MOVIES (will also be fetched via TMDB)
-- ─────────────────────────────────────────
INSERT INTO movies (tmdb_id, title, slug, description, release_year, duration, rating, vote_count,
    poster, backdrop, trailer_url, type, is_featured, is_trending, views) VALUES
(299536, 'Avengers: Infinity War', 'avengers-infinity-war',
 'The Avengers and their allies must be willing to sacrifice all in an attempt to defeat the powerful Thanos.',
 2018, 149, 8.3, 22000,
 'https://image.tmdb.org/t/p/w500/7WsyChQLEftFiDOVTGkv3hFpyyt.jpg',
 'https://image.tmdb.org/t/p/original/mDfJG3LC3Dqb67AZ52x3Z0jU0uB.jpg',
 'https://www.youtube.com/embed/6ZfuNTqbHE8',
 'movie', 1, 1, 154230),

(550988, 'Free Guy', 'free-guy',
 'A bank teller discovers he is actually a background player in an open-world video game.',
 2021, 115, 7.8, 11000,
 'https://image.tmdb.org/t/p/w500/xmbU4JTUm5DqktkHKzECrDvXCM0.jpg',
 'https://image.tmdb.org/t/p/original/8Y43POKjjkvZM9gTJkMhCO5KicL.jpg',
 'https://www.youtube.com/embed/X2m-08cOAbc',
 'movie', 0, 1, 89100),

(566525, 'Shang-Chi', 'shang-chi-and-the-legend-of-the-ten-rings',
 'Shang-Chi must confront the past he thought he left behind when he is drawn into the web of the mysterious Ten Rings organization.',
 2021, 132, 7.9, 9000,
 'https://image.tmdb.org/t/p/w500/1BIoJGKbXjdFDAqUEiA2VHqkK1Z.jpg',
 'https://image.tmdb.org/t/p/original/lMAxKMx3HjqHoMhTeHWCHOXHRkm.jpg',
 'https://www.youtube.com/embed/8YjFbMbfXaQ',
 'movie', 1, 0, 102000),

(76600, 'Avatar: The Way of Water', 'avatar-the-way-of-water',
 'Jake Sully lives with his newfound family formed on the extrasolar moon Pandora.',
 2022, 192, 7.7, 8000,
 'https://image.tmdb.org/t/p/w500/t6HIqrRAclMCA60NsSmeqe9RmNV.jpg',
 'https://image.tmdb.org/t/p/original/s16H6tpK2utvwpaA2QKu4i6nCBn.jpg',
 'https://www.youtube.com/embed/d9MyW72ELq0',
 'movie', 1, 1, 210000),

(315162, 'Puss in Boots: The Last Wish', 'puss-in-boots-the-last-wish',
 'Puss in Boots discovers that his passion for adventure has taken its toll.',
 2022, 102, 8.1, 7000,
 'https://image.tmdb.org/t/p/w500/kuf6dutpsT0vSVehic3EZIqkOBt.jpg',
 'https://image.tmdb.org/t/p/original/4Y1WNkd88JXmGfhtWR7dmDAo1T2.jpg',
 'https://www.youtube.com/embed/tKGYGDkdpaI',
 'movie', 0, 1, 88500);

-- Link genres to sample movies
INSERT INTO movie_genres (movie_id, genre_id) VALUES
(1,1),(1,4),(1,3),
(2,1),(2,2),(2,4),
(3,1),(3,10),(3,3),
(4,4),(4,10),(4,3),
(5,2),(5,10),(5,8);
