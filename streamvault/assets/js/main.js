/* ============================================================
   CineVault – main.js
   ============================================================ */

// ── Navbar scroll effect ─────────────────────────────────────
const nav = document.getElementById('mainNav');
const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 40);
window.addEventListener('scroll', onScroll, { passive: true });
onScroll();

// ── Hamburger / Mobile menu ──────────────────────────────────
const hamburger   = document.getElementById('hamburger');
const mobileMenu  = document.getElementById('mobileMenu');
hamburger?.addEventListener('click', () => {
  const open = mobileMenu.style.display === 'flex';
  mobileMenu.style.display = open ? 'none' : 'flex';
  hamburger.setAttribute('aria-expanded', !open);
});

// ── Theme toggle ─────────────────────────────────────────────
const themeBtn = document.getElementById('themeToggle');
themeBtn?.addEventListener('click', () => {
  document.body.classList.toggle('light-mode');
  const isLight = document.body.classList.contains('light-mode');
  document.cookie = `theme=${isLight?'light':'dark'};path=/;max-age=31536000`;
  themeBtn.innerHTML = isLight ? '<i class="fa fa-sun"></i>' : '<i class="fa fa-moon"></i>';
});
// Set initial icon
if(document.body.classList.contains('light-mode'))
  themeBtn && (themeBtn.innerHTML = '<i class="fa fa-sun"></i>');

// ── Genre dropdown (hover) ────────────────────────────────────
const genreWrap = document.querySelector('.genre-nav-wrap');
const genreDD   = document.getElementById('genreDropdown');
if(genreWrap && genreDD) {
  genreWrap.addEventListener('mouseenter', () => genreDD.style.display='block');
  genreWrap.addEventListener('mouseleave', () => genreDD.style.display='none');
}

// ── Live Search ───────────────────────────────────────────────
const searchToggle   = document.getElementById('searchToggle');
const navSearch      = document.getElementById('navSearch');
const searchDropdown = document.getElementById('searchDropdown');

searchToggle?.addEventListener('click', () => {
  navSearch.classList.toggle('open');
  if(navSearch.classList.contains('open')) navSearch.focus();
});

let searchTimer;
navSearch?.addEventListener('input', () => {
  clearTimeout(searchTimer);
  const q = navSearch.value.trim();
  if(!q) { searchDropdown.classList.remove('visible'); return; }
  searchTimer = setTimeout(async () => {
    try {
      const res  = await fetch(`${BASE_URL}/api/search.php?q=${encodeURIComponent(q)}`);
      const data = await res.json();
      if(!data.length) {
        searchDropdown.innerHTML = '<p style="padding:14px;color:var(--text3);font-size:.85rem">No results found</p>';
      } else {
        searchDropdown.innerHTML = data.slice(0,6).map(m => `
          <a href="${BASE_URL}/movie-detail.php?slug=${m.slug}" class="search-result-item">
            <img src="${m.poster||'https://via.placeholder.com/40x58/0f0f1a/e50914?text=?'}" alt="${escHtml(m.title)}">
            <div class="search-result-info">
              <h5>${escHtml(m.title)}</h5>
              <span>${m.release_year||''} · ${m.type==='tvshow'?'TV Show':'Movie'}</span>
            </div>
          </a>`).join('');
      }
      searchDropdown.classList.add('visible');
    } catch(e) { console.error(e); }
  }, 300);
});

document.addEventListener('click', e => {
  if(!e.target.closest('.nav-search-wrap')) {
    searchDropdown.classList.remove('visible');
    navSearch.classList.remove('open');
  }
});

// ── Toast notifications ───────────────────────────────────────
function showToast(msg, type='info') {
  const wrap = document.getElementById('toastContainer');
  const t = document.createElement('div');
  const icons = { success:'✅', error:'❌', info:'ℹ️' };
  t.className = `toast ${type}`;
  t.innerHTML = `<span>${icons[type]||'💬'}</span><span>${escHtml(msg)}</span>`;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 3200);
}

// ── Watchlist toggle ─────────────────────────────────────────
document.addEventListener('click', async e => {
  const btn = e.target.closest('[data-wl]');
  if(!btn) return;
  const movieId = btn.dataset.wl;
  try {
    const res  = await fetch(`${BASE_URL}/api/watchlist.php`, {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ movie_id: movieId })
    });
    const data = await res.json();
    if(data.status === 'added') {
      btn.classList.add('in-list');
      btn.innerHTML = '<i class="fa fa-bookmark"></i>';
      showToast('Added to Watchlist','success');
    } else if(data.status === 'removed') {
      btn.classList.remove('in-list');
      btn.innerHTML = '<i class="fa fa-bookmark fa-regular" style="font-weight:300"></i>';
      showToast('Removed from Watchlist','info');
    } else if(data.status === 'login') {
      window.location.href = `${BASE_URL}/login.php`;
    }
  } catch(err) { showToast('Something went wrong','error'); }
});

// ── Hero slider ───────────────────────────────────────────────
function initHeroSlider() {
  const slides = document.querySelectorAll('.hero-slide');
  const dots   = document.querySelectorAll('.hero-dot');
  if(!slides.length) return;
  let cur = 0, timer;

  function go(i) {
    slides[cur].classList.remove('active');
    dots[cur]?.classList.remove('active');
    cur = (i + slides.length) % slides.length;
    slides[cur].classList.add('active');
    dots[cur]?.classList.add('active');
  }

  function autoplay() { timer = setInterval(() => go(cur+1), 7000); }

  dots.forEach((d,i) => d.addEventListener('click', () => { clearInterval(timer); go(i); autoplay(); }));
  slides[0].classList.add('active');
  dots[0]?.classList.add('active');
  autoplay();
}
initHeroSlider();

// ── Horizontal row drag scroll ───────────────────────────────
document.querySelectorAll('.movie-row').forEach(row => {
  let isDown=false, startX, scrollLeft;
  row.addEventListener('mousedown', e => {
    isDown=true; row.classList.add('dragging');
    startX=e.pageX-row.offsetLeft; scrollLeft=row.scrollLeft;
  });
  row.addEventListener('mouseleave', () => { isDown=false; row.classList.remove('dragging'); });
  row.addEventListener('mouseup',    () => { isDown=false; row.classList.remove('dragging'); });
  row.addEventListener('mousemove',  e => {
    if(!isDown) return; e.preventDefault();
    const x = e.pageX - row.offsetLeft;
    row.scrollLeft = scrollLeft - (x - startX) * 1.5;
  });
});

// ── Rating stars ─────────────────────────────────────────────
const ratingForm = document.getElementById('ratingForm');
ratingForm?.addEventListener('submit', async e => {
  e.preventDefault();
  const fd    = new FormData(ratingForm);
  const score = fd.get('score');
  if(!score) return showToast('Pick a star rating first','error');
  try {
    const res  = await fetch(`${BASE_URL}/api/rating.php`, { method:'POST', body:fd });
    const data = await res.json();
    if(data.success) showToast('Rating saved! ⭐','success');
    else showToast(data.message||'Could not save rating','error');
  } catch(err) { showToast('Error saving rating','error'); }
});

// ── Comment submission ───────────────────────────────────────
const commentForm = document.getElementById('commentForm');
commentForm?.addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(commentForm);
  try {
    const res  = await fetch(`${BASE_URL}/api/comments.php`, { method:'POST', body:fd });
    const data = await res.json();
    if(data.success) {
      showToast('Comment posted!','success');
      // Prepend comment
      const list = document.getElementById('commentList');
      if(list) {
        const div = document.createElement('div');
        div.className = 'comment-card';
        div.innerHTML = `
          <img class="comment-avatar" src="${data.avatar}" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(data.username)}&background=e50914&color=fff'" alt="">
          <div class="comment-body">
            <h5>${escHtml(data.username)} <span>Just now</span></h5>
            <p>${escHtml(fd.get('body'))}</p>
          </div>`;
        list.prepend(div);
        commentForm.reset();
      }
    } else showToast(data.message||'Error','error');
  } catch(err) { showToast('Error posting comment','error'); }
});

// ── Image preview (admin forms) ──────────────────────────────
document.querySelectorAll('[data-preview]').forEach(input => {
  input.addEventListener('change', e => {
    const file = e.target.files[0];
    if(!file) return;
    const preview = document.getElementById(input.dataset.preview);
    if(!preview) return;
    const reader = new FileReader();
    reader.onload = ev => {
      preview.src = ev.target.result;
      preview.classList.add('show');
    };
    reader.readAsDataURL(file);
  });
});

// ── Helper: escape HTML ───────────────────────────────────────
function escHtml(str) {
  if(!str) return '';
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Lazy‑load images ─────────────────────────────────────────
if('IntersectionObserver' in window) {
  const io = new IntersectionObserver((entries, obs) => {
    entries.forEach(e => {
      if(e.isIntersecting) {
        const img = e.target;
        if(img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
        obs.unobserve(img);
      }
    });
  }, { rootMargin:'200px' });
  document.querySelectorAll('img[data-src]').forEach(img => io.observe(img));
}
