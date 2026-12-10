<?php
require 'lib.php';
require_login(true);

// Last 12 months of loans by month and category, with late-return counts.
// A loan counts as late if it came back after its due date, or is still out past it.
$rows = q("SELECT DATE_FORMAT(l.out_on, '%Y-%m') AS month, t.category,
                  COUNT(*) AS loans,
                  COUNT(DISTINCT l.member_id) AS members,
                  SUM(COALESCE(l.returned_on, CURDATE()) > l.due_on) AS late
           FROM loan l JOIN tool t ON t.tool_id = l.tool_id
           WHERE l.out_on >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 11 MONTH)
           GROUP BY month, t.category
           ORDER BY month DESC, loans DESC")->fetchAll();

header_html('Monthly loans'); ?>
<table><tr><th>Month</th><th>Category</th><th>Loans</th><th>Members</th><th>Late</th></tr>
<?php $prev = null; foreach ($rows as $r): ?>
  <tr<?= $r['month'] !== $prev ? ' class="group"' : '' ?>>
    <td><?= $r['month'] !== $prev ? date('F Y', strtotime($r['month'] . '-01')) : '' ?></td>
    <td><?= e($r['category']) ?></td><td><?= $r['loans'] ?></td><td><?= $r['members'] ?></td>
    <td class="<?= $r['late'] ? 'late' : '' ?>"><?= $r['late'] ?></td></tr>
<?php $prev = $r['month']; endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="muted">No loans in the last 12 months.</td></tr><?php endif; ?>
</table>
<?php footer_html();
