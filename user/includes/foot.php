  </main>

  <nav class="bottom-nav" aria-label="Primary navigation">
    <a class="nav-item" data-nav-key="home" href="/Game/user/home.php">
      <span class="nav-icon-wrap"><?= icon('home', 'icon', 19) ?></span>
      <span class="nav-label">Lobby</span>
    </a>
    <a class="nav-item" data-nav-key="leaderboard" href="/Game/user/leaderboard.php">
      <span class="nav-icon-wrap"><?= icon('trophy', 'icon', 19) ?></span>
      <span class="nav-label">Ranks</span>
    </a>
    <a class="nav-item nav-play" data-nav-key="game" href="/Game/user/livegames.php">
      <span class="nav-play-circle"><?= icon('dice', 'icon', 23) ?></span>
      <span class="nav-play-label">Play</span>
    </a>
    <a class="nav-item" data-nav-key="wallet" href="/Game/user/wallet.php">
      <span class="nav-icon-wrap"><?= icon('chip', 'icon', 19) ?></span>
      <span class="nav-label">Cashier</span>
    </a>
    <a class="nav-item" data-nav-key="download" href="/Game/user/download.php">
      <span class="nav-icon-wrap"><?= icon('download', 'icon', 19) ?></span>
      <span class="nav-label">App</span>
    </a>
  </nav>
</div>

<div id="toast-root"></div>
<?php
if (!empty($pageScript)) {
    foreach ((array)$pageScript as $script) {
        echo '<script src="' . e($script) . '"></script>' . "\n";
    }
}
?>
</body>
</html>
