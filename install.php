<?php
/**
 * install.php — One-click database setup for LuckyX.
 * Upload the project to the server, then open:
 *   https://your-domain/Game/install.php
 * It runs sql/schema.sql + sql/upd.sql on the configured database.
 * IMPORTANT: delete this file after setup.
 */
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

// Re-running the installer after the platform already has accounts could
// overwrite live data. Allow it only for a signed-in admin (setup recovery).
$alreadyInstalled = false;
try {
    $alreadyInstalled = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
} catch (Throwable $e) {
    $alreadyInstalled = false;
}
$isAdmin = !empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin';
if ($alreadyInstalled && !$isAdmin) {
    echo '<!DOCTYPE html><html><body style="font-family:system-ui;background:#06080f;color:#f2f5ff;padding:32px;">'
        . '<h1>Already installed</h1><p>The database already contains accounts. '
        . 'Delete <code>install.php</code> from the server. '
        . 'A signed-in administrator can still re-run it if needed.</p></body></html>';
    exit;
}

function split_sql(string $sql): array
{
    // Remove line comments and block comments.
    $sql = preg_replace('/--[^\r\n]*/', '', $sql);
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
    $parts = array_filter(array_map('trim', explode(';', $sql)));
    return array_values($parts);
}

function run_sql(PDO $pdo, string $file): array
{
    $path = __DIR__ . '/sql/' . $file;
    if (!is_file($path)) {
        return [['skip', "Missing file: sql/$file"]];
    }
    $results = [];
    foreach (split_sql((string)file_get_contents($path)) as $stmt) {
        $head = strtoupper(substr($stmt, 0, 20));
        // The connection already selects the database; skip CREATE DATABASE / USE.
        if (strpos($head, 'CREATE DATABASE') === 0 || strpos($head, 'USE ') === 0) {
            $results[] = ['skip', 'Skipped: ' . substr($stmt, 0, 60) . '…'];
            continue;
        }
        try {
            $pdo->exec($stmt);
            $results[] = ['ok', substr(preg_replace('/\s+/', ' ', $stmt), 0, 90) . '…'];
        } catch (Throwable $e) {
            $results[] = ['error', substr(preg_replace('/\s+/', ' ', $stmt), 0, 90) . '… → ' . $e->getMessage()];
        }
    }
    return $results;
}

$ran = isset($_GET['run']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LuckyX · Database setup</title>
<style>
body{font-family:system-ui,sans-serif;background:#06080f;color:#f2f5ff;margin:0;padding:32px;}
.box{max-width:820px;margin:auto;background:#0d1220;border:1px solid rgba(148,163,184,.2);border-radius:20px;padding:26px;}
h1{margin:0 0 6px;font-size:22px;} p{color:#94a3b8;font-size:13px;}
a.btn{display:inline-block;margin:16px 0;padding:11px 18px;border-radius:12px;background:#8b5cf6;color:#fff;text-decoration:none;font-weight:700;}
ul{list-style:none;padding:0;font-family:monospace;font-size:12px;}
li{padding:7px 10px;border-radius:8px;margin:4px 0;background:rgba(148,163,184,.08);}
.ok{color:#22e58c;} .error{color:#ff4d6d;} .skip{color:#ffd166;}
code{background:rgba(148,163,184,.12);padding:2px 6px;border-radius:6px;}
</style>
</head>
<body>
<div class="box">
  <h1>LuckyX database setup</h1>
  <p>This will create all required tables in the configured database.</p>
  <?php if (!$ran): ?>
    <a class="btn" href="?run=1">Run database setup</a>
  <?php else: ?>
    <?php
    $all = array_merge(run_sql($pdo, 'schema.sql'), run_sql($pdo, 'upd.sql'));
    $errors = 0;
    foreach ($all as $r) {
        if ($r[0] === 'error') $errors++;
        echo '<li class="' . $r[0] . '">' . htmlspecialchars($r[1], ENT_QUOTES) . '</li>';
    }
    echo '<p>' . ($errors ? "$errors statement(s) failed (some may be harmless if columns already exist)." : 'All statements completed.') . '</p>';
    ?>
  <?php endif; ?>
  <p style="margin-top:20px;">⚠️ Delete <code>install.php</code> from the server after setup.</p>
</div>
</body>
</html>
