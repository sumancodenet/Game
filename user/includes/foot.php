  </main>

  <nav class="bottom-nav" aria-label="Primary navigation">
    <a class="nav-item" data-nav-key="home" href="/Game/user/home.php">
      <span class="nav-icon-wrap"><?= icon('home', 'icon', 19) ?></span>
      <span class="nav-label">Home</span>
    </a>
    <a class="nav-item" data-nav-key="leaderboard" href="/Game/user/leaderboard.php">
      <span class="nav-icon-wrap"><?= icon('trophy', 'icon', 19) ?></span>
      <span class="nav-label">Ranks</span>
    </a>
    <a class="nav-item nav-play" data-nav-key="game" href="/Game/user/livegames.php">
      <span class="nav-play-circle"><?= icon('gamepad', 'icon', 23) ?></span>
      <span class="nav-play-label">Play</span>
    </a>
    <a class="nav-item" data-nav-key="wallet" href="/Game/user/wallet.php">
      <span class="nav-icon-wrap"><?= icon('wallet', 'icon', 19) ?></span>
      <span class="nav-label">Wallet</span>
    </a>
    <a class="nav-item" data-nav-key="chat" href="/Game/user/chat.php">
      <span class="nav-icon-wrap"><?= icon('chat', 'icon', 19) ?></span>
      <span class="nav-label">Chat</span>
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
