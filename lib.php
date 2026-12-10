<?php
// Shared setup: database connection, session, login checks, page layout.
session_start();

$pdo = new PDO(
    getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=tool_library;charset=utf8mb4',
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'mysql', // AMPPS default root password
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

function q(string $sql, array $args = []): PDOStatement {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($args);
    return $st;
}

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES); }

function require_login(bool $managerOnly = false): array {
    $u = $_SESSION['user'] ?? null;
    if (!$u) { header('Location: login.php'); exit; }
    if ($managerOnly && !$u['is_manager']) { header('Location: index.php'); exit; }
    return $u;
}

function header_html(string $title): void {
    $u = $_SESSION['user'] ?? null; ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Tool Library</title><link rel="stylesheet" href="style.css"></head><body>
<header><strong>Tool Library</strong>
<?php if ($u): ?>
  <nav><a href="index.php">Tools</a> <a href="add_tool.php">Add tool</a>
  <?php if ($u['is_manager']): ?><a href="report_repairs.php">Repair costs</a> <a href="report_monthly.php">Monthly loans</a><?php endif; ?>
  <span class="who"><?= e($u['full_name']) ?><?= $u['is_manager'] ? ' (manager)' : '' ?> <a href="logout.php">Sign out</a></span></nav>
<?php endif; ?>
</header><main><h1><?= e($title) ?></h1>
<?php }

function footer_html(): void { echo '</main></body></html>'; }
