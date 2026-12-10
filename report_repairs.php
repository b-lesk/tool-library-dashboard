<?php
require 'lib.php';
require_login(true);
$cat = $_GET['category'] ?? null;

// Summary per category, including categories with no repairs (LEFT JOINs + COALESCE).
$rows = q("SELECT c.name AS category,
                  COUNT(DISTINCT t.tool_id) AS tools,
                  COUNT(r.repair_id) AS repairs,
                  COALESCE(SUM(r.cost), 0) AS total_cost
           FROM category c
           LEFT JOIN tool t ON t.category = c.name
           LEFT JOIN repair r ON r.tool_id = t.tool_id
           GROUP BY c.name
           ORDER BY total_cost DESC, c.name")->fetchAll();

header_html('Repair costs by category'); ?>
<table><tr><th>Category</th><th>Tools</th><th>Repairs</th><th>Total cost</th><th>Avg per tool</th></tr>
<?php foreach ($rows as $r): ?>
  <tr><td><a href="?category=<?= urlencode($r['category']) ?>"><?= e($r['category']) ?></a></td>
      <td><?= $r['tools'] ?></td><td><?= $r['repairs'] ?></td>
      <td>$<?= number_format($r['total_cost'], 2) ?></td>
      <td>$<?= $r['tools'] ? number_format($r['total_cost'] / $r['tools'], 2) : '0.00' ?></td></tr>
<?php endforeach; ?>
</table>

<?php if ($cat !== null):
    $detail = q("SELECT t.tool_id, t.name, t.retired, COUNT(r.repair_id) AS repairs, COALESCE(SUM(r.cost), 0) AS cost,
                        MAX(r.repaired_on) AS last_repair
                 FROM tool t LEFT JOIN repair r ON r.tool_id = t.tool_id
                 WHERE t.category = ?
                 GROUP BY t.tool_id, t.name, t.retired
                 ORDER BY cost DESC", [$cat])->fetchAll(); ?>
  <h2><?= e($cat) ?></h2>
  <table><tr><th>Tool</th><th>Repairs</th><th>Cost</th><th>Last repair</th></tr>
  <?php foreach ($detail as $d): ?>
    <tr><td><a href="tool.php?id=<?= $d['tool_id'] ?>"><?= e($d['name']) ?></a><?= $d['retired'] ? ' (retired)' : '' ?></td>
        <td><?= $d['repairs'] ?></td><td>$<?= number_format($d['cost'], 2) ?></td><td><?= e($d['last_repair'] ?? 'Never') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$detail): ?><tr><td colspan="4" class="muted">No tools in this category.</td></tr><?php endif; ?>
  </table>
<?php endif;
footer_html();
