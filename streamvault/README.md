# 🎬 CineVault — Netflix-Style Streaming Platform

A full-featured, production-ready movie streaming website built with PHP, MySQL, and vanilla JavaScript.

---

## 🚀 Features

| Category | Details |
|---|---|
| **Frontend** | Cinematic dark UI, Bebas Neue + DM Sans fonts, smooth animations, responsive |
| **Home** | Auto-rotating hero banner, horizontal movie sliders, genre filters, category grid |
| **Movies / TV** | Grid layout, pagination, sort & filter by genre |
| **Detail Page** | Backdrop hero, tabs (overview / trailer / reviews), related movies |
| **Player** | HTML5 video with progress tracking, or iframe embed |
| **Search** | Live navbar search + full search page + TMDB fallback |
| **Auth** | Register, Login, CSRF protection, bcrypt passwords |
| **Profile** | Dashboard, watchlist, watch history with progress bars, settings |
| **Watchlist** | One-click add/remove, AJAX |
| **Ratings** | 1–10 star system, per-user, live average |
| **Comments** | Post, display, AJAX submit |
| **Dark/Light Mode** | Toggle with cookie persistence |
| **Admin Panel** | Dashboard stats, add/edit/delete movies, manage users & reviews, settings |
| **TMDB Integration** | One-click import by TMDB ID, live search fallback |
| **API Endpoints** | `/api/search.php`, `/api/watchlist.php`, `/api/rating.php`, `/api/comments.php`, `/api/tmdb-import.php` |

---

## 📁 Project Structure

```
streamvault/
├── index.php               ← Home page
├── movies.php              ← Browse movies
├── tvshows.php             ← Browse TV shows
├── movie-detail.php        ← Movie detail & player
├── watch.php               ← Full-screen video player
├── search.php              ← Search results page
├── login.php               ← Sign in
├── register.php            ← Create account
├── profile.php             ← User dashboard (watchlist, history, settings)
├── database.sql            ← Full database schema + sample data
│
├── includes/
│   ├── config.php          ← DB connection, session, helpers
│   ├── functions.php       ← All query functions
│   ├── header.php          ← Navbar + <head>
│   └── footer.php          ← Footer + JS include
│
├── assets/
│   ├── css/main.css        ← All styles (2200+ lines)
│   └── js/main.js          ← All interactions
│
├── api/
│   ├── auth.php            ← Logout / delete account
│   ├── search.php          ← Live search JSON
│   ├── watchlist.php       ← Toggle watchlist + save progress
│   ├── rating.php          ← Submit rating
│   ├── comments.php        ← Post comment
│   └── tmdb-import.php     ← Import from TMDB
│
├── admin/
│   ├── index.php           ← Admin dashboard + quick TMDB import
│   ├── sidebar.php         ← Admin nav sidebar
│   ├── movies.php          ← List / delete movies
│   ├── tvshows.php         ← List / delete TV shows
│   ├── add-movie.php       ← Add new content form
│   ├── edit-movie.php      ← Edit content form (same component)
│   ├── users.php           ← User management
│   ├── comments.php        ← Review moderation
│   ├── genres.php          ← Genre management
│   └── settings.php        ← Site settings (TMDB key, etc.)
│
└── uploads/
    ├── posters/            ← Uploaded poster images
    ├── videos/             ← Uploaded video files
    ├── thumbnails/         ← Episode thumbnails
    └── avatars/            ← User profile photos
```

---

## 🛠️ Installation (XAMPP)

### Step 1 — Place files
```
Copy the entire `streamvault/` folder to:
C:\xampp\htdocs\streamvault\
```

### Step 2 — Create the database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Click **New** → create database named `cinevault`
3. Select the `cinevault` database
4. Click **Import** → choose `streamvault/database.sql` → click **Go**

### Step 3 — Configure
Open `includes/config.php` and set:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // your MySQL username
define('DB_PASS', '');          // your MySQL password (blank for XAMPP default)
define('DB_NAME', 'cinevault');
define('BASE_URL', 'http://localhost/streamvault');

// Get your free API key at: https://www.themoviedb.org/settings/api
define('TMDB_API_KEY', 'YOUR_TMDB_API_KEY_HERE');
```

### Step 4 — Start XAMPP
- Start **Apache** and **MySQL** in the XAMPP Control Panel

### Step 5 — Open the site
```
http://localhost/streamvault/
```

---

## 🔐 Default Admin Account

| Field    | Value             |
|----------|-------------------|
| Email    | admin@cinevault.com |
| Password | `Admin@123`       |
| Role     | admin             |

> **Important:** Change this password immediately after first login via Profile → Settings.

---

## 🎬 Adding Movies

### Method A — TMDB Import (Recommended)
1. Log in as admin → go to **Admin Panel** → **Dashboard**
2. Find a TMDB ID at [themoviedb.org](https://www.themoviedb.org)
   - Example: Avengers: Infinity War → ID `299536`
3. Enter the ID in "Quick TMDB Import" → click **Import**
4. All metadata (title, description, poster, backdrop, trailer) is auto-filled!

### Method B — Manual Add
1. Admin Panel → **Add Content**
2. Fill in the form manually
3. Add trailer (YouTube embed URL) and video URL or upload a video file

### Method C — Direct Database
Import `database.sql` which already includes 5 sample movies.

---

## 🌐 TMDB API Key

1. Create a free account at [themoviedb.org](https://www.themoviedb.org)
2. Go to Settings → API → Request an API key (v3 auth)
3. Copy the key and paste it in `includes/config.php` and in **Admin → Settings**

---

## 🎥 Video Streaming

CineVault supports multiple video source types:

| Source | How to use |
|--------|-----------|
| **YouTube** | Paste YouTube watch URL or embed URL in "Trailer URL" or "Video URL" |
| **Direct URL** | Any `.mp4` URL from a CDN or server |
| **Upload** | Upload MP4 file directly via the admin panel |
| **Other embeds** | VK, Dailymotion, etc. — paste the embed URL |

> For large video files, we recommend a CDN or cloud storage (Bunny CDN, Cloudflare R2, AWS S3).

---

## 📱 Responsive Breakpoints

| Breakpoint | Layout |
|-----------|--------|
| Mobile < 480px | Single column, compact hero |
| Tablet 480–768px | 2-column grid, hamburger nav |
| Desktop 768–1200px | Full layout, all features |
| Large > 1200px | Max-width constrained |

---

## 🔧 Customisation Tips

- **Colors** — Edit CSS variables in `assets/css/main.css` `:root {}` block
- **Logo** — Change "CineVault" text in `includes/header.php` and `includes/footer.php`
- **Genres** — Add/edit in Admin → Genres, or directly in `database.sql`
- **Home sections** — Edit `index.php` to reorder or add/remove movie rows
- **Per page** — Change in Admin → Settings or edit `$perPage` in `movies.php`
- **Dark/Light mode** — Default is dark; users can toggle via the 🌙 button

---

## 🔒 Security Features

- CSRF tokens on all forms
- Password hashing with bcrypt (cost 12)
- PDO prepared statements (SQL injection prevention)
- Role-based access control (admin / user)
- Input validation and sanitization
- Session-based authentication

---

## 📄 License

Built for educational / personal use. Movie data and posters from TMDB API.
TMDB attribution required per their [API Terms of Use](https://www.themoviedb.org/documentation/api/terms-of-use).
