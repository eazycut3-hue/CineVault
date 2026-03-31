<?php // includes/footer.php ?>
<footer class="footer">
  <div class="footer-grid">
    <div class="footer-brand">
      <div class="logo">CineVault</div>
      <p>Your premium destination for movies & TV shows. Stream unlimited content anytime, anywhere.</p>
      <div class="footer-socials" style="margin-top:16px">
        <a href="#" class="social-btn"><i class="fab fa-twitter"></i></a>
        <a href="#" class="social-btn"><i class="fab fa-facebook-f"></i></a>
        <a href="#" class="social-btn"><i class="fab fa-instagram"></i></a>
        <a href="#" class="social-btn"><i class="fab fa-youtube"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4>Browse</h4>
      <ul>
        <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li><a href="<?= BASE_URL ?>/movies.php">Movies</a></li>
        <li><a href="<?= BASE_URL ?>/tvshows.php">TV Shows</a></li>
        <li><a href="<?= BASE_URL ?>/movies.php?genre=action">Action</a></li>
        <li><a href="<?= BASE_URL ?>/movies.php?genre=comedy">Comedy</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Account</h4>
      <ul>
        <li><a href="<?= BASE_URL ?>/login.php">Sign In</a></li>
        <li><a href="<?= BASE_URL ?>/register.php">Register</a></li>
        <li><a href="<?= BASE_URL ?>/profile.php">Profile</a></li>
        <li><a href="<?= BASE_URL ?>/profile.php?tab=watchlist">Watchlist</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Help</h4>
      <ul>
        <li><a href="#">FAQ</a></li>
        <li><a href="#">Privacy Policy</a></li>
        <li><a href="#">Terms of Service</a></li>
        <li><a href="#">Contact Us</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</span>
    <span>Powered by TMDB API &nbsp;·&nbsp; Made with ❤️</span>
  </div>
</footer>

<!-- ── MAIN JS ─────────────────────────────────────────────── -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if(isset($extraJs)) echo $extraJs; ?>
</body>
</html>
