<?php
require 'lib.php';
$u = require_login();
$categories = q('SELECT name FROM category ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $cat    = $_POST['category'] ?? '';
    $serial = trim($_POST['serial_no'] ?? '') ?: null;
    $date   = $_POST['donated_on'] ?? '';
    if ($name === '' || !in_array($cat, $categories, true) || !strtotime($date)) {
        $error = 'Name, category and donation date are required.';
    } elseif ($serial && q('SELECT 1 FROM tool WHERE serial_no = ?', [$serial])->fetch()) {
        $error = "Serial number $serial is already on another tool.";
    } else {
        q('INSERT INTO tool (name, category, serial_no, donated_on, added_by) VALUES (?, ?, ?, ?, ?)',
          [$name, $cat, $serial, $date, $u['username']]);
        global $pdo;
        header('Location: tool.php?id=' . $pdo->lastInsertId()); exit;
    }
}
header_html('Add a tool'); ?>
<form method="post" class="card narrow">
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <label>Name <input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Category <select name="category" required>
    <?php foreach ($categories as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
  </select></label>
  <label>Serial number (optional) <input name="serial_no" value="<?= e($_POST['serial_no'] ?? '') ?>"></label>
  <label>Donated on <input name="donated_on" type="date" required value="<?= e($_POST['donated_on'] ?? date('Y-m-d')) ?>"></label>
  <button>Add tool</button>
</form>
<?php footer_html();
