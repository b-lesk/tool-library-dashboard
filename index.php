<?php
require 'lib.php';
require_login();

$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$status   = $_GET['status'] ?? '';

// Status is derived, never stored: retired flag, or an open loan, or available.
$sql = "SELECT t.tool_id, t.name, t.category, t.serial_no,
               CASE WHEN t.retired THEN 'Retired'
                    WHEN l.loan_id IS NOT NULL THEN 'On loan'
                    ELSE 'Available' END AS status,
               l.due_on, m.full_name AS borrower
        FROM tool t
        LEFT JOIN loan l ON l.tool_id = t.tool_id AND l.returned_on IS NULL
        LEFT JOIN member m ON m.member_id = l.member_id
        WHERE t.name LIKE ? AND (? = '' OR t.category = ?)
        HAVING (? = '' OR status = ?)
        ORDER BY t.name";
$tools = q($sql, ["%$search%", $category, $category, $status, $status])->fetchAll();

$counts = q("SELECT
    SUM(NOT retired) AS active,
    (SELECT COUNT(*) FROM loan WHERE returned_on IS NULL) AS out_now,
    (SELECT COUNT(*) FROM loan WHERE returned_on IS NULL AND due_on < CURDATE()) AS overdue
  FROM tool")->fetch();
$categories = q('SELECT name FROM category ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

header_html('Tools'); ?>
<div class="stats">
  <div class="card"><b><?= (int)$counts['active'] ?></b> tools in service</div>
  <div class="card"><b><?= (int)$counts['out_now'] ?></b> out on loan</div>
  <div class="card <?= $counts['overdue'] ? 'warn' : '' ?>"><b><?= (int)$counts['overdue'] ?></b> overdue</div>
</div>
<form class="filters">
  <input name="search" placeholder="Search by name" value="<?= e($search) ?>">
  <select name="category"><option value="">All categories</option>
    <?php foreach ($categories as $c): ?><option <?= $c === $category ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <select name="status"><option value="">Any status</option>
    <?php foreach (['Available', 'On loan', 'Retired'] as $s): ?><option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>
  <button>Filter</button>
</form>
<table>
  <tr><th>Tool</th><th>Category</th><th>Serial</th><th>Status</th><th>Borrower</th><th>Due</th></tr>
  <?php foreach ($tools as $t): ?>
  <tr>
    <td><a href="tool.php?id=<?= $t['tool_id'] ?>"><?= e($t['name']) ?></a></td>
    <td><?= e($t['category']) ?></td>
    <td><?= e($t['serial_no'] ?? 'None') ?></td>
    <td><?= e($t['status']) ?></td>
    <td><?= e($t['borrower']) ?></td>
    <td class="<?= $t['due_on'] && $t['due_on'] < date('Y-m-d') ? 'late' : '' ?>"><?= e($t['due_on']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$tools): ?><tr><td colspan="6" class="muted">No tools match those filters.</td></tr><?php endif; ?>
</table>
<?php footer_html();
