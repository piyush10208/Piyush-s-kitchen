<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/security.php';

if (($_GET['logout'] ?? '') === '1') {
    admin_logout($config);
    header('Location: admin.php');
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
    $pwd = (string)$_POST['password'];
    if (!admin_login($config, $pwd)) {
        $error = 'Wrong password.';
    } else {
        header('Location: admin.php');
        exit;
    }
}

$isAdmin = is_admin($config);
$pdo = null;
$rows = [];

if ($isAdmin) {
    $pdo = db($config);
    $kind = (string)($_GET['kind'] ?? 'all');
    $allowed = ['all', 'contact', 'reservation', 'newsletter'];
    if (!in_array($kind, $allowed, true)) $kind = 'all';

    if ($kind === 'all') {
        $stmt = $pdo->query('SELECT * FROM submissions ORDER BY id DESC LIMIT 500');
        $rows = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare('SELECT * FROM submissions WHERE kind = :k ORDER BY id DESC LIMIT 500');
        $stmt->execute([':k' => $kind]);
        $rows = $stmt->fetchAll();
    }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dingo Pro — Admin</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    .table{ width:100%; border-collapse: collapse; overflow:hidden; border-radius: 16px; }
    .table th,.table td{ padding: 10px 10px; border-bottom: 1px solid rgba(255,255,255,.12); text-align:left; vertical-align:top; font-size: 13px; }
    .table th{ color: rgba(255,255,255,.72); font-weight:700; background: rgba(255,255,255,.04); }
    .mono{ font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; font-size: 12px; color: rgba(255,255,255,.72); }
    .badge{ display:inline-flex; padding: 5px 9px; border-radius: 999px; border: 1px solid rgba(255,255,255,.14); background: rgba(0,0,0,.2); font-size: 12px; color: rgba(255,255,255,.72); }
  </style>
</head>
<body>
  <div class="topbar">
    <div class="container">
      <div class="nav">
        <a class="brand" href="/pro/">
          <div class="logo" aria-hidden="true"></div>
          <div>
            <strong>Dingo Pro</strong>
            <span>Admin</span>
          </div>
        </a>
        <div style="display:flex; gap:10px; align-items:center;">
          <a class="btn" href="index.php">Back to site</a>
          <?php if ($isAdmin): ?>
            <a class="btn ghost" href="admin.php?logout=1">Logout</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <main class="section">
    <div class="container">
      <?php if (!$isAdmin): ?>
        <div class="cards">
          <div class="card full">
            <h3>Login</h3>
            <p>Enter the admin password from `pro/config.php`.</p>
            <form class="form" method="post">
              <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
              </div>
              <button class="btn primary" type="submit">Login</button>
              <?php if ($error !== ''): ?>
                <div class="toast err" style="display:block;"><?= h($error) ?></div>
              <?php endif; ?>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="sectionHeader">
          <div>
            <h2>Saved entries</h2>
            <p>Latest 500 submissions. Stored in <span class="mono">pro/data/site.sqlite</span>.</p>
          </div>
          <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <?php
              $k = (string)($_GET['kind'] ?? 'all');
              $links = [
                'all' => 'All',
                'reservation' => 'Reservations',
                'contact' => 'Contacts',
                'newsletter' => 'Newsletter',
              ];
              foreach ($links as $key => $label):
                $active = ($k === $key) ? 'primary' : '';
            ?>
              <a class="btn <?= $active ?>" href="admin.php?kind=<?= h($key) ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card full" style="padding:0; overflow:hidden;">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Kind</th>
                <th>When</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="mono"><?= (int)$r['id'] ?></td>
                  <td><span class="badge"><?= h((string)$r['kind']) ?></span></td>
                  <td class="mono"><?= h((string)$r['created_at']) ?></td>
                  <td><?= h((string)($r['name'] ?? '')) ?></td>
                  <td><?= h((string)($r['email'] ?? '')) ?></td>
                  <td><?= h((string)($r['phone'] ?? '')) ?></td>
                  <td style="max-width:520px;">
                    <?php if (($r['kind'] ?? '') === 'reservation'): ?>
                      <div class="mono">Guests: <?= h((string)($r['guests'] ?? '')) ?> • Date: <?= h((string)($r['date'] ?? '')) ?> • Time: <?= h((string)($r['time'] ?? '')) ?></div>
                      <div style="margin-top:6px; color: rgba(255,255,255,.78);"><?= nl2br(h((string)($r['message'] ?? ''))) ?></div>
                    <?php elseif (($r['kind'] ?? '') === 'contact'): ?>
                      <div class="mono">Subject: <?= h((string)($r['subject'] ?? '')) ?></div>
                      <div style="margin-top:6px; color: rgba(255,255,255,.78);"><?= nl2br(h((string)($r['message'] ?? ''))) ?></div>
                    <?php else: ?>
                      <div class="mono">Marketing consent: <?= ((int)($r['consent_marketing'] ?? 0)) === 1 ? 'yes' : 'no' ?></div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($rows) === 0): ?>
                <tr><td colspan="7" class="mono">No entries yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>

