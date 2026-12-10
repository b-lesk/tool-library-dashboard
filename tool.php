<?php
require 'lib.php';
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $open = q('SELECT loan_id FROM loan WHERE tool_id = ? AND returned_on IS NULL', [$id])->fetch();
    if ($action === 'checkout' && !$open) {
        q('INSERT INTO loan (tool_id, member_id, out_on, due_on) VALUES (?, ?, CURDATE(), ?)',
          [$id, (int)$_POST['member_id'], $_POST['due_on']]);
        $message = 'Checked out.';
    } elseif ($action === 'return' && $open) {
        q('UPDATE loan SET returned_on = CURDATE() WHERE loan_id = ?', [$open['loan_id']]);
        $message = 'Marked as returned.';
    } elseif ($action === 'repair' && is_numeric($_POST['cost'] ?? '') && $_POST['cost'] >= 0) {
        q('INSERT INTO repair (tool_id, repaired_on, cost, note) VALUES (?, ?, ?, ?)',
          [$id, $_POST['repaired_on'], $_POST['cost'], trim($_POST['note'])]);
        $message = 'Repair logged.';
    } elseif ($action === 'retire' && $u['is_manager'] && !$open) {
        q('UPDATE tool SET retired = TRUE WHERE tool_id = ?', [$id]);
        $message = 'Tool retired.';
    }
}

$tool = q('SELECT t.*, s.full_name AS added_by_name FROM tool t JOIN staff s ON s.username = t.added_by
           WHERE t.tool_id = ?', [$id])->fetch();
if (!$tool) { http_response_code(404); header_html('Tool not found'); echo '<a href="index.php">Back to tools</a>'; footer_html(); exit; }

$loans = q('SELECT l.*, m.full_name, m.phone FROM loan l JOIN member m ON m.member_id = l.member_id
            WHERE l.tool_id = ? ORDER BY l.out_on DESC', [$id])->fetchAll();
$repairs = q('SELECT * FROM repair WHERE tool_id = ? ORDER BY repaired_on DESC', [$id])->fetchAll();
$open = $loans && $loans[0]['returned_on'] === null ? $loans[0] : null;
$members = q('SELECT member_id, full_name FROM member ORDER BY full_name')->fetchAll();

header_html($tool['name']); ?>
<?php if ($message): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>
<div class="card">
  <p><?= e($tool['category']) ?>. Serial <?= e($tool['serial_no'] ?? 'none') ?>.
     Donated <?= e($tool['donated_on']) ?>, added by <?= e($tool['added_by_name']) ?>.</p>
  <?php if ($tool['retired']): ?>
    <p class="muted">Retired.</p>
  <?php elseif ($open): ?>
    <p>Out with <?= e($open['full_name']) ?> (<?= e($open['phone']) ?>), due <?= e($open['due_on']) ?>.</p>
    <form method="post"><button name="action" value="return">Mark returned</button></form>
  <?php else: ?>
    <form method="post" class="row">
      <select name="member_id"><?php foreach ($members as $m): ?><option value="<?= $m['member_id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select>
      <input type="date" name="due_on" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>" min="<?= date('Y-m-d') ?>">
      <button name="action" value="checkout">Check out</button>
    </form>
    <?php if ($u['is_manager']): ?><form method="post"><button name="action" value="retire" class="secondary">Retire tool</button></form><?php endif; ?>
  <?php endif; ?>
</div>

<h2>Loan history</h2>
<table><tr><th>Member</th><th>Out</th><th>Due</th><th>Returned</th></tr>
<?php foreach ($loans as $l): ?>
  <tr><td><?= e($l['full_name']) ?></td><td><?= e($l['out_on']) ?></td><td><?= e($l['due_on']) ?></td>
      <td class="<?= ($l['returned_on'] ?? date('Y-m-d')) > $l['due_on'] ? 'late' : '' ?>"><?= e($l['returned_on'] ?? 'Still out') ?></td></tr>
<?php endforeach; ?>
<?php if (!$loans): ?><tr><td colspan="4" class="muted">Never borrowed.</td></tr><?php endif; ?>
</table>

<h2>Repairs</h2>
<table><tr><th>Date</th><th>Cost</th><th>Note</th></tr>
<?php foreach ($repairs as $r): ?>
  <tr><td><?= e($r['repaired_on']) ?></td><td>$<?= number_format($r['cost'], 2) ?></td><td><?= e($r['note']) ?></td></tr>
<?php endforeach; ?>
</table>
<form method="post" class="row">
  <input type="date" name="repaired_on" required value="<?= date('Y-m-d') ?>">
  <input type="number" name="cost" step="0.01" min="0" placeholder="Cost" required>
  <input name="note" placeholder="What was fixed" required maxlength="200">
  <button name="action" value="repair">Log repair</button>
</form>
<?php footer_html();
